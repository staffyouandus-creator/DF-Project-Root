# DealFinder v3.7.29 — artefatto candidato e hash

Produzione confermata: v3.7.28. Candidata: v3.7.29, NON ancora approvata per produzione.

## Provenienza e hash ROOT
- Baseline ROOT v3.7.28: 8.050 file / 538 PHP.
- Baseline root SHA-256 composito: `7781f1b7e6372de3f8db061d2fe7fbda35506d3c0132306f0c935240255aea20`.
- Candidata root SHA-256 composito: `3d1522d9bb5855b37334af593a2bd1854deed36e9a02ff907ee6834d38e29d55`.
- PHP lint candidata: 539/539.
- Test hash e fake-PDO: PASS.

## Patch
11 sostituzioni + 2 nuovi file, nessuna cancellazione:
- Nuovi: `app/services/AuthorityReceipts.php`, `app/config/.df-authority-receipts-sql`.
- Sostituzioni: release manifest, Admin Controller, Admin Log Maintenance, Admin Settings Renderer, Admin System, Blog Archive Repository, Creators Token Authority, Discovery Persistence, Hero Campaign Repository, Runtime Import Coordinator, Runtime SQL Access.

SHA-256:
- PATCH ZIP (81.909 byte): `cefc51ee023b22cab87625f876bca86c129204b9c6f18034e26d4f801dae3e3b`.
- ROLLBACK ZIP (74.332 byte): `6a31249a4dd1a86372e67beb97643fc4420777d217d31058dd5044e147a88825`.
- KIT CANDIDATO ZIP (166.792 byte): `a5c2580a753d86f2d744704ba932f9f59582898e2643543cc25aed6907fb6afc`.
- Precheck read-only delle due tabelle: `0be80ea0ef8ffecf65e5889d234d7851294065033e4ce8a5a6b2dc5b31400cbc`.
- Migrazione SQL: `028fe3a1ad9c495aba540b520a02247e3f9cf28c5963f7ba4e696d60272e1e7f`.
- Postcheck SQL: `ac9448dc9760025ec83d81865c7921c0c859c3ea7b1d0c47f5eefef56f23517c`.

## Gate ancora aperto
Il PDF phpMyAdmin ha verificato l'assenza di `df_authority_receipts`, ma non ha interrogato `df_authority_receipt_head`. Il kit include quindi un precheck read-only aggiuntivo: prima del DDL entrambe le tabelle devono risultare assenti. Nessun test MySQL live e nessuna modifica DB sono stati eseguiti. La migrazione SQL manuale deve essere eseguita sotto manutenzione e backup, con risultato finale head initialized=1, sequenza 5, cinque checkpoint, InnoDB e zero trigger. Soltanto dopo si può caricare la patch e validare il pannello Admin. La produzione resta v3.7.28 fino a conferma esplicita del proprietario.