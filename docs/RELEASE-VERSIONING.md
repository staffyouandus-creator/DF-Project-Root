# DealFinder — versione unica del prodotto

## Convenzione definitiva
DealFinder ha una sola versione pubblica e un solo contatore RC globale. Il numero stabile ha tre segmenti: v3.7.11, v3.7.12, v3.7.13…
Le revisioni di prova non incrementano la versione stabile. Si rappresentano con un suffisso RC progressivo globale:
- v3.7.11 (RC11)
- v3.7.11 (RC12)
- v3.7.11 (RC13)
- …
- v3.7.11 (RC46)
- versione stabile: v3.7.11
- ciclo successivo: v3.7.12 (RC47).
Il contatore RC non si azzera fra una versione stabile e la successiva. La prima candidata con la convenzione semplificata parte da RC11, come concordato. Ogni nuova candidata effettivamente pubblicata incrementa il contatore di uno; i normali commit interni che non costituiscono una nuova candidata non consumano un numero.

## Regole operative
1. Un'unica versione DealFinder per frontend, backend, CMS, Search, Compare, Hub e moduli collegati.
2. Nessun identificativo R17/R18, sotto-release o numero FE/BE nella schermata Admin.
3. Nessuna versione applicativa autonoma esposta come release DealFinder. Le versioni di librerie, schemi DB, browser extension e dipendenze restano metadati tecnici interni, non versioni del prodotto.
4. Admin mostra una sola riga: DealFinder | v3.7.11 (RC11). Alla promozione stabile: DealFinder | v3.7.11.
5. Non aggiungere colonne, campi, registri, pannelli o Release Manager per gestire le RC.
6. Il manifest interno mantiene version, channel, rc_sequence e l'elenco dei componenti coperti. La UI non espone campi tecnici aggiuntivi.
7. La versione installata in produzione resta v3.7.10.6 finché l'utente non installa la patch stabile v3.7.11. Le candidate non modificano la produzione.
8. La versione stabile successiva sarà v3.7.12; la prima RC avrà il progressivo globale successivo all'ultima RC utilizzata.

## Compatibilità storica
La produzione corrente v3.7.10.6 è una versione storica a quattro segmenti. Non va rinominata retroattivamente e rimane valida come baseline installata. La nuova convenzione entra in vigore dalla prossima versione stabile v3.7.11.
