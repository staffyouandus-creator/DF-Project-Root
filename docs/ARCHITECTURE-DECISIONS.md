# DealFinder — decisioni architetturali correnti

**Baseline di produzione:** DealFinder v3.7.12, confermata funzionante dall'utente il 12 dicembre 2026.  
**Candidata corrente:** v3.7.13, KIT-RILASCIO cumulativo generato e QA CI superata, non installata.  
**Sviluppo:** branch work/v3.7.13, HEAD 2b84ac15a29a9e3e8c41f21db4b2babc9428be43.  
Le decisioni R17 storiche restano riferimenti tecnici; i numeri R17/R18 non sono versioni pubbliche del prodotto. R16 MySQL è già autorevole per snapshot/stati commerciali; non ripetere il cutover.

Il documento normativo corrente è [ADR R17.4 — Persistenza MySQL e replatform cumulativa](R17.4-MYSQL-PERSISTENCE-AND-CUMULATIVE-RELEASES.md). Le decisioni storiche R13–R15 che congelavano il renderer PHP o indicavano solo mirror SQL sono superate; rimangono valide le cautele di sicurezza e il vincolo di parità pubblica.

- **Frontend:** replatform effettiva verso Next.js/React/TypeScript con parità totale di UI/UX, SEO, URL e interazioni di tutte le pagine pubbliche. R3 integra il primo frammento statico React nella griglia categorie; non è una migrazione completa. Static export tramite CI su AlterVista con API PHP same-origin, nessuna assunzione di Node server persistente.
- **Admin:** report/tabelle a sinistra e azioni/password a destra dove possibile, responsive/dark/light; editor e sicurezza preservati.
- **Persistenza:** MySQL/InnoDB unica autorità obiettivo per tutte le opzioni e i dati persistenti, compresa cache applicativa; nessun nuovo file runtime di configurazione. Distinguere bootstrap minimo e chiavi fuori DB, asset statici/upload binari, lock/sessioni tecniche; eliminazione copie legacy solo con gate e approvazione. Non sostituire le tabelle esistenti o riaprire R16.
- **Rilasci:** versione unica del prodotto a tre segmenti, senza RC o sottoversioni visibili. Sviluppi interni cumulativi, patch-only ZIP DOS/Windows DEFLATE senza ZIP64, rollback e SHA-256. Nessun DDL, cambio autorità, deploy o cancellazione live implicito. QA globale, CI/fixture distinti dal collaudo reale. R14 demo non è baseline grafica.
- **Hosting:** AlterVista PHP/MySQL e build CI, nessun nuovo costo o software PC. Verificare effettivo runtime PHP prima di impiegare funzionalità nuove.
