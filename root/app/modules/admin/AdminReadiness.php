<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccounts.php';
require_once __DIR__.'/AdminNewsletterOperational.php';
require_once __DIR__.'/AdminApiCacheOperational.php';
require_once __DIR__.'/AdminOperationalConfig.php';
/** Authorization-only projection: no private values, database queries, cache reads or writes. */
final class DF_AdminReadiness {
    public static function report(array $m,array $proof,array $config,int $now): array {
        if (($m['role']??null)!=='administrator') return [];
        $verified=DF_AdminAccounts::verified($m,$proof,$config,$now);
        $recent=DF_AdminAccounts::canOperate($m,$proof,$config,$now);
        $row=static function(string $label,string $flag,bool $allowed,bool $write=false)use($config,$verified,$recent):array {
            if(!$verified) return ['label'=>$label,'state'=>'Bloccata','detail'=>'Richiede una sessione con secondo fattore verificato.'];
            if(($config[$flag]??false)!==true) return ['label'=>$label,'state'=>'Non abilitata','detail'=>'Abilitazione esplicita riservata alla configurazione privata.'];
            if($write&&!$recent) return ['label'=>$label,'state'=>'Rinnovo MFA necessario','detail'=>$flag==='operational_config_writes'?'Autorizzazione operativa non disponibile.':'Verifica la sessione MFA.'];
            if(!$allowed) return ['label'=>$label,'state'=>'Bloccata','detail'=>'Autorizzazione non disponibile.'];
            return ['label'=>$label,'state'=>'Accesso autorizzato','detail'=>$write?($flag==='operational_newsletter'?'Sessione MFA valida e controlli del modulo.':'Sessione MFA valida e controlli del modulo; nessuna password aggiuntiva.'):'Verificare la disponibilità effettiva nel modulo.'];
        };
        return [
            $row('Newsletter reale — lettura','operational_newsletter',DF_AdminNewsletterOperational::allows($m,$proof,$config,$now)),
            $row('Newsletter reale — importazione','operational_newsletter',DF_AdminNewsletterOperational::allowsAction($m,$proof,$config,$now,'import')),
            $row('Newsletter reale — operazioni sensibili','operational_newsletter',DF_AdminNewsletterOperational::allows($m,$proof,$config,$now,true),true),
            $row('API e cache — dati reali','operational_api_read',DF_AdminApiCacheOperational::allows($m,$proof,$config,$now)),
            $row('Configurazioni — ordinarie','operational_config_writes',DF_AdminOperationalConfig::allows($m,$proof,$config,$now,'forward')),
            $row('Configurazioni — sensibili','operational_config_writes',DF_AdminOperationalConfig::allows($m,$proof,$config,$now),true),
        ];
    }
}
