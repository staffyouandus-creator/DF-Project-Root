# DealFinder v3.7.29 — stato implementazione candidata

Data: 15/12/2026. Produzione: v3.7.28.

## Implementazione candidata sulla ROOT PHP ricostruita

È stata preparata localmente una candidata PHP v3.7.29 basata sulla ROOT v3.7.28 ricostruita e verificata dai pacchetti forniti. Inventario patch: 11 sostituzioni + 2 nuovi file, nessuna rimozione.

Nuovi file:
- `app/services/AuthorityReceipts.php`
- `app/config/.df-authority-receipts-sql`

File aggiornati: release manifest, Admin Controller/Settings Renderer/System, AdminLogMaintenance, RuntimeSqlAccess, RuntimeImportCoordinator, CreatorsTokenAuthority, DiscoveryPersistence, BlogArchiveRepository, HeroCampaignRepository.

La candidata introduce:
- `df_authority_receipt_head` e `df_authority_receipts`, entrambe InnoDB;
- catena SHA-256 sequenziale, dettagli JSON con hash dedicato e verifica della testa;
- un checkpoint SQL-only per ognuno dei cinque domini, creato al momento della migrazione e mai retrodatato;
- append nella stessa transazione delle future transizioni Runtime, Token, Discovery, Blog e HERO;
- fallback fail-closed in caso di catena/guard/schema mancanti o non validi;
- card/pannello read-only in Configurazioni per stato, guard, conteggio e integrità.

Le otto ricevute storiche mancanti non vengono ricostruite. Il log ordinario continua a conservarne eventuali copie come mirror ridondante.

## QA locale

- PHP lint: 539/539.
- Test hash/serializzazione: PASS.
- Test logico fake-PDO: inizializzazione cinque checkpoint, catena, append, selettori e rilevamento manomissione: PASS.
- Nessun DDL automatico.
- Nessun DDL/DML eseguito sul database live.

Limite: l'ambiente di sviluppo non dispone di driver PDO né di server MySQL locale; la migrazione e l'integrazione reale MySQL 8.0.45 non sono state eseguite. La candidata non è ancora approvata per produzione.

## Sequenza installazione prevista

1. Backup completo verificato e writer in manutenzione.
2. Eseguire il file SQL di migrazione manuale.
3. Confermare head `initialized=1`, sequenza 5, cinque checkpoint, InnoDB e zero trigger.
4. Solo allora installare la patch PHP.
5. Verificare in Configurazioni che guard sia valida e la catena sia integra.
6. Collaudare tutti i cinque domini e il frontend prima di riprendere i writer.

## Provenienza Git

Il branch `work/v3.7.29-authority-receipts` di questo repository Next.js contiene checkpoint e documentazione di continuità. Non contiene la ROOT PHP di produzione e non va usato come base byte-identica per confezionare la patch PHP. La patch candidata è stata generata confrontando localmente la ROOT PHP v3.7.28 ricostruita con la candidata v3.7.29.
