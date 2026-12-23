# DealFinder — checkpoint operativo v3.7.33
Data: 16 dicembre 2026. **Produzione v3.7.33 confermata funzionante dall'utente.** Non reinstallare. Nessuna candidata v3.7.34 creata.
## Ricostruzione verificata
ROOT privata originale v3.7.30.zip SHA-256 f86b66559e56c1a95b929cd701c87817da0e632ac2f31649b63b25757e293b1d (8256 file). Le patch ufficiali v3.7.31 (23 sostituzioni), v3.7.32 (2 sostituzioni + 2 nuovi), v3.7.33 (2 sostituzioni + 1 nuovo) formano un delta di 26 file distinti, 23 sostituzioni + 3 nuovi. 30 checksum dei tre kit e 27 preimmagini di rollback verificati. La ricostruzione non rappresenta una copia aggiornata dei dati live.
Kit v3.7.31 SHA-256 f5a508db4c3b4a3d270e64facbb0b3877f3b659590f4099d0e7c65ffd0bca857.
Kit v3.7.32 SHA-256 11183dba287bc70b1a09a4998751ee4bce9cfe5aaa759bc65606974663f97e90.
Kit v3.7.33 SHA-256 96f619ace471b00ffeafbd65452fd2bcec5732108a4bcc54e378314f5cfeeea7.
Il [delta cifrato](source-delta.zip.gpg.b64) contiene esclusivamente i file cambiati, manifest e istruzioni di ricostruzione. Git blob c0099a7657a2b93455d28b5d1df13ac88cd29970. Decodificare base64, verificare SHA-256 del ciphertext 7552a0f62e92528b33f69ed188844982bbf37e858f87f009d58547244aa33292, decifrare con la chiave QA dedicata già in custodia all'utente, verificare SHA-256 del delta ZIP c21cf2b129983b122fa365f815bc723424b6b3cb9edfdec1cc5a0cf26da55c4b. Non installare il delta, non pubblicare la chiave, la ROOT, i backup o le configurazioni.
## Sorgenti e collaudi
- v3.7.32 Next export dimostrativo: commit 3bef31219022667919e3e1ae1fb6d4afc74e32f7, [CI](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/49746658498), 22 test contratto e 4 browser. Non deployato.
- v3.7.32 griglia categorie React precompilata: commit 888264440a56743ec333528672641981bcf3ea6a, [CI](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/49747993001) 7/7, 56 card; 15 PHP locali.
- v3.7.33 React dinamico categorie/collezioni/guide: commit c71cb213ecd45d72bb086479456c911407263516, [CI](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/49750263880), 28 Chromium e 10 PHP locali. Asset 203872 byte, SHA256 77342356eff22fceab857bd5495e5d5a765745ddb65e9de79a75f9e11597e3f9.
- Backend v3.7.31: 175 test locali, [80 SQL](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/49743106987), [23 HTML](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/49744981207) superati. Fixture sintetiche. Cron esterni e copertura globale Admin non certificati separatamente; non riaprire la fase senza regressioni.
## Roadmap congelata
1. Sviluppo v3.7.31: concluso.
2. Collaudo e installazione: concluso.
3. Consolidamento backend previsto: concluso.
4. Replatform Next.js a parità grafica: in corso.
5. Frontend definitivo ispirato a https://it.dealseek.com/: successivo.
6. Collaudo finale e conclusione: successivo.
## Prossimo obiettivo
v3.7.34: passare dalla migrazione dei singoli componenti verso un percorso pubblico effettivamente servito da Next.js/static export e PHP, senza variazioni grafiche o URL/SEO, mantenendo fallback reversibile. Prima inventariare i componenti React già esistenti, riutilizzare i contratti v1 e le classi originali. Non sostituire l'intero frontend col prototipo R14. Non aggiungere fasi e non reinstallare versioni accettate. Le isole React attuali non equivalgono a routing Next attivo; misurare parità DOM e visiva e prestazioni, non dichiarare replatform concluso anticipatamente.
