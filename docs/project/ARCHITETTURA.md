# Architettura attuale e confini

**Checkpoint:** v3.7.46. Il modello scelto è **C — monolite modulare**. Le decisioni precedenti del POC Next.js e della fase di mirror SQL sono storiche; non corrispondono allo stato corrente.

## Panoramica logica

```mermaid
flowchart TD
  U[Utente web] --> F[Frontend: PHP e superfici React / Next.js statiche]
  F --> R[Routing e contratti applicativi]
  R --> S[Modulo ricerca e comparazione]
  R --> C[Modulo catalogo e discovery]
  R --> E[Modulo editoriale e Hub]
  R --> A[Modulo Account]
  R --> M[Modulo amministrazione separato]
  S --> D[Servizi e repository applicativi]
  C --> D
  A --> D
  M --> D
  D --> DB[(MySQL)]
  D --> T[Cache e dati temporanei autorizzati]
  W[Manutenzione autorizzata] --> D
  D --> P[Fonti esterne autorizzate]
```

Il diagramma rappresenta responsabilità e direzioni logiche, non una topologia di rete, uno schema DB o un inventario di endpoint. Non tutti i percorsi attraversano ogni componente; operazioni di lettura non implicano necessariamente accessi esterni.

| Livello | Responsabilità |
|---|---|
| Presentazione | HTML/PHP ed esportazioni statiche React/Next.js, componenti responsive, localizzazione |
| Moduli | Ricerca e Compare, discovery/catalogo, Blog e Hub, Account, Admin; gestione per responsabilità |
| Servizi applicativi | Validazione, contratti, regole funzionali e coordinamento, separati dall'interfaccia |
| Persistenza | MySQL per lo stato operativo previsto dal consolidamento, repository e cache; distinzione fra stato durevole e contenuti temporanei |
| Integrazioni | Fonti commerciali e scheduler separati dal rendering pubblico, con limiti e finalità autorizzate |
| Trasversali | Sicurezza, localizzazione, SEO, controllo ritardi e scadenze, diagnostica e test |

### Perché C

- Rispetto alla struttura legacy distribuita in cartelle di ingresso e servizi eterogenei, i moduli rendono più chiaro dove collocare logica, interfacce e test.
- Rispetto ai microservizi, un singolo runtime mantiene semplice deploy, transazioni e manutenzione sull'hosting esistente.
- Il modello ibrido preserva gli URL pubblici: una URL non obbliga a replicare una directory fisica col medesimo nome. Routing e organizzazione interna hanno responsabilità distinte.
- Le quattro tranche .24–.27 hanno permesso di isolare e verificare trasformazioni progressive. Si evita una migrazione big-bang.

Rischi: accoppiamento nascosto attraverso funzioni globali e database condiviso, sovrapposizione di responsabilità, accettazione di modifiche accidentali attraverso routing o asset. Mitigazioni: confini espliciti, inventario dipendenze, test di contratti/moduli, verifica URL e rollback per release. Una futura separazione di servizi richiederebbe una decisione architetturale motivata, non è un obiettivo attuale.

## Evoluzione della persistenza e dati commerciali

Il percorso storico distingue una fase con filesystem autorevole e MySQL mirror da una successiva promozione dopo le verifiche di cutover. Il modello corrente non autorizza doppie scritture, ripristini indiscriminati delle autorità storiche o modifiche allo schema. La fonte autorevole va rispettata per ciascun ambito effettivamente migrato.

L'identità utente, il prodotto identificabile, il mercato e la soglia richiesta non equivalgono a contenuti commerciali memorizzabili senza limiti. LKI mantiene separati intenti durevoli e informazioni di prodotto/prezzo legate alla fonte e alla loro scadenza. La gestione condivisa riduce duplicazioni e chiamate; un aggiornamento esplicito può recuperare informazioni solo quando ammissibile. Dati non attuali non diventano dati correnti per effetto del rendering. Cancellazione, aggiornamento, quote ed evidenze di manutenzione restano parte del controllo operativo.

## Interoperabilità

L'architettura ibrida non presuppone un processo Node persistente sull'hosting. Il frontend esportabile e la logica PHP comunicano mediante contratti definiti. L'API e i documenti per agenti descrivono soltanto risorse autorizzate, con accesso controllato; i dettagli di autorizzazione, configurazione e percorsi privati non sono pubblicati nel dossier. L'AI non è un'autorità per prezzo, disponibilità o identificativi.

## Confine pubblico / privato

Il repository canonico contiene documentazione, materiale pubblicabile e laboratori sintetici; il repository QA ospita collaudi gratuiti isolati. Sorgenti completi, configurazioni, dati effettivi e prove operative rimangono privati. Il [registro decisioni](DECISIONI.md) spiega il perché di questi confini.
