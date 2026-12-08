# DealFinder Next — decisioni architetturali

## Direzione

- Next.js App Router, React e TypeScript sono la base del frontend di destinazione.
- Il primo target di hosting da dimostrare è Next.js static export + PHP same-origin + MySQL su AlterVista.
- Non assumere la disponibilità di un processo Node.js persistente su AlterVista.
- La build è eseguita in GitHub Actions; il deploy resta manuale e subordinato ai gate di compatibilità.
- MySQL/InnoDB è la destinazione autorevole per gli stati applicativi, con migrazione per domini e rollback verificabile.

## Confini attuali

- R13 è un laboratorio isolato con `basePath=/__df_next_r13`, pagine non indicizzabili e dati sintetici.
- R12 fornisce il contratto TypeScript e il fixture service PHP; non legge MySQL e non interroga marketplace.
- Il file `ProductIdentityMatcher.php` è incluso come riferimento storico per l'identità prodotto; non è collegato al runtime Next.
- Le API PHP sono read-only nel POC. Non introdurre writer, import, purge o cutover.
- La preview non viene pubblicata su AlterVista e non modifica il sito live.

## Gate prima di qualsiasi rilascio

1. Build Next autentica e lockfile verificato.
2. Typecheck strict e audit dipendenze.
3. Smoke HTTP di routing statico, asset, API PHP, validazione input e metodi consentiti.
4. Test browser responsive/accessibilità/SEO e confronto visuale.
5. Verifica effettiva su ambiente AlterVista di rewrite Apache, MIME, fallback 404, URL e API same-origin.
6. Verifica successiva di persistenza MySQL reale, sessioni/CSRF e limiti runtime.

Nessun gate è superato per il solo fatto che la build cloud sia verde.
