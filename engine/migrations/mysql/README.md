# MySQL migrations — R15

Questi SQL documentano lo schema canonico atteso dai repository PHP esistenti e aggiungono un migration ledger. Non vengono eseguiti da questo repository o dalla CI.

## Ordine obbligatorio
1. Inventario read-only di versione DB, engine, tabelle, colonne, indici, righe e dimensioni.
2. Confronto di `df_cache_snapshots` e `df_cache_operational_state` con i contratti in `PortalCacheSchema.php` e `PortalOperationalStateMigration.php`.
3. Se una tabella esistente è incompatibile, fermarsi. Non ripararla con DDL distruttivo.
4. Backup e verifica indipendente del backup.
5. Applicare solo le migrazioni mancanti in staging isolato.
6. Registrare migration ID e SHA-256; verificare schema e conteggi dopo l'applicazione.
7. Ottenere approvazione esplicita prima di qualunque esecuzione in produzione.

## Attenzione
- I DDL di `df_cache_snapshots` e `df_cache_operational_state` non erano presenti nella ROOT fornita: le definizioni sono derivate dai validatori read-only del codice.
- `df_newsletter_subscribers` è usata da Admin ma il suo DDL non è presente nell'archivio. Recuperare e ispezionare lo schema esistente prima di intervenire.
- Non usare questi file per ricreare o resettare il database.
