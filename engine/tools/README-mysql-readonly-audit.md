# MySQL read-only schema audit

1. Apri phpMyAdmin dal pannello AlterVista e seleziona il database DealFinder.
2. Apri la scheda SQL e incolla il contenuto di mysql-readonly-audit.sql.
3. Esegui lo script: contiene esclusivamente SELECT su information_schema e metadati server.
4. Esporta i risultati delle quattro query in CSV o allega screenshot leggibili.

Lo script non legge righe applicative, utenti, password, email, token o dati commerciali; non modifica tabelle e non applica migrazioni.

I risultati servono per verificare la versione MySQL effettiva, l'inventario tabelle, i tipi di colonna e gli indici già presenti. Non eseguire altri script SQL e non importare le migrazioni R15 in questa fase.
