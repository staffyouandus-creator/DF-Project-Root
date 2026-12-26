# Protocollo permanente — registrazione di tutti gli aggiornamenti

Decisione del responsabile del progetto, 23 dicembre 2026. **DF-Project-Root** è la fonte documentale canonica. Il protocollo vale per ogni ciclo di sviluppo, agente, conversazione e release, indipendentemente da rilevanza o dimensione della modifica.

## Prima di chiudere ogni intervento

1. Identificare la baseline accettata, lo stato della roadmap e l'intervento autorizzato.
2. Registrare nel [CHANGELOG](../../CHANGELOG.md) data, tipo di modifica, descrizione, motivazione, impatto e stato: proposta, implementata, candidata, installata, collaudata, ritirata o sospesa. Per interventi riservati pubblicare solo descrizione sanificata e non dettagli operativi.
3. Aggiornare i documenti interessati: [roadmap](ROADMAP.md), [decisioni](DECISIONI.md), [QA](QA-EVIDENZE.md), [architettura](ARCHITETTURA.md), [UI/UX](UI-UX.md) e checkpoint di release, ove pertinenti. Lasciare senza release i punti non ancora realizzati; applicare sempre la legenda visiva della roadmap: ✅ e grassetto per C/C/R accettati; 🚧 e “Work in progress...” per P/C/P in corso o con verifica residua; ❌ rosso per E; ⏸️ sospesi espliciti, ○ da avviare, ↪ ridimensionati; non attribuire spunte a punti non conclusi; aggiornare anche il quadro d’insieme se cambia una priorità, un vincolo o un gate; ricalcolare le percentuali Work in progress... dai [gate documentati](AVANZAMENTO-GATE.md), rigenerare il cruscotto e le checklist tramite `python3 ci/verify-project-governance.py --write-dashboard` dalla root dopo aggiornamento matrice/gate (evidenze acquisite, residue, percentuale complementare e fuori perimetro; titoli espandibili con ✅ e grassetto per fasi concluse, ☑︎ con sfondo grigio proporzionalmente più intenso e percentuale 🚧 per parziali, ☐ per da avviare); specificare scopo originario, valore aggiunto e gate di accettazione per ciascun ID; dettagliare ogni gate nel registro con significato pratico e prova/limite oppure criterio di chiusura, senza alterarne la ponderazione; nella roadmap usare la sintesi in due liste «Già acquisiti:» e «Da completare:», una casella per gate, grassetto solo su titoli e percentuali, residuo e rapporto dei gate tra parentesi, voci in peso normale; mantenere storico e motivazioni delle decisioni superate.
4. Registrare evidenze effettive: test eseguiti, conteggi, ambiente (sintetico/laboratorio/reale), esito, limiti e prove residue; distinguere candidato da accettazione. Aggiungere riferimenti Git e CI pubblici verificati, senza segreti o dati privati.
5. Salvare con commit esplicito, non riscrivere cronologia, verificare branch remoto e collegamenti. Quando occorre QA aggiornarne il repository separato e conservare l'esito; non dichiarare test superati senza averli verificati.
6. Allineare il kit privato, la [guida di ripartenza senza chat](RIPARTENZA-SENZA-CHAT.md) e le istruzioni della conversazione successiva al nuovo checkpoint. Non pubblicare codice strategico, backup, credenziali, configurazioni, chat integrali, dati reali o contenuti commerciali non autorizzati.

Per un cambiamento solo documentale non è necessaria una nuova release del portale; il commit e l'annotazione nel registro sono sufficienti. Per una release operativa applicare inoltre precheck, manifest, rollback e gate di accettazione, senza installare il kit di continuità. Se l'aggiornamento GitHub è bloccato, segnalarlo come pendente e conservare le evidenze privatamente; non dichiarare chiuso il ciclo finché la registrazione non è verificata.

## Modello di registrazione

- Data / versione (solo se effettiva) / riferimento del commit o checkpoint
- Intervento e motivazione; requisiti/decisioni coinvolti
- Perimetro modificato e impatto; stato reale
- QA eseguita, esiti, limitazioni e regressioni
- Gate residui, rollback se applicabile e prossima azione

Ogni nuova registrazione si integra con le precedenti, senza riscrivere la roadmap storica congelata. La CI pubblica resta a costo incrementale zero e usa esclusivamente fixture e materiali pubblicabili.


## Riservatezza della ricerca comparativa (decisione del 26/12/2026)

Nei repository pubblici documentare esclusivamente requisiti, scelte, implementazioni ed evidenze proprie di DealFinder. Non riportare nomi, link, analisi, screenshot, asset o riferimenti identificanti di concorrenti o fornitori oggetto di indagine riservata. Conservare gli originali, le fonti e le valutazioni comparative nella repository privata. Le copie pubbliche di documenti storici possono essere sanificate nei soli riferimenti identificanti, preservando ID, stati, date e significato; non riscrivere la cronologia Git senza decisione esplicita.
