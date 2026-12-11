# Installazione e collaudo — v3.4.0

## Pacchetti

ROOT COMPLETA è una copia pulita dell'applicazione, con documentazione e test. La PATCH da 3.3.7 contiene esclusivamente file nuovi/modificati. Non ci sono nuove eliminazioni o spostamenti. Per passare da una release antecedente, ricostruire la linea di patch oppure usare ROOT; le eliminazioni storiche v3.3.6 sono in `docs/RIMOZIONI-3.3.6.json`. La sovrascrittura di uno ZIP non rimuove file obsoleti. Non cancellare alla cieca directory sul server.

## Procedura consigliata

1. Salvare backup privato di codice, file nascosti, configurazioni operative (anche legacy), database, cache e stato del budget provider. Annotare versione attuale e modalità di ripristino.
2. Preparare uno staging isolato a partire dalla ROOT 3.4.0 oppure applicare PATCH esclusivamente su 3.3.7 correttamente installata. Conservare file `.htaccess`; non modificare il live e non pubblicare archivi con segreti.
3. Riportare le configurazioni private solo nell'ambiente autorizzato; non duplicarle inutilmente. Impostare permessi coerenti con hosting e scrittura delle cache. Non è necessaria alcuna migrazione DB. Non eseguire test CLI su una copia operativa o con credenziali.
4. Verificare su staging: HTTPS e cookie Secure; header e caching; homepage e caroselli; navigazione, mega-menu, traduzioni; Search e filtri; Compare; Blog e feed; cataloghi, collezioni, marketplace e Hub; link affiliati/Forward e provenienza reale; contatti, iscrizione e disiscrizione su DB di test; URL storici. Verificare moduli Apache disponibili. Per i provider reali usare un budget autorizzato e controllato.
5. Controllare desktop, tablet e mobile con screenshot e interazione; verificare LCP/INP/CLS e accessibilità. CSP/HSTS non sono stati introdotti: richiedono un rollout HTTPS e analisi delle risorse esterne. Non dichiarare il live validato prima di questi controlli.
6. Solo dopo approvazione del titolare, distribuire in produzione con rollback disponibile. Per rollback ripristinare dal backup i file modificati e rimuovere soltanto i nuovi file della 3.4.0 elencati nel manifesto; preservare i dati operativi creati nel frattempo.

## Controlli ripetibili

Ambiente locale: PHP CLI (testato 8.4), Node, Python 3 con lxml, Apache 2.4 con rewrite, headers, expires, deflate e PHP. Il server non necessita Node/Python. Usare una ROOT pulita senza cache operative o credenziali. In locale (output fuori dalla ROOT):

```sh
python -B tests/release_check.py . --output /tmp/df-release.json
python -B tests/audit.py . --output /tmp/df-audit.json
php tests/dependencies.php . > /tmp/df-dependencies.json
```

Per una verifica di consolidamento senza modifiche grafiche, aggiungere `--baseline /percorso/3.3.7` al release check. Per il collaudo HTTP servire le due copie pulite su porte loopback differenti e lanciare (esempio):

```sh
python -B tests/regression.py --baseline http://127.0.0.1:18971 --candidate http://127.0.0.1:18972 --baseline-version 3.3.7 --candidate-version 3.4.0 --extended-blog --output /tmp/reg.json
python -B tests/http_policy.py . --baseline http://127.0.0.1:18971 --candidate http://127.0.0.1:18972 --output /tmp/http.json
python -B tests/seo_integrity.py --candidate http://127.0.0.1:18972 --output /tmp/seo.json
```

Il test HTTP crea e rimuove file sintetici nella copia candidata: mai eseguirlo su staging pubblico o produzione. Il manifesto ROOT contiene gli hash dei file distribuiti, escluso il manifesto stesso; verifica l'integrità del pacchetto, non l'autenticità di una sorgente sconosciuta. Le configurazioni private non sono incluse né attese nel manifesto.
