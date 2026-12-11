<?php
declare(strict_types=1);
require_once __DIR__.'/PortalRuntimeState.php';
require_once __DIR__.'/BlogArchiveRepository.php';
/** Request-local authority selector. SQL errors never trigger a file fallback. */
final class DF_BlogArchiveRuntime {
    private static ?DF_BlogArchiveRepository $repository=null;
    private static ?string $authority=null;
    private static function repository():DF_BlogArchiveRepository {
        return self::$repository??=new DF_BlogArchiveRepository(DF_PortalRuntimeConnection::open(),static fn(int $actor):bool=>$actor>0);
    }
    public static function authority():string{return self::$authority??=self::repository()->authority();}
    public static function active():bool{return self::authority()==='mysql';}
    public static function label():string {try{return self::active()?'MySQL autorevole':'File autorevoli';}catch(Throwable){return 'Autorità non verificabile';}}
    public static function read(string $domain):array {if(!self::active())throw new LogicException('Blog SQL is not authoritative');$snapshot=self::repository()->snapshot($domain);if($snapshot['generation']<1)throw new RuntimeException('Blog SQL archive uninitialized');return $snapshot['rows'];}
    /** Controller has already checked Blog permissions; repository additionally requires AdminStore lock. */
    public static function mutate(string $domain,int $actor,Closure $mutator):mixed {if(!self::active())throw new LogicException('Blog SQL is not authoritative');return self::repository()->mutate($domain,$actor,$mutator);}
    public static function adminRepository(PDO $pdo,Closure $authorize):DF_BlogArchiveRepository{return new DF_BlogArchiveRepository($pdo,$authorize);}
    public static function useTestRepository(DF_BlogArchiveRepository $repository):void {if(!defined('DF_INTERNAL')||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new LogicException('Test repository injection is disabled');self::$repository=$repository;self::$authority=null;}
}
