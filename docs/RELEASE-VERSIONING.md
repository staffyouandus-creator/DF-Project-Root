# DealFinder — versione unica del prodotto

## Convenzione definitiva

DealFinder utilizza una sola versione pubblica del prodotto, composta da tre segmenti:

- v3.7.12
- v3.7.13
- v3.7.14

Non esiste un contatore RC globale da esporre o incrementare. Non si aggiungono suffissi RC, numeri R17/R18, sottoversioni o numerazioni frontend/backend alla versione visibile del prodotto.

## Regole operative

1. Una sola versione DealFinder copre portale, frontend, backend, CMS, Search, Compare, Hub, Blog e moduli collegati.
2. La versione aumenta soltanto quando un blocco funzionale cumulativo è completato e ha superato i gate di QA previsti.
3. I normali commit, rebuild, test, fixture, workflow e correzioni interne non consumano numeri di prodotto.
4. Durante lo sviluppo si mantiene la stessa versione candidata; il suo stato viene indicato nei documenti interni come in sviluppo, QA superata, candidata installabile o installata.
5. La UI pubblica e l'Admin non devono mostrare RC, numeri di branch, R17/R18, versioni di prova o identificativi dei job.
6. Il cockpit Admin mantiene soltanto lo specchietto informativo delle cinque applicazioni e legge le versioni realmente installate: Portal, Blog, Search, Compare e Hub. Queste versioni non diventano release indipendenti di DealFinder.
7. La versione installata in produzione cambia soltanto dopo caricamento e verifica live confermati dall'utente.
8. Una patch di rollback deve ripristinare il codice compatibile con lo schema e le autorità MySQL attualmente live; è vietato ripristinare una baseline pre-DDL.

## Stato corrente

- Produzione: v3.7.12, confermata funzionante.
- Candidata: v3.7.13, KIT-RILASCIO generato e QA CI superata, non installata.
- La v3.7.13 resta la candidata anche se vengono effettuati ulteriori commit e rebuild interni prima dell'eventuale installazione.
