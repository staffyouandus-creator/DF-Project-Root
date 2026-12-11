<?php
declare(strict_types=1);
require_once __DIR__.'/AdminDatabaseSchema.php';
require_once __DIR__.'/AdminAccessDiagnostics.php';
/** Connessione indipendente; nessuna lettura o modifica della newsletter. */
final class DF_AdminStore {
    public static function connect(array $config): PDO {
        $db=$config['database'] ?? null;
        if (!is_array($db)) throw new RuntimeException('Database non configurato');
        foreach (['host','name','user','password'] as $key) if (!is_string($db[$key] ?? null) || ($key!=='password' && $db[$key]==='')) throw new RuntimeException('Database non configurato');
        if ($db['host']!=='localhost' || $db['name']!=='my_dealfinder' || !preg_match('/^[a-zA-Z0-9_.-]+$/D',$db['host']) || !preg_match('/^[a-zA-Z0-9_]+$/D',$db['name'])) throw new RuntimeException('Database non valido');
        return new PDO('mysql:host='.$db['host'].';dbname='.$db['name'].';charset=utf8mb4',$db['user'],$db['password'],[PDO::ATTR_PERSISTENT=>false,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    }
    public function __construct(private PDO $pdo) {}
    /** Lock condiviso per setup e mutazioni auth, anche da sessioni distinte. Nessun fallback. */
    public function locked(callable $action): mixed {
        DF_AdminAccessDiagnostics::mark('db.lock_name');
        // Preserve the historical advisory lock ID across releases; not a table prefix.
        $name = 'df_admin_test_'.substr(hash('sha256',(string)$this->pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
        DF_AdminAccessDiagnostics::mark('db.lock_acquire');
        $stmt=$this->pdo->prepare('SELECT GET_LOCK(?, 5)'); $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() !== 1) throw new RuntimeException('Lock non disponibile');
        $stmt->closeCursor();
        DF_AdminAccessDiagnostics::mark('db.lock_acquired');
        try { return $action(); } finally {
            try { $stmt=$this->pdo->prepare('SELECT RELEASE_LOCK(?)'); $stmt->execute([$name]); }
            catch (Throwable $e) { DF_AdminAccessDiagnostics::mark('db.lock_release_failed'); throw $e; }
        }
    }
    public function countUsers(): int { return (int)$this->pdo->query('SELECT COUNT(*) FROM df_users')->fetchColumn(); }
    public function member(int $id): ?array {
        $q=$this->pdo->prepare('SELECT u.id,u.email,u.status,u.verified,m.role,m.active FROM df_users u JOIN df_members m ON m.user_id=u.id WHERE u.id=?'); $q->execute([$id]);
        $r=$q->fetch();
        if (!$r || (int)$r['status']!==0 || (int)$r['verified']!==1 || (int)$r['active']!==1 || !DF_AdminCatalog::plannedPermissions((string)$r['role'])) return null;
        return $r;
    }
    public function hasActiveMfa(int $id): bool {
        // La libreria conserva anche enrollment incompleti (expires_at non NULL).
        // Non eliminarli; non costituiscono fattori attivati.
        $q=$this->pdo->prepare('SELECT COUNT(*) FROM df_users_2fa WHERE user_id=? AND expires_at IS NULL');
        $q->execute([$id]);return (int)$q->fetchColumn()>0;
    }
    public function totpOnly(int $id): bool {
        $q=$this->pdo->prepare('SELECT mechanism FROM df_users_2fa WHERE user_id=? AND expires_at IS NULL');$q->execute([$id]);
        return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN)) === [1];
    }
    public function provision(string $email,string $password): void {
        // Chiamare esclusivamente dentro locked(). Tutte le tabelle dello schema sono InnoDB.
        if ($this->countUsers()!==0) return;
        $this->pdo->beginTransaction();
        try {
            $lib=new \Delight\Auth\Administration($this->pdo,DF_AdminDatabaseSchema::PREFIX);
            $id=$lib->createUser($email,$password,'Amministratore');
            $q=$this->pdo->prepare('INSERT INTO df_members(user_id,role,active) VALUES (?, ?, 1)');$q->execute([$id,'administrator']);
            $q=$this->pdo->prepare('UPDATE df_users SET resettable=0 WHERE id=?');$q->execute([$id]);
            $this->pdo->commit();
        } catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
}
