<?php
declare(strict_types=1);
/** Fixed user-facing throttling notices. Presentation only: never changes
 * authentication state, retry counters, deadlines or authorization. */
final class DF_AdminThrottleNotice {
    public static function describe(mixed $action,?int $retry,mixed $pending,int $now,bool $paused):array{
        $retry=$retry!==null&&$retry>0&&$retry<=86400?$retry:null;
        $message=$retry===null?'Attendi prima di riprovare.':'Attendi almeno '.$retry.' secondi prima di riprovare.';
        $title='Accesso temporaneamente sospeso';
        $return='/admin/index.php';
        $label='Torna alla schermata dopo l’attesa';
        if($action==='mfa'){
            $title='Verifica a due fattori temporaneamente limitata';
            $message.=' Il limite può comprendere anche verifiche riuscite: il blocco non dimostra che il codice fosse errato.';
            if(is_int($pending)&&$pending>0&&$pending<=$now&&$now-$pending<300){
                $remaining=300-($now-$pending);
                if($retry!==null&&$retry>=$remaining)$message.=' La richiesta MFA in corso scadrà durante l’attesa. Al termine riapri la schermata di accesso per una nuova autenticazione.';
                else $message.=' La richiesta MFA corrente scade entro '.$remaining.' secondi. Dopo l’attesa segui la schermata di accesso e usa un codice corrente.';
            }else $message.=' Al termine dell’attesa riapri la schermata di accesso.';
        }elseif($action==='mfa_stepup'){
            $title='Rinnovo MFA temporaneamente limitato';
            $message.=' Non è necessario uscire dalla sessione se è ancora valida. Dopo l’attesa riapri il modulo e segui le indicazioni di rinnovo.';
        }elseif($action==='runtime_authority_transition'||$action==='authority_transition'){
            $title='Operazione amministrativa temporaneamente limitata';
            $message.=' Non ripetere automaticamente la conferma: verifica prima lo stato autorevole dell’operazione.';
            if($paused)$message.=' Mantieni la pausa di manutenzione finché lo stato non è confermato.';
            $return='/admin/index.php?section=api-cache&dataset=real&runtime_maintenance=1';
            $label='Torna alla manutenzione dopo l’attesa';
        }elseif($action==='login'){
            $message.=' Evita tentativi ripetuti durante il blocco.';
        }
        return ['title'=>$title,'message'=>$message,'retry_after'=>$retry,'return'=>$return,'label'=>$label];
    }
}
