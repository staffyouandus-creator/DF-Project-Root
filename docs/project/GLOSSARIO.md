# Glossario

| Termine | Definizione nel progetto |
|---|---|
| Baseline | Ultimo stato accettato da usare come punto di partenza; non una promessa di assenza assoluta di difetti |
| C / monolite modulare | Unità di deploy unica con responsabilità applicative separate per moduli |
| Static export | Produzione di superfici frontend statiche, senza richiedere un runtime Node persistente sull'hosting |
| Bridge | Integrazione tra le superfici frontend esportate e le responsabilità backend/routing |
| ASIN | Identificatore di prodotto di Amazon; non è il prezzo, la disponibilità o l'autorizzazione all'uso dei dati |
| Marketplace | Mercato/contesto commerciale, con lingua e valuta pertinenti |
| LKI | Last Known Information: informazioni rilevate in precedenza, con attualità e scadenza distinte dagli intenti dell'utente |
| Preferito | Intenzione persistente di ritrovare un prodotto, indipendente da prezzo o snapshot |
| Alert | Regola o soglia scelta dall'utente, distinta dall'osservazione verificata di un prezzo |
| TTL / retention | Durata di utilizzabilità e conservazione dei dati secondo la politica applicabile |
| Writer | Componente autorizzato a modificare uno stato; l'inventario serve a evitare scritture concorrenti non coordinate |
| Autorità dati | Fonte cui il runtime attribuisce la verità per un ambito, distinta da un mirror |
| Cutover | Transizione controllata della fonte autorevole dopo gate e rollback |
| PWA | Esperienza web con funzionalità installabili/offline, limitate alle risorse ammesse |
| Web Push | Notifiche web con consenso e abbonamento revocabile |
| Fixture | Dato sintetico controllato per collaudo ripetibile, non dato commerciale reale |
| Manifest / SHA-256 | Inventario versionato e impronte per verificare l'integrità dei file |
| Checkpoint / rollback | Stato di riferimento documentato / modalità verificata di ritorno alla baseline |
| CI | Verifica automatizzata su modifica; non equivale a deploy né prova tutte le funzioni live |
| ADR | Decisione architetturale registrata con motivazione e conseguenze |
| Gate | Condizione di prova o accettazione necessaria per dichiarare conclusa una fase |
| SoT / repository canonica | Riferimento corrente per documentazione e storia; non necessariamente checkout operativo completo |
