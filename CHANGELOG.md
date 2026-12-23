# Registro degli aggiornamenti — DF-Project-Root

Registro incrementale canonico del progetto DealFinder. Ogni aggiornamento successivo è registrato qui secondo il [protocollo permanente](docs/project/PROTOCOLLO-AGGIORNAMENTI.md). La cronologia precedente è preservata nel [dossier](docs/project/CRONOLOGIA.md), nei checkpoint e nella storia Git. Le versioni del portale non cambiano per aggiornamenti solamente documentali.

## 23 dicembre 2026 — Allineamento delle tre repository

- Denominazioni verificate: [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root) (canonica), [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA) (collaudi pubblici separati), [DF-Project-Draft](https://github.com/staffyouandus-creator/DF-Project-Draft) (archivio storico). Identità GitHub e genealogia conservate.
- Riferimenti, workflow QA e protocollo aggiornati; workflow storico di build privata in Draft mantenuto inattivo per evitare generazione di artefatti operativi su repository pubblica.
- Nessun cambiamento runtime, schema dati, versione o deploy. La baseline rimane v3.7.46. Il nome del prodotto resta DealFinder.
- Verifica remota: tre ID GitHub e le rispettive genealogie pre-rinomina conservate; 33 file documentali/configurazioni QA allineati (19 Root, 11 QA, 3 Draft), oltre a questa registrazione degli esiti. [CI Root](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/51260517457) superata. Tutte le sei suite QA riattivate dai cambi di riferimento sono verdi: [Curated public subset QA](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590295); [Synthetic adapted subset QA](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590348); [DealFinder v3.7.32 - unchanged UI component](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590478); [DealFinder v3.7.32 - Next frontend](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590310); [DealFinder v3.7.31 - acceptance regression](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590299); [DealFinder v3.7.33 - discovery DOM parity](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590326). Il collaudo dei due subset è stato ripetuto localmente e in CI sul commit Root verificato `e52fd01ce692bc895d760ddfa82ef182706cdbfd`. Nessuna build di produzione in Draft.

## 23 dicembre 2026 — Protocollo permanente di aggiornamento

- Introdotto obbligo di registrare ogni aggiornamento nel registro, nei documenti pertinenti e nel checkpoint, con verifica del commit remoto. La baseline v3.7.46 resta invariata.
- Nessun deploy, modifica runtime o database. QA separata, budget incrementale €0. La rinomina è registrata nella voce successiva sopra.

## 22 dicembre 2026 — Consolidamento v3.7.46

- Quattro tranche del monolite modulare e risoluzione LKI; baseline v3.7.46 accettata. [Checkpoint](checkpoints/v3.7.46/README.md).
- Consolidamento reale della genealogia delle repository, 128 file pubblicati dopo approvazione e 138 candidati adattati in 80 artefatti autonomi; QA sintetica separata.
- Dossier sanificato di progetto, 34 requisiti originari preservati, stato aggiornato e release associate solo agli interventi documentati come realizzati. [Roadmap](docs/project/ROADMAP.md).
