# DealFinder v3.7.12 — requisiti aggiornamento (in sviluppo, NON INSTALLARE)

Base minima: ROOT v3.7.11 con le due correzioni di recupero Admin, autorità runtime MySQL, token cifrati SQL e discovery SQL attive. Il pacchetto v3.7.11 storico non è un rollback per questa versione.

- Prima del futuro aggiornamento: backup fresco della ROOT e dump SQL; confronto degli hash dei sorgenti con la baseline recuperata; verificare i tre marker, il lock stabile, lo stato operativo e i job esterni. Eseguire `v3712-preflight.sql` da phpMyAdmin sul database my_dealfinder. Sei PASS sono necessari, non sufficienti. Un BLOCK o errore impone una verifica, non ripetere il DDL. Non vengono mostrati hash di chiavi, token o payload.
- Nessuna nuova tabella, nuova migrazione o import SQL previsti nel perimetro attualmente implementato. Conservare autorità, revisioni, tabelle, marker, lock e configurazioni private. Non utilizzare PREPARAZIONE-SQL o ROLLBACK-ROOT-PRE-DDL della v3.7.11.
- Il futuro rollback sarà esclusivamente dei sorgenti modificati verso la v3.7.11 recuperata, non dei dati o delle autorità. Deve essere collaudato con la ROOT effettiva, non con una copia pre-DDL.
- Dopo l'aggiornamento: ripetere lo stesso SELECT di preflight come postcheck, verificare accesso Admin, sitemap, pagine pubbliche, Search e Compare effettivi. Le tre autorità devono restare MySQL. Un esito SQL positivo non sostituisce le prove HTTP e il controllo della configurazione privata.
- Il presente documento è preparatorio. Non è un kit di rilascio, non abilita la cancellazione dei residui, non autorizza aggiornamenti in produzione. La promozione del manifest unico a v3.7.12 e il packaging restano subordinati a QA completa del perimetro finale.
