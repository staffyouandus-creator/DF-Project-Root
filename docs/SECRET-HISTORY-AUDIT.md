# DealFinder — audit segreti nella cronologia Git

**Repository:** staffyouandus-creator/dealfinder-next  
**Visibilità:** pubblico, su richiesta esplicita del proprietario.  
**Workflow:** `.github/workflows/secret-history-audit.yml`  
**Scanner:** Gitleaks CLI 8.30.1, installato da modulo Go fissato alla versione.

## Primo run — 49014221669

La scansione ha rilevato 24 corrispondenze della regola `generic-api-key`, tutte riconducibili allo stesso manifest di integrità delle dipendenze:
- 12 digest in `dependency-integrity.json` dentro `baseline-inbox/ROOT-SORGENTI.zip`;
- le stesse 12 righe nella copia estratta `root/app/modules/admin/dependency-integrity.json`;
- i valori delle righe segnalate sono digest SHA-256 esadecimali di 64 caratteri associati ai file vendorizzati, non credenziali.

Il file è stato verificato senza stampare i digest: le righe corrispondono a campi del manifest e le due copie sono identiche. Non sono stati trovati valori segreti nel riepilogo. Il run è fallito correttamente perché Gitleaks non conosceva ancora queste eccezioni.

## Allowlist stretta

Il file `.gitleaksignore` contiene soltanto i 25 fingerprint esatti (commit, percorso, regola e riga). Non sono ignorati l'intero file, la regola `generic-api-key` o il percorso. Il test `engine/release/test_gitleaks_allowlist.py`:
- verifica che l'allowlist contenga esattamente i 24 fingerprint attesi;
- rilegge le due copie storiche dal repository;
- controlla che le righe corrispondano a digest SHA-256 di 64 caratteri;
- verifica che la copia estratta e quella nell'archivio coincidano.

Il secondo run 49014936295 è terminato con successo: zero findings residui dopo l'applicazione delle sole 25 eccezioni esatte. Il test ha verificato l'identità delle due copie e la natura SHA-256 delle righe.

## Perimetro e protezione dei risultati

- Checkout GitHub Actions con `fetch-depth: 0`.
- Tutti i ref scaricati e tutti i commit raggiungibili tramite `git log --all --full-history`.
- Scansione archivi annidati fino alla profondità configurata.
- Redazione al 100%.
- Il report JSON grezzo resta nel runner temporaneo e non viene caricato.
- L'artefatto contiene soltanto ID regola, percorso, commit, riga e fingerprint; mai `Secret`, `Match`, `Line`, messaggi o valori.
- Nessun accesso a GitHub Secrets, configurazioni private di AlterVista, database live o account provider.

## Interpretazione e limiti

Zero findings dopo l'allowlist significa che le regole Gitleaks abilitate non hanno individuato altre corrispondenze nei ref e nei contenuti raggiungibili esaminati; non è una garanzia assoluta di assenza di segreti. Lo scanner non certifica file mai versionati, credenziali esterne o dati non inclusi nella cronologia Git.

Le credenziali eventualmente presenti nell'archivio originale locale (password MySQL, chiave privata Google service account e token OAuth) sono un tema separato: se ancora attive, devono essere ruotate presso i rispettivi provider. Nessuna revoca, riscrittura della cronologia pubblica o modifica live è automatica.


## Run 49141119834 — riesecuzione completata il 14 dicembre 2026

Il primo tentativo del run era stato cancellato durante l'installazione di Gitleaks; il job è stato rieseguito e completato con successo.

- Scanner: Gitleaks 8.30.1.
- Perimetro: checkout completo, tutti i ref e tutta la cronologia Git raggiungibile con `git log --all --full-history`.
- Redazione: 100%.
- Risultato: **0 finding**.
- Artifact metadata-only: ID `16722551971`, SHA-256 `9c42a2357c0bb71e839a0d9d9292a4cccea468357a8159e4b85207e28699ceae`.
- Il riepilogo verifica esplicitamente `raw_secret_values_in_summary: false`.

Il risultato non certifica file mai versionati, credenziali esterne o valori non riconosciuti dalle regole abilitate. Nessuna chiave è stata revocata o ruotata e nessun dato live è stato modificato.
