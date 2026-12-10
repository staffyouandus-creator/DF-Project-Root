<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportCoordinator.php';
/** Candidate adapter for the existing Administration Center.
 * No HTTP route, HTML, session implementation, provisioning, pause-file
 * mutation or implicit release permission. The host must bind all callbacks
 * to its existing authenticated session, CSRF, password/MFA and release policy.
 * All actions require the existing cooperative exclusive lease. */
final class DF_RuntimeAdminActions {
    private const ACTIONS=['stage-activate','publish-rollback','rollback','reconcile-reactivate'];
    public function __construct(
        private DF_RuntimeImportCoordinator $coordinator,
        private string $root,
        private Closure $currentAdmin,
        private Closure $csrf,
        private Closure $reauthenticate,
        private Closure $releaseGate
    ){
        if(realpath($root)!==$root||is_link($root))throw new LogicException('Invalid runtime Admin root');
    }
    private static function denied():array{return ['status'=>'denied','authority_changed'=>false];}
    /** Returns only safe counts/status and opaque preview token. Never return
     * request passwords, raw source/SQL data, exception messages or paths.
     * On exception during execution do not assert that nothing changed. */
    public function dispatch(string $method,array $post):array{
        $phase=$post['phase']??null;$op=$post['operation']??null;
        $csrf=$post['csrf']??null;
        if($method!=='POST'||!in_array($phase,['preview','execute'],true)||!in_array($op,self::ACTIONS,true)||!is_string($csrf)||$csrf===''||strlen($csrf)>512)return self::denied();
        // The real ROOT has a distinct authenticated HTTP exclusive entry point.
        // It requires password/MFA before acquiring the lease, including preview.
        $http=PHP_SAPI!=='cli';
        $needsPassword=$phase==='execute'||$http;
        $allowed=$phase==='execute'?['phase','operation','csrf','approval','password']:($http?['phase','operation','csrf','password']:['phase','operation','csrf']);
        if(array_diff(array_keys($post),$allowed))return self::denied();
        if($phase==='execute'&&(!is_string($post['approval']??null)||!preg_match('/^[a-f0-9]{64}$/D',$post['approval'])))return self::denied();
        if($needsPassword&&(!is_string($post['password']??null)||$post['password']===''||strlen($post['password'])>4096))return self::denied();
        if($http&&(!defined('DF_INTERNAL')||DF_INTERNAL!==true))return self::denied();
        try{
            $actor=($this->currentAdmin)();
            if(!is_int($actor)||$actor<1||($this->csrf)($csrf)!==true||($this->releaseGate)()!==true)return self::denied();
            if($needsPassword&&($this->reauthenticate)($actor,$post['password'])!==true)return self::denied();
            // The session must still be authorized whenever the coordinator
            // checks its capability. Never read a release flag or actor from POST.
            $gate=function()use($actor):bool{
                return ($this->currentAdmin)()===$actor&&($this->releaseGate)()===true;
            };
            $work=function()use($phase,$op,$post,$actor,$gate):array{
                if(!$gate())return self::denied();
                if($phase==='preview'){
                    $result=match($op){
                        'stage-activate'=>$this->coordinator->previewTransition($actor,'mysql',$gate,true),
                        'publish-rollback'=>$this->coordinator->previewRollbackReconciliation($actor,$gate),
                        'rollback'=>$this->coordinator->previewTransition($actor,'legacy',$gate),
                        'reconcile-reactivate'=>$this->coordinator->previewTransition($actor,'mysql',$gate,false,true)
                    };
                    // Explicit allowlist prevents accidental exposure if the
                    // coordinator later adds fields containing sensitive data.
                    return ['status'=>'preview','operation'=>$op]+array_intersect_key($result,array_flip(['revision','counts','files','bytes','closed_circuit_parity_blockers','token']));
                }
                $token=$post['approval'];
                $result=match($op){
                    'stage-activate'=>$this->coordinator->transition($actor,'mysql',$token,$gate,true),
                    'publish-rollback'=>$this->coordinator->publishRollbackReconciliation($actor,$token,$gate),
                    'rollback'=>$this->coordinator->transition($actor,'legacy',$token,$gate),
                    'reconcile-reactivate'=>$this->coordinator->transition($actor,'mysql',$token,$gate,false,true)
                };
                return ['operation'=>$op]+array_intersect_key($result,array_flip(['status','mode','revision','publication','closed_circuit_parity_blockers','authority_changed','staged_during_activation','closed_circuit_metadata_preserved','reconciled_after_rollback']));
            };
            return $http?DF_PortalWriterBarrier::withExclusiveAdmin($this->root,$work):DF_PortalWriterBarrier::withExclusive($this->root,$work);
        }catch(Throwable $e){
            // A commit/readback or filesystem publication can have an unknown
            // outcome. Do not retry automatically or release the maintenance pause.
            return ['status'=>$phase==='preview'?'preview-unavailable':'outcome-unconfirmed','operation'=>$op,'requires_fresh_observation'=>true];
        }
    }
}
