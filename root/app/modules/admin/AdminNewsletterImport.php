<?php
declare(strict_types=1);
require_once __DIR__.'/AdminNewsletterOperational.php';
final class DF_AdminNewsletterImportError extends RuntimeException {}
/** Imports only documented consent; existing records (including opt-outs) never change. */
final class DF_AdminNewsletterImport {
    public const MAX_BYTES=2097152;
    private static function reject(int $line): void { throw new DF_AdminNewsletterImportError('CSV non valido alla riga '.$line.'. Nessun record importato.'); }
    public static function parseFile(string $path,int $now): array {
        $size=filesize($path);
        if($size===false||$size<1||$size>self::MAX_BYTES)throw new DF_AdminNewsletterImportError('CSV vuoto o superiore a 2 MiB.');
        $raw=file_get_contents($path,false,null,0,self::MAX_BYTES+1);
        if($raw===false||strlen($raw)>self::MAX_BYTES||!preg_match('//u',$raw)||str_contains($raw,"\0"))throw new DF_AdminNewsletterImportError('CSV UTF-8 non valido.');
        if(str_starts_with($raw,"\xEF\xBB\xBF"))$raw=substr($raw,3);
        $fp=fopen('php://temp','w+b');if(!$fp)throw new RuntimeException('CSV non disponibile');
        try {
            fwrite($fp,$raw);rewind($fp);$first=fgets($fp);rewind($fp);
            $sep=substr_count((string)$first,';')>substr_count((string)$first,',')?';':',';
            $header=fgetcsv($fp,0,$sep,'"','');
            if(!is_array($header))self::reject(1);
            $header=array_map(static fn($s)=>strtolower(trim((string)$s)),$header);
            if(count($header)!==count(array_unique($header))||in_array('',$header,true)||array_diff(['email','consent_at','consent_version'],$header))self::reject(1);
            $rows=[];$seen=[];$skipped=0;$line=1;$n=0;
            while(($fields=fgetcsv($fp,0,$sep,'"',''))!==false) {
                ++$line;if($fields===[null])continue;
                if(++$n>DF_AdminNewsletterOperational::MAX_BATCH||count($fields)!==count($header))self::reject($line);
                $r=array_combine($header,$fields);$email=strtolower(trim((string)$r['email']));
                $locale=strtolower(trim((string)($r['locale']??'it')));$status=strtolower(trim((string)($r['status']??'active')));
                $version=trim((string)$r['consent_version']);$at=trim((string)$r['consent_at']);
                $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$at,new DateTimeZone('UTC'));
                if(!DF_Newsletter::validEmail($email)||!in_array($locale,DF_AdminNewsletterSupport::LOCALES,true)||!in_array($status,['active','unsubscribed'],true)||!preg_match('/^[\x21-\x7e]{1,48}$/D',$version)||!$date||$date->format('Y-m-d H:i:s')!==$at||$date->getTimestamp()>$now||$date->format('Y')<'1000')self::reject($line);
                $hash=hash('sha256',$email);
                // Conflicting duplicate rows must not silently turn opt-outs into active records.
                if(isset($seen[$hash])){if($seen[$hash]!==$status)self::reject($line);++$skipped;continue;}
                $seen[$hash]=$status;
                $rows[]=['email'=>$email,'hash'=>$hash,'locale'=>$locale,'status'=>$status,'consent_version'=>$version,'consent_at'=>$at];
            }
            if(!$rows)self::reject(2);
            return ['rows'=>$rows,'skipped'=>$skipped];
        } finally {fclose($fp);}
    }
    public static function execute(PDO $pdo,array $data,int $actor): array {
        if($actor<1||!DF_AdminNewsletterOperational::ready($pdo)||count($data['rows'])<1||count($data['rows'])>DF_AdminNewsletterOperational::MAX_BATCH)throw new RuntimeException('Importazione non disponibile');
        $pdo->beginTransaction();
        try {
            // Probe audit enum BEFORE changing data; a failed audit is never ignored.
            $schema=$pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_newsletter_audit' AND COLUMN_NAME='action'");
            if($schema===false||$schema->fetchColumn()!=="enum('export','unsubscribe','delete','import')")throw new DF_AdminNewsletterImportError('Migrazione audit importazione mancante.');
            $find=$pdo->prepare('SELECT id FROM df_newsletter_subscribers WHERE email_sha256=? FOR UPDATE');
            $insert=$pdo->prepare('INSERT INTO df_newsletter_subscribers (email,email_sha256,locale,source_page,consent_version,status,unsubscribe_token,consent_at,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())');
            $count=0;$skip=(int)$data['skipped'];
            // Consistent lock order; concurrent insert conflicts fail closed with rollback.
            $rows=$data['rows'];usort($rows,static fn($a,$b)=>strcmp($a['hash'],$b['hash']));
            foreach($rows as $r){
                $find->execute([$r['hash']]);if($find->fetchColumn()!==false){++$skip;$find->closeCursor();continue;}$find->closeCursor();
                $insert->execute([$r['email'],$r['hash'],$r['locale'],'admin-csv-import',$r['consent_version'],$r['status'],bin2hex(random_bytes(32)),$r['consent_at']]);
                if($insert->rowCount()!==1)throw new RuntimeException('Inserimento non confermato');++$count;
            }
            $audit=$pdo->prepare('INSERT INTO df_newsletter_audit (event_at,actor_id,action,affected) VALUES (UTC_TIMESTAMP(),?,?,?)');$audit->execute([$actor,'import',$count]);
            $pdo->commit();return ['inserted'=>$count,'skipped'=>$skip];
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
}
