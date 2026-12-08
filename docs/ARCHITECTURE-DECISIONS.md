# DealFinder — decisioni architetturali aggiornate

## Baseline e hosting
- Baseline operativa dichiarata dall'utente: **v3.7.10.6**.
- Il `.htaccess` principale della ROOT specifica `AddHandler av-php84 .php`.
- AlterVista offre PHP server-side; non si presume un runtime Node.js persistente.
- Il database AlterVista è MySQL 8.0; l'accesso esterno al DB non è disponibile.
- Nessun cambio hosting e nessun costo aggiuntivo.

## Frontend — congelato
Il frontend pubblico esistente è definitivo. Non va ricostruito, ridisegnato, convertito in React o sostituito da Next.js. Template PHP, markup, CSS, JavaScript, immagini, font, testi, layout, responsive, interazioni, URL e SEO restano invariati.

La stessa cautela vale per l'interfaccia Admin: si possono migliorare i servizi dietro i controlli, ma non cambiare la UI senza richiesta esplicita.

## Backend — libero di evolvere
Si può riorganizzare il backend in moduli PHP, servizi applicativi, contratti, repository, API, job, sicurezza e monitoraggio. Gli endpoint e i comportamenti esterni restano compatibili per evitare regressioni.

## Ruolo di Next.js
Next.js/React/TypeScript restano nel laboratorio di sviluppo, nel toolchain, nei contratti tipizzati e nei test isolati. Non vengono usati come server Node in produzione su AlterVista. Il motore server-side live resta PHP.

## Persistenza
- MySQL/InnoDB è la destinazione autorevole futura.
- Filesystem ancora autorevole per gli stati operativi; MySQL in mirror/guard.
- Nessun cutover SQL è avvenuto o autorizzato.
- Segreti e credenziali restano in configurazione privata protetta.
- Asset, build e sorgenti restano nel filesystem.

## Sicurezza e rilasci
- Mai versionare configurazioni locali, credenziali, token, cache, lock, retry, gate, log o backup.
- Nessun deploy o modifica DB live implicita.
- Migrazioni versionate, checksum, schema inspector read-only, backup e rollback.
- Promozione di MySQL a fonte autorevole solo dopo inventario completo di tutti i writer, prove concorrenti e approvazione esplicita.

## Prototipo R14
R14 è un prototipo tecnico storico. La sua UI non è un riferimento approvato e non deve essere adottata nel sito pubblico.

## Riferimenti hosting
- [AlterVista — PHP](https://help.altervista.org/it/PHP)
- [AlterVista — database MySQL](https://help.altervista.org/it/Classi_di_potenza_database_Mysql)
- [AlterVista — aggiornamento PHP 8.4 e MySQL 8.0, forum staff 2026](https://forum.it.altervista.org/problemi-tecnici-account/295500-problemi-di-aggiornamento-versione-php.html)
