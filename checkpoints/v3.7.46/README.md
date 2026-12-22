# DealFinder — checkpoint v3.7.46 stabile

22 dicembre 2026. Versione stabile consegnata e accettata come riferimento dall'owner. Il rilascio operativo e le prove dettagliate rimangono negli archivi privati dell'owner, non in questo repository pubblico. Il checkpoint non è un installatore.

## Risultato

- Consolidamento del monolite modulare C (v3.7.45.24–.27).
- Risoluzione strutturale LKI (famiglia .28): identità prodotto e prezzo trattati separatamente, conservazione temporanea, aggiornamento esplicito, preferiti e soglie conservati. La cancellazione automatica delle quotazioni scadute è stata riscontrata in produzione.
- Rifiniture coerenti in Account, Preferiti e Alert: guida aggiornamento, filtri, stato e CTA, controlli delle soglie, gestione dei preferiti da configurare.
- Promozione di versione con riallineamento dei bundle Next interessati; altri contenuti invariati rispetto al rilascio precedente. Nessuna riscrittura generale del frontend.

## Evidenze

| Collaudo | Esito |
|---|---:|
| UI Account su browser, fixture sintetiche, 7 lingue, desktop/mobile | 1.454/1.454 |
| Ripetizione italiana sul pacchetto combinato | 188/188 |
| Build Next delle superfici coinvolte, incluse pagine tecniche | 465/465 |
| Parità DOM/record e attivazione PHP delle varianti coinvolte | 462/462 |
| Rifiuto fingerprint obsoleto; rifiuto bundle non valido | 462/462 ciascuno |
| Controlli delle altre superfici Next | 170/170 |
| Source pin Next39 invariati | 64/64 |

I test browser sono stati effettuati con API sintetiche e traffico provider bloccato; non equivalgono a una prova end-to-end di tutte le funzionalità sul sito live. Il collaudo LKI in produzione è distinto dal laboratorio. Non si dichiara completato l'intero progetto: si chiudono la transizione architetturale e il problema LKI nel perimetro approvato.

## Continuità

Rilascio incrementale di 11 sostituzioni; rollback e cumulativa separati, istruzioni verificate e nessuna cancellazione richiesta. Il repository pubblico tiene solo questo resoconto; sorgenti operativi, artefatti, log, configurazioni e dati reali non sono pubblicati qui.

[Riferimento roadmap aggiornato](../../docs/ROADMAP-STATO-2026-12-22.md).
