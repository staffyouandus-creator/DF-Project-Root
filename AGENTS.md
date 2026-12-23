# Istruzioni operative del progetto DF-Project-Root

Il portale è DealFinder; questo repository (staffyouandus-creator/DF-Project-Root) è il riferimento canonico pubblico del progetto. Leggere prima [la guida di ripartenza senza chat](docs/project/RIPARTENZA-SENZA-CHAT.md), il dossier, la roadmap corrente, il registro aggiornamenti e il checkpoint dell'ultima baseline accettata.

## Obbligo di tracciabilità

Ogni intervento, anche un hotfix, modifica grafica, aggiornamento dati/schema, decisione, test, rollback o sola documentazione, deve essere registrato nella repository canonica prima di dichiarare concluso il lavoro. Applicare [il protocollo](docs/project/PROTOCOLLO-AGGIORNAMENTI.md). Mantenere [CHANGELOG.md](CHANGELOG.md), roadmap e checkpoint pertinenti coerenti con il risultato verificato; indicare versione/commit, modifiche, motivazione, test eseguiti e limiti. Associare release soltanto a componenti effettivamente implementati; nessuna assegnazione anticipata per punti non implementati.

Preservare la cronologia Git, la baseline, gli URL, i contratti, la sicurezza, la compatibilità e il budget incrementale €0. Nessun deploy automatico o ampliamento implicito della roadmap. Il codice operativo completo, i backup, i dati reali, i segreti, le configurazioni e gli artefatti strategici rimangono privati: pubblicare soltanto materiali autorizzati e sintesi sanificate. Non copiare chat o allegati privati.

Se un aggiornamento non può essere registrato (accesso/permessi/CI), segnalarlo esplicitamente come pendente, conservare privatamente le evidenze e completare la registrazione appena possibile; non dichiarare l'intervento integralmente concluso prima della verifica del commit remoto.
