# Decisioni architetturali iniziali

- Next.js App Router, React e TypeScript sono il framework e le tecnologie frontend di destinazione.
- Prima distribuzione da verificare: `output: export` per Apache/AlterVista; non implica runtime Node sul server.
- Le API PHP same-origin restano il backend transitorio e il punto di integrazione.
- MySQL/InnoDB è la destinazione autorevole per gli stati applicativi. La migrazione va fatta per domini, con dual-read/write controllati, verifiche di parità, writer sospesi e rollback; non effettuare cutover live automatici.
- Segreti, credenziali, cache reali, snapshot reali e dump database non entrano nel repository.
- Nessun deploy automatico verso AlterVista. GitHub Actions produce solo un artefatto di preview non indicizzato.
- La produzione v3.7.10.6 non viene modificata da questa pipeline.
