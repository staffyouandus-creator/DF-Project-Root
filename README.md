# DealFinder Next — Tesi di Laurea DF

**Baseline di produzione accettata: v3.7.44.2 + hotfix routing/footer e bootstrap commerciale**, collaudo owner 9/9. **Candidata privata FTP: v3.7.44.3, non deployata né accettata** (18 dicembre 2026).

Repository pubblico di sviluppo e checkpoint documentali; non è una ROOT installabile e non contiene tutti i sorgenti operativi. AlterVista gratuito ospita PHP/MySQL e asset statici; Next.js/React/TypeScript compilati offline. MySQL resta autorevole. Nessun deploy automatico.

## Stato corrente
- Macrofasi 1–4, 5.1 e 5.2 concluse nel perimetro approvato. Famiglia v3.7.43 e manutenzione straordinaria chiuse; Smart Product Titles Advanced accettato.
- 632 modelli Next.js (170 superfici pubbliche + 462 catalogo).
- [Checkpoint e QA v3.7.44.3](checkpoints/v3.7.44.3/README.md): risultati effettivi, limiti, checksum e rollback; la produzione non è ancora aggiornata.
- [Repository QA](https://github.com/staffyouandus-creator/dealfinder-qa): collaudi e toolchain offline.
- Sorgenti operativi, modelli reali e patch integrali conservati negli archivi privati dell'owner, non pubblicati qui.

## Organizzazione
- `app/replatform/`: renderer generico.
- `checkpoints/`: cronologia delle release e integrità.
- `replatform/`: implementazioni storiche, strumenti e prove.
- `source/`, `ci/`, `docs/`: laboratorio storico R12–R14; non rappresentano la produzione attuale.

## Invarianti
Preservare URL, SEO, API, MySQL, Admin/MFA/CSRF, quote e rollback. Nessuna ROOT privata, credenziale o dato reale nel repository pubblico. Nessuna modifica alla produzione da CI. Natale è una collezione in In evidenza, non una macroarea autonoma. Gift Finder rimosso; niente riapertura di manutenzione.

## Roadmap consolidata
| Fase | Stato |
|---|---:|
| 1–4 Infrastruttura e consolidamento | 100% |
| 5.1 Interoperabilità | 100% |
| 5.2 AI-Native, perimetro ridotto | 100% |
| 5.3 Evoluzione commerciale (v3.7.44.3) | 97% |
| 5.4 PWA/fidelizzazione (v3.7.45) | 40% |
| 5.5 Performance/qualità (v3.7.46) | 35% |
| 6 Frontend definitivo (v3.7.47) | 5% |
| 7 Collaudo/conclusione (v3.7.48) | 0% |

Le percentuali sono stime tecniche, non accettazione. Gate 5.3: installazione e accettazione della candidata, fonte coupon reale autorizzata, configurazione e verifica retention/segnalazioni su AlterVista. Budget €0.
[Roadmap storica approvata](docs/ROADMAP-APPROVATA-2026-12-16.md). La storia Git conserva i README precedenti; non usare il laboratorio R14 come release corrente.
