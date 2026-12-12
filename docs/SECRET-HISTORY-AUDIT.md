# DealFinder — audit segreti nella cronologia Git

**Repository:** staffyouandus-creator/dealfinder-next  
**Visibilità:** pubblico, su richiesta esplicita del proprietario.  
**Workflow:** `.github/workflows/secret-history-audit.yml`  
**Scanner:** Gitleaks CLI 8.30.1, installato da modulo Go fissato alla versione.  
**Stato iniziale:** prima esecuzione attesa dopo il commit del workflow.

## Perimetro

- Checkout GitHub Actions con `fetch-depth: 0`.
- Tutti i ref scaricati e tutti i commit raggiungibili tramite `git log --all --full-history`.
- Scansione degli archivi annidati fino alla profondità configurata.
- Redazione al 100% durante la scansione.
- Nessun accesso a GitHub Secrets, configurazioni private di AlterVista, database live o account provider.

## Protezione dei risultati

Il report JSON grezzo viene conservato soltanto nel runner temporaneo e non viene caricato come artefatto. Il summarizer conserva esclusivamente:
- ID della regola;
- percorso del file;
- SHA del commit;
- numero di riga;
- fingerprint tecnico.

Non conserva né stampa `Secret`, `Match`, `Line`, messaggi, email o altri valori di contenuto. Un test sintetico verifica che un segreto sentinella non possa entrare nel riepilogo.

## Interpretazione

- Zero findings: nessuna corrispondenza delle regole Gitleaks abilitate nei contenuti Git raggiungibili esaminati; non è una garanzia assoluta di assenza di segreti.
- Uno o più findings: il workflow fallisce e rende disponibile soltanto il riepilogo redatto. Il percorso e il commit consentono di esaminare il contesto senza esporre il valore.
- Credenziali reali eventualmente individuate: prima revoca/rotazione presso il provider; eventuale riscrittura della cronologia pubblica è un'operazione distinta, con backup e approvazione, non automatizzata.
- Le credenziali contenute nell'archivio originale locale (password MySQL, chiave privata Google service account e token OAuth) non vanno confuse con il contenuto del repository: il kit e le configurazioni private non devono essere caricati su GitHub.

## Limiti

Lo scanner dipende dalle regole Gitleaks e dai contenuti effettivamente raggiungibili dai ref scaricati. Non certifica file mai versionati, credenziali esterne, segreti memorizzati negli account provider o dati non inclusi nella cronologia Git. Non sostituisce rotazione delle chiavi né verifica live dei servizi.
