# Decisione utente — rilascio per macrofase funzionale
16 dicembre 2026. Questa decisione sostituisce esclusivamente il piano di accorpamento in una sola release della fase 5 (checkpoint 658d0d08ec59a0d02d858ba0957a37896ba2e4d4). Perimetro congelato di 34 integrazioni, gate e vincoli immutati. Baseline produzione v3.7.42, 5.1 implementata con verifiche residue MCP/OAS.

| Release | Perimetro | Requisiti |
|---|---|---|
| v3.7.42 | 5.1 | 5 |
| v3.7.43 | 5.2 AI-Native Intelligence | 8 |
| v3.7.44 | 5.3 Evoluzione commerciale | 6 |
| v3.7.45 | 5.4 PWA e fidelizzazione | 4 |
| v3.7.46 | 5.5 Performance e qualità | 6 |
| v3.7.47 | 6 Frontend definitivo | 5 |
| v3.7.48 | 7 QA finale | nessuna nuova integrazione |

Conservare il checkpoint sorgente cumulativo 07 (commit 9c4f47b77d5a49346fd7b58d80737cf751c089ad; archivio SHA256 e57826275927b4f536d45d455e42349bcee9be910c9dc088694dd04aecaef00f) come materiale NON INSTALLARE. Separare per dipendenze reali i delta 5.2, 5.3, 5.4 e 5.5; non perdere modifiche già sviluppate e non installare in anticipo account, DDL, SW, coupon o altre funzionalità di macrofasi successive. Se Gift Finder/guide richiedono CatalogRead, estrarre solo il minimo componente condiviso di sola lettura necessario, documentando dipendenza e test, senza dichiarare 5.3 chiusa. Autocomplete homepage richiesto dall'utente: assegnazione proposta a 5.2 come integrazione di ricerca condivisa, non requisito aggiuntivo; preservare endpoint e quote. Ogni patch parte dall'ultima baseline accettata, con manifest, checksum, rollback, migrazioni esplicite se necessarie, collaudi e anteprime UI desktop/mobile quando rilevanti. Nessuna installazione intermedia per singolo sottopunto. Prima priorità: completare tutti gli 8 punti 5.2 e gate AI reali; non dichiarare completato ciò che è simulato o non autorizzato. Chiudere collaudi residui 5.1 senza riaprire macrofasi 1–4. Budget incrementale 0 EUR, solo runner standard pubblici, no cron a pagamento, no dati riservati pubblici, nessun restyling anticipato. Questa è modifica di pianificazione, non implementazione o deploy.