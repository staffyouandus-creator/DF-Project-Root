# DealFinder — indice di provenienza e consolidamento pubblico

Data: 22 dicembre 2026. Per scelta dell'owner le repository rimangono pubbliche, con contenuti limitati. Questo consolidamento comprende una fusione delle genealogie Git, senza pubblicare nuovi sorgenti operativi o importare snapshot ROOT e workflow storici nella struttura attiva.

| Repository | Ruolo | Riferimento immutabile precedente al consolidamento |
|---|---|---|
| [dealfinder-next](https://github.com/staffyouandus-creator/dealfinder-next) | stato e checkpoint canonici | [504392cb](https://github.com/staffyouandus-creator/dealfinder-next/commit/504392cbccc98a44301857b2630b350b6dd42404) |
| [dealfinder-production-root-vault](https://github.com/staffyouandus-creator/dealfinder-production-root-vault) | archivio storico, non baseline di deployment | [9b0df81c](https://github.com/staffyouandus-creator/dealfinder-production-root-vault/commit/9b0df81c13057e7c977038e859f7827726c5dbca) |
| [dealfinder-qa](https://github.com/staffyouandus-creator/dealfinder-qa) | CI pubblica con contenuti sintetici | non incorporata nel consolidamento |

Ulteriori checkpoint storici esportati dai rami separati: [ultima manutenzione .41](https://github.com/staffyouandus-creator/dealfinder-next/commit/6e308505d1e75a71d51d816195a203dad01170aa), [interoperabilità .42](https://github.com/staffyouandus-creator/dealfinder-next/commit/6a5749adc9c5b9c924a6e33da792602d3d566672), [AI e checkpoint .44.3](https://github.com/staffyouandus-creator/dealfinder-next/commit/7111b88e76319131f289d41f848f9d0863fdf448).

Tutti i commit raggiungibili dai quattro rami e dal tag storico del vault sono preservati come antenati del nuovo main canonico, con i loro hash originali. I rami e il tag originali restano riferimenti storici nel repository di origine e nella copia di sicurezza privata, senza duplicare rami attivi o workflow di produzione. La struttura corrente del repository canonico conserva esclusivamente il suo albero e la documentazione aggiornata; i sorgenti completi della release restano privati, non distribuibili qui. Nessuna riscrittura o cancellazione di commit.

Per le QA pubbliche rimane separato dealfinder-qa; eventuali nuovi sorgenti idonei alla pubblicazione richiedono una valutazione esplicita, con priorità a harness e dati sintetici.

Lo stato corrente è [v3.7.46 stabile](../checkpoints/v3.7.46/README.md), non il vecchio snapshot, la release storica o un laboratorio.
