<?php
declare(strict_types=1);
require_once __DIR__.'/AdminDatabaseSchema.php';
require_once __DIR__.'/AdminDependencies.php';
require_once __DIR__.'/AdminSeedCipher.php';
require_once __DIR__.'/AdminSecurity.php';
/** Adattatore PHP-Auth: il controller applica HTTPS, CSRF e prova MFA.
 * Non concede autorizzazioni da solo. Il collaudo MySQL reale rimane necessario.
 */
final class DF_AdminAuthGateway {
    private \Delight\Auth\Auth $auth;
    public function __construct(PDO $pdo, DF_AdminSeedCipher $cipher) {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') throw new RuntimeException('Driver non supportato');
        if (session_status() !== PHP_SESSION_ACTIVE || session_name() !== DF_AdminSecurity::COOKIE) throw new RuntimeException('Sessione amministrativa non inizializzata');
        if (!DF_AdminDependencies::verify()) throw new RuntimeException('Dipendenze non integre');
        DF_AdminDependencies::load();
        // Disabilita anche l'autenticazione automatica legacy: mai remember-me.
        unset($_COOKIE['auth_remember'], $_COOKIE[\Delight\Auth\Auth::createRememberCookieName()]);
        // Prefisso riservato; throttling attivo e sincronizzazione ad ogni richiesta.
        $this->auth = new \Delight\Auth\Auth($pdo, null, DF_AdminDatabaseSchema::PREFIX, true, 0, null, [$cipher,'encrypt'], [$cipher,'decrypt']);
    }
    public function login(string $email, string $password): void { $this->auth->login($email, $password, null); }
    public function secondFactor(string $code, string $factor): void { $this->auth->provideOneTimePasswordAsSecondFactor($code, $factor); }
    public function waitingForSecondFactor(): bool { return $this->auth->isWaitingForSecondFactor(); }
    // Identità candidata: non dimostra quale fattore sia stato usato e NON autorizza accessi.
    public function candidateUserId(): ?int {
        if (!$this->auth->isLoggedIn() || $this->auth->isWaitingForSecondFactor() || !$this->auth->hasTwoFactorViaTotp()) return null;
        return (int)$this->auth->getUserId();
    }
    public function userId(): ?int { return $this->auth->isLoggedIn() && $this->auth->isNormal() && !$this->auth->isRemembered() ? (int)$this->auth->getUserId() : null; }
    public function hasTotp(): bool { return $this->auth->hasTwoFactorViaTotp(); }
    public function prepareTotp(): array { return $this->auth->prepareTwoFactorViaTotp('DealFinder Administration'); }
    public function enableTotp(string $code): array { return $this->auth->enableTwoFactorViaTotp($code); }
    public function changeOwnPassword(string $old,string $new): void { $this->auth->changePassword($old,$new); }
    public function reconfirmOwnPassword(string $password): void {if (!$this->auth->reconfirmPassword($password)) throw new \Delight\Auth\InvalidPasswordException();}
    public function revokeOwnSessions(string $password): void {
        if (!$this->auth->reconfirmPassword($password)) throw new \Delight\Auth\InvalidPasswordException();
        $this->auth->logOutEverywhere(); DF_AdminSecurity::clear();
    }
    public function throttleStepUp(): void {
        $id=$this->userId();if($id===null)throw new InvalidArgumentException();
        $this->auth->throttle(['dfMfaStepUp','user',$id],5,900);
        $this->auth->throttle(['dfMfaStepUp','ip',$this->auth->getIpAddress()],10,900);
    }
    public function throttleMfaRecovery(string $stage): void {
        if (!in_array($stage,['prepare','confirm'],true) || $this->userId()===null) throw new InvalidArgumentException();
        $this->auth->throttle(['dfMfaRecovery',$stage,'user',$this->userId()],3,900);
        $this->auth->throttle(['dfMfaRecovery',$stage,'ip',$this->auth->getIpAddress()],5,900);
    }
    public function logoutEpoch(): mixed { return $_SESSION[\Delight\Auth\UserManager::SESSION_FIELD_FORCE_LOGOUT]??null; }
    public function logout(): void { $this->auth->logOut(); DF_AdminSecurity::clear(); }
}
