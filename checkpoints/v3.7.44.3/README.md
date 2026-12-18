# DealFinder v3.7.44.3 — candidata, non deployata (18 dicembre 2026)

Baseline accettata dall'owner: v3.7.44.2 + hotfix routing/footer e bootstrap commerciale; 9/9 verifiche utente. Smart Product Titles Advanced e famiglia v3.7.43 chiuse. La v3.7.44.3 è una candidata FTP privata, non una baseline accettata.

## Perimetro
Directory Brand alfabetica con ricerca, conservazione route e footer; rimozione del solo filtro del mega-menu Categorie. Moderazione segnalazioni in Configurazioni Admin, sidebar invariata; retention operativa limitata, comando CLI privato. Coupon con validazione e scadenza già presenti e ricollaudati. Nessuna migrazione o deploy automatico, nessun servizio a pagamento. 17 sostituzioni/2 aggiunte/zero rimozioni. PHP/MySQL e Next.js static export preservati.

## Risultati locali
551 lint PHP; 6 controlli sintassi JS; 632 guard Next (462 route + 170 entry); 344 verifiche commerciali e scripted PDO preesistenti; 19 lifecycle scripted PDO; 8 front controller CLI; 84 browser commerciale; 56 browser Search fallback; 25 browser Brand/mega-menu/Admin; 88 engine Advanced; 42 React/Search/Compare browser; 18 asserzioni SQL su MariaDB/InnoDB isolato. Totale 1873 controlli/scenari, non equivalenti ad accettazione. 26 warning PHP 8.4 vendor identici alla baseline. Round-trip integrale 1557/1559 file, precheck 36 percorsi. Nessuna prova nuova su produzione, nessun PDO privato reale, nessun cron verificato. Il browser usa fixture offline; le query SQL sono eseguite in bootstrap isolato, non connessione PDO end-to-end. Nessuna nuova run CI pubblica attribuita a questo rilascio; le 84 prove sintetiche storiche restano storiche.

SHA-256 archivio FTP privato: `dc90b7da3fea1c218906b513a47eafec7849ffdd3fda820b1041fad25b0278ca`. La patch, i rollback e le evidenze private sono conservati dall'owner, non pubblicati qui.

## Stato roadmap
1–4, 5.1 e 5.2: 100% (chiuse). 5.3: stima tecnica 97%, candidata v3.7.44.3; restano configurazione privata/retention verificata, coupon reali autorizzati e collaudo/accettazione live. 5.4 v3.7.45: 40%; 5.5 v3.7.46: 35%; 6 v3.7.47: 5%; 7 v3.7.48: 0%. Le percentuali successive sono storiche. Obiettivo v3.7.48, budget zero. Non riaprire fasi concluse.
