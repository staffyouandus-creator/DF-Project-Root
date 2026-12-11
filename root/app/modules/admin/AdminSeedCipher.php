<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccessDiagnostics.php';
/** Cifratura autenticata dei seed TOTP. Chiave privata 32 byte, separata dal DB. */
final class DF_AdminSeedCipher {
    private string $key;
    public static function supported(): bool {
        return extension_loaded('openssl') && in_array('aes-256-gcm',openssl_get_cipher_methods(),true) && openssl_cipher_iv_length('aes-256-gcm')===12;
    }
    public function __construct(string $hex) {
        if (!self::supported() || !preg_match('/^[a-f0-9]{64}$/D',$hex)) throw new RuntimeException('Cifratura non disponibile');
        $this->key=hex2bin($hex);
    }
    private function aad(int $uid, string $purpose): string {
        if ($uid<1 || !in_array($purpose,['database','session'],true)) throw new RuntimeException('Contesto TOTP non valido');
        return 'DealFinder|df_admin_test|TOTP|v1|'.$purpose.'|'.$uid;
    }
    private function valid(string $seed): bool { return preg_match('/^[A-Z2-7]{16,128}$/D',$seed)===1; }
    public function encrypt(string $seed,int $uid,string $purpose='database'): string {
        if (!$this->valid($seed)) throw new RuntimeException('Seed TOTP non valido');
        $nonce=random_bytes(12); $tag='';
        $ct=openssl_encrypt($seed,'aes-256-gcm',$this->key,OPENSSL_RAW_DATA,$nonce,$tag,$this->aad($uid,$purpose),16);
        if ($ct===false || strlen($tag)!==16) throw new RuntimeException('Cifratura non riuscita');
        $value='g1:'.base64_encode($nonce.$tag.$ct);
        if (strlen($value)>255) throw new RuntimeException('Seed cifrato troppo lungo');
        return $value;
    }
    public function decrypt(string $value,int $uid,string $purpose='database'): string {
        DF_AdminAccessDiagnostics::mark('totp.seed_format');
        if (!str_starts_with($value,'g1:') || strlen($value)>255) throw new RuntimeException('Seed cifrato non valido');
        DF_AdminAccessDiagnostics::mark('totp.seed_encoding');
        $body=base64_decode(substr($value,3),true);
        if ($body===false || strlen($body)<44 || base64_encode($body)!==substr($value,3)) throw new RuntimeException('Seed cifrato non valido');
        DF_AdminAccessDiagnostics::mark('totp.seed_decrypt');
        $seed=openssl_decrypt(substr($body,28),'aes-256-gcm',$this->key,OPENSSL_RAW_DATA,substr($body,0,12),substr($body,12,16),$this->aad($uid,$purpose));
        if ($seed===false || !$this->valid($seed)) throw new RuntimeException('Autenticazione seed non riuscita');
        DF_AdminAccessDiagnostics::mark('totp.seed_decrypted');
        return $seed;
    }
}
