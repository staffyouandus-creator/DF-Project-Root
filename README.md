# DealFinder — backend engine laboratory

Repository privato per modernizzare il motore applicativo DealFinder, senza sostituire né ridisegnare il sito esistente.

## Stato
- R15.2.1 hotfix live smoke verificato: entrambi i record shadow (diagnostics e budget) risultano presenti, JSON validi e SHA-256 self-check OK.
- R15.3: codice e test di riconciliazione read-only superano la CI isolata; il rilascio installabile resta **bloccato** finché la patch Admin non è applicata e verificata contro l'intera ROOT v3.7.10.6 e non sono prodotti i file sostitutivi/rollback con manifest.
- Baseline operativa dichiarata dall'utente: **v3.7.10.6**.
- Sorgente di audit: ROOT `v3.7.10.6.zip` allegata l'8 dicembre 2026.
- Hosting: AlterVista.
- Runtime indicato nel `.htaccess` della ROOT: PHP 8.4 (`AddHandler av-php84 .php`).
- Database: MySQL 8.0 / InnoDB.
- Il filesystem resta autorevole; MySQL è ancora in modalità mirror/guard. Nessun cutover è avvenuto.
- R14 resta un prototipo storico: la sua UI non è approvata.
- Nessun deploy o modifica al sito/database live è incluso in questo laboratorio.

## Direttiva vincolante
- **Frontend pubblico invariato**: homepage, tutte le pagine, header, menu, Search, Compare, Blog, Hub, categorie, collezioni, prodotto, footer, CSS, JS, asset, testi, URL, SEO, responsive e interazioni.
- Il backend è libero di essere modularizzato e migliorato dietro gli stessi contratti esterni.
- L'Admin Center può essere esteso soltanto con strumenti tecnici operativi approvati; nessun ridisegno o regressione dei flussi esistenti.
- PHP 8.4 è il runtime server-side compatibile con la configurazione AlterVista rilevata.
- MySQL/InnoDB è la futura fonte autorevole, dopo migrazione e gate verificati.
- Next.js/React/TypeScript restano nel toolchain di sviluppo, nel laboratorio isolato e nei contratti tipizzati; non vengono distribuiti come frontend pubblico né presunti come runtime Node server-side su AlterVista.
- Nessun costo aggiuntivo e nessun software da installare sul PC.

## Documentazione R15
- [Application Engine Foundation](docs/R15-APPLICATION-ENGINE-FOUNDATION.md)
- [Inventario persistenze e writer](docs/R15-PERSISTENCE-INVENTORY.md)
- [Confini di sicurezza](docs/R15-SECURITY-BOUNDARIES.md)
- [Piano d'implementazione e gate](docs/R15-IMPLEMENTATION-PLAN.md)
- [R15.3 — Riconciliazione stati operativi](docs/R15.3-OPERATIONAL-STATE-RECONCILIATION.md)
- [Engine](engine/README.md)
- [Migrazioni MySQL](engine/migrations/mysql/README.md)

## Sicurezza e rilasci
I file locali, le credenziali, i token OAuth, le cache, i lock, i retry, i gate, i log runtime e i backup non devono entrare nel repository. Le migrazioni sono artefatti di sviluppo e non vengono eseguite automaticamente. Nessun workflow distribuisce file su AlterVista.
