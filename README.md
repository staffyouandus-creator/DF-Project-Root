# DealFinder — motore applicativo e replatform

Repository privato per modernizzare il motore applicativo DealFinder e migrare progressivamente il rendering pubblico, preservando integralmente il sito esistente.

## Stato corrente — 10 dicembre 2026

### Produzione AlterVista
- Versione applicativa Portale: **v3.7.10.6**.
- Release piattaforma installata: **R17 R11** (Frontend e Backend).
- MySQL autorevole: R6 configurazioni tecniche, R7 Partner Tag/Personalizzazione, R8 SEO, R10 Blog, R11 catalogo HERO e R16 dati/stati commerciali.
- L'utente ha verificato che homepage, Blog, articoli e creatività HERO restano visibili come prima.
- Non ripetere cutover o migrazioni già completate.

### Sviluppo
- Branch operativo: work/r17-read-only-engine-lab.
- Candidata cumulativa corrente: **R17 R12 RC1**.
- RC1 è l'unico identificativo candidato previsto per questo blocco: le correzioni interne restano sulla stessa candidata; niente RC2/RC3 per ogni commit.
- Il numero applicativo Portale resta **v3.7.10.6** durante la fase candidata. La promozione stabile porterà a **v3.7.10.7**, rimuovendo il suffisso RC1. La versione .7 non è installata né dichiarata pronta.
- Il vault Creators AES-256-GCM e il relativo flusso Admin sono integrati nel branch e collaudati su MySQL usa-e-getta; l'autorità di produzione resta sui file finché non sarà eseguita una migrazione esplicita approvata.
- Ultima CI verificata: run **48557922506**, successo. Include 94 asserzioni di allineamento release su 20 estensioni, 75 test MySQL del vault Creators, test Admin, build Next.js/TypeScript e test browser. La fixture CI è ridotta: il controllo tipografico completo è stato saltato perché non contiene il CSS pubblico. Questo non equivale a QA della ROOT completa né a una patch installabile.

## Versionamento — regola definitiva
- Mantenere i campi già presenti: Frontend, Backend, versione applicativa e relazione autonoma/condivisa/ereditata.
- Aggiungere **RC1 direttamente al testo della release FE/BE** già visualizzato.
- Non aggiungere colonne, campi, registri Admin o una nuova sezione Release Manager.
- Non generare nuove RC per le normali correzioni di sviluppo.
- Al rilascio stabile: FE/BE **R17 R12**, Portale **v3.7.10.7**. Le versioni successive (.8, .9, …) saranno assegnate soltanto a blocchi funzionali realmente completati.

## Roadmap prioritaria
1. Completare la persistenza MySQL delle configurazioni Admin, stati operativi, contatori, snapshot, lock metadata, recovery e audit, preservando R16 e distinguendo i lock OS dalla normale persistenza.
2. Completare CMS nativo e Newsletter, evitando duplicazioni e fallback silenziosi.
3. Integrare in modo sicuro il vault Creators con chiave esterna al database, importazione esplicita, MFA, audit redatto e nessuna esposizione dei segreti.
4. Proseguire la replatform Next.js App Router, React e TypeScript con build statiche CI, API PHP same-origin e fallback PHP; preservare tutte le pagine pubbliche, URL, SEO, lingue e interazioni.
5. Eseguire QA globale e preparare un unico rilascio cumulativo stabile.

## Vincoli
- Nessuna modifica arbitraria alla grafica pubblica; preservare tutte le pagine, non soltanto homepage e Blog.
- Nessun runtime Node persistente richiesto su AlterVista.
- Nessun CMS esterno aggiuntivo; proseguire con il CMS nativo.
- Nessuna installazione di software sul PC, salvo necessità dimostrata e approvata.
- Nessun DDL, cambio di autorità o deploy automatico in produzione.
- Niente patch intermedie da installare: consegnare una PATCH ROOT cumulativa e il relativo ROLLBACK ROOT, manifest SHA-256 e ZIP Windows/AlterVista verificato.
- Distinguere sempre CI/fixture, QA della ROOT completa e collaudo live.
