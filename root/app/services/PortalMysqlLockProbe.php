<?php
declare(strict_types=1);
/** Diagnostic-only isolated advisory locks. Never use live writer/auth names. */
final class DF_PortalMysqlLockProbe {
    private static function scalar(PDO $pdo,string $sql,array $args=[]): mixed {
        $q=$pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException();$v=$q->fetchColumn();$q->closeCursor();return $v;
    }
    private static function expect(mixed $v,int $expected): void {if($v===null||$v===false||(string)$v!==(string)$expected)throw new RuntimeException();}
    public static function run(Closure $connect): array {
        $a=$b=null;$name='df_cache_probe_'.bin2hex(random_bytes(16));$checks=[];
        try{
            $a=$connect();$b=$connect();
            if($a->getAttribute(PDO::ATTR_PERSISTENT)||$b->getAttribute(PDO::ATTR_PERSISTENT))throw new RuntimeException();
            $idA=self::scalar($a,'SELECT CONNECTION_ID()');$idB=self::scalar($b,'SELECT CONNECTION_ID()');
            if(!$idA||!$idB||(string)$idA===(string)$idB)throw new RuntimeException();$checks[]='Connessioni distinte non persistenti';
            self::expect(self::scalar($a,'SELECT GET_LOCK(?,0)',[$name]),1);$checks[]='Acquisizione';
            self::expect(self::scalar($b,'SELECT GET_LOCK(?,0)',[$name]),0);$checks[]='Contesa senza attesa';
            self::expect(self::scalar($b,'SELECT GET_LOCK(?,1)',[$name]),0);$checks[]='Timeout di contesa (1 s richiesto)';
            self::expect(self::scalar($a,'SELECT GET_LOCK(?,0)',[$name]),1);
            self::expect(self::scalar($a,'SELECT RELEASE_LOCK(?)',[$name]),1);
            self::expect(self::scalar($b,'SELECT GET_LOCK(?,0)',[$name]),0);$checks[]='Rientranza MySQL e rilascio singolo';
            self::expect(self::scalar($a,'SELECT RELEASE_LOCK(?)',[$name]),1);
            self::expect(self::scalar($b,'SELECT GET_LOCK(?,0)',[$name]),1);$checks[]='Riacquisizione dopo rilascio';
            try{throw new LogicException('probe');}catch(LogicException $e){}finally{self::expect(self::scalar($b,'SELECT RELEASE_LOCK(?)',[$name]),1);}
            self::expect(self::scalar($a,'SELECT GET_LOCK(?,0)',[$name]),1);$checks[]='Rilascio in finally dopo eccezione';
            $a=null; // No other references to this nonpersistent connection.
            self::expect(self::scalar($b,'SELECT GET_LOCK(?,1)',[$name]),1);
            self::expect(self::scalar($b,'SELECT RELEASE_LOCK(?)',[$name]),1);$checks[]='Rilascio a disconnessione';
            return ['state'=>'passed','checks'=>$checks];
        }catch(Throwable $e){return ['state'=>'failed','checks'=>$checks];}
        finally{foreach([$a,$b] as $pdo)if($pdo instanceof PDO){try{self::scalar($pdo,'SELECT RELEASE_ALL_LOCKS()');}catch(Throwable $e){}}}
    }
}
