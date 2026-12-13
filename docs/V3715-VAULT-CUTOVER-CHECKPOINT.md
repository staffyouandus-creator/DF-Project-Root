# DealFinder v3.7.15 — Creators Vault cutover checkpoint

Baseline di produzione: v3.7.14, utente conferma funzionamento il 13 dicembre 2026. Non sono state eseguite modifiche o DDL su AlterVista. Branch work/v3.7.15 derivato dal checkpoint c47316ed7c32e93d0a0558f252e38552e6b4fc1f; baseline esatta 1525 file, 519 PHP, SHA-256 033fff15a17a6e6bcce5d3f3c4e773f0a767f0e23494caeb926296aa49302f5d. Lo screenshot live precedente conferma Vault 0/6, schema altri domini operativo (ledger storico separato).

## Intervento

Overlay engine/patches/v3715-vault-cutover-wiring.py: sette sostituzioni previste, zero nuove tabelle nel deploy, zero file eliminati. Controller e renderer Admin preservano la gestione legacy quando lo schema non esiste o è file, anche senza chiave; schema parziale e attivo SQL con chiave errata fail closed. Separare import cifrato da attivazione, ricontrollare snapshot e HMAC in nuova anteprima, richiedere password/MFA/conferma writer esterni arrestati e pausa con EX. Allineati entrambi i punti di ammissione Admin e gate versione; nessuna eccezione a scritture generiche. Import iniziale non cambia autorità. Ritorno file solo con revisioni pristine e confronto identico.

Routing: preservare differenza tra route non esplicita, route @default e profilo nominato. Alias SQL implicit con envelope vuoto e risoluzione dinamica del profilo default; nessuna duplicazione di chiavi. Le restrizioni require_marketplace_profiles e _df_portal_market_credentials vengono applicate anche con autorità SQL. Nomi ambigui e mapping fuori dai sette marketplace bloccano import. Test con 4 contesti x 7 mercati, nessuna richiesta provider. Il nome legacy default annidato, distinto dal default top-level, viene rifiutato: non correggere in modo automatico eventuali configurazioni reali.

## Evidenze

- Run 49088932078: stop al primo anchor di sorgente, prima del test DB; corretto con 9f505c710aed2631a615dd2ed3507bfd881d1bfc.
- Run 49089067621, job 151001204372: success, 54 asserzioni di migrazione separata, parità runtime, revoca, fonte cambiata, alias, rollback, nessun dato reale. Questo run precede l'ultimo allineamento del controller; non equivale a certificazione del percorso Admin HTTP.
- Ultima revisione 7b0e6fcd793feb09d5999da0e829a74b81734d76: corretti entrambi i gate di ammissione e limite action del controller, esclusività solo transizione esplicita, verifica versione e collisioni profili. Run 49089166623 (contratto) e 49089166624 (Admin HTTP) in corso alla registrazione. Il test HTTP usa accesso/MFA reali in laboratorio, DDL manuale simulato e credenziali sintetiche, prova CSRF, pausa, conferma, import, attivazione e rollback. Non dichiarare successo finché esito verificato. Non è stato generato kit installabile v3.7.15.

## Gate rimanenti

Completare entrambe le QA sulla stessa revisione, assicurare parità pubblica completa, audit segreti e packaging allowlist/rollback. Preparare migrazione manuale separata delle sei tabelle mediante DDL originale r17-creators-vault-v1.sql, solo dopo conferma backup e assenza tabelle; non ripetere se parziali. DDL MySQL non transazionale: mantenere pausa e non attivare con schema parziale. Generare chiave di 256 bit fuori repository e chat (strumenti già disponibili, nessun software aggiuntivo), custodire backup sicuro separato prima dell'import. Non inserire chiave o credenziali in SQL, ZIP pubblico o log. Verificare autorità file e preflight, poi import e seconda conferma. Nessuna cancellazione dei legacy o attivazione live senza procedura. La protezione di rollback non consente di ripristinare file vecchi dopo modifiche SQL. Confermare in produzione dopo rilascio, non passare al punto 3 prima di chiudere il punto 2.
