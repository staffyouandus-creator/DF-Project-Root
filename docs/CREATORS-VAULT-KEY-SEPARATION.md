# Creators Credentials Vault — chiave dedicata

## Decisione di sicurezza
La cifratura AES-256-GCM del vault deve usare una chiave master dedicata, custodita fuori dal database, fuori dal repository e separata dal segreto TOTP e dalle credenziali DB.

## Implementazione candidata v3.7.13
- Provider: DF_CreatorsVaultKeyProvider.
- Fonti ammesse: variabile ambiente DF_CREATORS_VAULT_KEY_HEX oppure app/config/creators-vault-key.local.php con array key_hex (64 caratteri esadecimali).
- Se entrambe le fonti sono configurate, devono coincidere; in caso contrario il provider rifiuta la chiave.
- Il runtime controlla lo schema e l'autorità prima di richiedere la chiave.
- Schema assente o autorità file: mantiene la lettura legacy senza richiedere la chiave.
- Autorità mysql: chiave assente/errata, schema parziale o non valido comportano fail-closed; non è consentito tornare ai file.
- L'Admin riceve la chiave dedicata e non usa più totp_key_hex.
- Le istruzioni Admin chiariscono che la migrazione SQL è separata e manuale.

## Test
Il test isolato v3.7.13 usa solo credenziali sintetiche e un MySQL usa-e-getta. Verifica fallback legacy, lettura della chiave da file e ambiente, indipendenza dal TOTP, fail-closed con autorità MySQL e rifiuto di fonti discordanti. Le sei tabelle di test sono rimosse in finally.

## Non attivato
La patch non crea il file chiave, non esegue DDL, non cambia l'autorità e non attiva il vault. La chiave dovrà essere generata e salvata in modo sicuro prima di una futura migrazione manuale approvata. La rotazione richiede ricifratura controllata.
