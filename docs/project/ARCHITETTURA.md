# Architettura attuale e confini

**Checkpoint architetturale storico:** v3.7.46; baseline di sviluppo corrente v3.7.47.6. Il modello scelto è **C — monolite modulare**. Le decisioni precedenti del POC Next.js e della fase di mirror SQL sono storiche; non corrispondono allo stato corrente.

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

## Confini di responsabilità da preservare

| Ambito logico | Responsabilità | Regola di dipendenza |
|---|---|---|
| Creators / integrazione commerciale | Fonti autorizzate, normalizzazione, quote e scadenze | Presentazione e Account non accedono direttamente al provider; lettura non equivale a nuova acquisizione |
| Catalogo / ricerca / comparazione | Osservazioni ammesse e discovery per mercato | Condizioni di aggiornamento, fallback e autorità esplicite; non rendere una cache fonte permanente |
| Account | Identità, preferenze, intenti durevoli e soglie | Distingue intenti e osservazioni; aggiornamento informativo separato e delimitato |
| Alert | Valutazione delle soglie, stato e notifiche | Solo osservazioni attuali pertinenti; nessun polling commerciale continuo implicito |
| Editoriale / Hub / Newsletter | Contenuti propri o autorizzati, navigazione e consenso | Non dipende da payload commerciali scaduti; preserva diritti, consensi e localizzazione |
| Admin / manutenzione | Controlli operativi separati, gestione e diagnosi | Nessuna esposizione a pubblico; niente doppie scritture o bypass per collaudo |
| Presentazione PHP/Next | View e contratti pubblici, metadata e fallback | Non modifica direttamente dati o quote; artefatti frontend non sono autorità |
| Runtime | Cache tecnica, scadenze, coordinamento, diagnostica | Distinto da stato utente durevole, log minimizzati, no architettura distribuita implicita |

Sono confini architetturali e invarianti, non prova che ogni dipendenza del codice sia già verificata. L'inventario dettagliato di lettori/scrittori, tabelle, endpoint e configurazioni resta privato; verificare contratti e architettura durante modifiche mirate.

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

## Aggiornamento 24 dicembre — repliche commerciali su richiesta

Con il ciclo di snellimento v3.7.46 accettato, MySQL rimane la fonte autorevole delle categorie commerciali migrate; le copie locali equivalenti sono state ritirate mediante preflight e conferma esplicita, senza cambio di autorità. Ricostruzione verificata delle repliche prima di tornare al filesystem o eseguire un rollback sorgente; le protezioni di concorrenza rimangono in vigore. Nessun ampliamento di architettura, quota o requisito. Dettagli operativi e prove riservati in Private.

## 24 dicembre 2026 — residui dati accettati, consolidamento architetturale candidato

L’owner ha confermato alle 19:23 CET l’operatività dopo il ritiro controllato di 64 residui dati (cache legacy non validabili e stati/registry non autorevoli), 530.862 byte, nessun residuo del lotto. Inventario successivo: cache, stati e registry legacy a zero; 1.957 file per 243 byte, coordinamento protetto e quattro altri file conservati. MySQL resta autorevole; nessuna modifica alle tabelle business, token, quote o cron. Baseline privata v3.7.46, 1.619 file (pin `30dbd33e12aa295453e3ac96c0da362a167136a3`, tree `273c319978664cac526effd666848ce926223ea5`). La prova live è fornita dall’owner, non accesso diretto o attestazione indipendente dei writer esterni. QA isolata precedente: 64 residui sintetici, 1.031 identità protette, ripristino registry corrente e 647 PHP testati su 8.0.30/8.4.28. Rimossi dalla sola Panoramica di API & Cache i tre riquadri non statistici; funzioni e navigazione conservate.

**Candidata non ancora accettata live:** riduzione di 24 facciate interne, 33 sorgenti PHP aggiornati con riferimenti canonici e CSS Admin; 1.595 sorgenti, nessun nuovo file, asset pubblici, contratti, regole Apache e controlli di integrità invariati. Disposizione affiancata responsive delle card stato barriera e ripristino operatività, form e condizioni di rilascio invariati. QA: 623 PHP parse su 8.0.30/8.4.28; dieci prove grafo dipendenze; nove entrypoint confrontati in ambiente isolato (non prova completa di render MySQL); 20 fixture renderer e 15 viewport/stati senza overflow o errori JS; precheck e rollback verificati. Prima installazione sostituzioni, poi collaudo, solo successivamente ritiro dei ponti. Non promuovere la candidata prima dell’accettazione. Pin e artefatti riservati in Private.

**Prossimi passi:** owner richiede inventario MySQL di sola lettura, metadati dimensioni/indici/dipendenze/retention; nessuna cancellazione, nuova tabella, DDL, DML o compressione autorizzata. Valutare i risultati prima di proporre eventuali interventi reversibili, poi riprendere 5.3.1 gate 2–5 e 5.4. 34 requisiti originari / 45 gate invariati, 5.3.1 20%, nessun costo o deploy automatico.

## 24 dicembre 2026 — audit e compattazione fisica MySQL (accettata)

Inventario di sola lettura fornito dal proprietario: 71 tabelle, tre dominanti per occupazione/spazio interno. Verificata la politica di durata snapshot (la scadenza memorizzata non coincide necessariamente con quella effettiva di lettura, specialmente Brand), perciò non si cancellano indiscriminatamente cache o stati autorevoli. Il responsabile ha eseguito separatamente la compattazione fisica delle tre tabelle InnoDB interessate, previa procedura di backup e sospensione writer; esito positivo per tutte, tre checksum estesi invariati prima/dopo. Nessuna cancellazione di righe, tabelle o indici, cambio logico schema, quote, TTL o cron. Confronto aggregato delle statistiche allocazione dati+indici+spazio libero interno osservate prima e dopo: 55,77→18,75 MiB, circa −37 MiB (−66,4%). Stime osservate, non attestazione del recupero quota hosting o risparmio API; possibile evoluzione naturale tra inventario e pausa. Owner ha riferito completata la ripresa alle 20:05 CET; nessuna attestazione indipendente del riavvio writer esterni. Evidenze e nomi tecnici riservati in Private, nessun DB/payload pubblicato. La candidata architettura resta separata in attesa di conferma. 5.3.1 resta 20% (1/5), 34 requisiti originari / 45 gate invariati.

## 24 dicembre 2026 — consolidamento architetturale e chiusura ciclo snellimento (accettati)

Alle 20:06 CET il proprietario conferma installazione della patch e rimozione dei 24 ponti interni, dopo la ripresa operativa e il test riferiti alle 20:05. Nuova baseline privata v3.7.46: 1.595 file source-only (pin `8a73c6142f246696f54a815468e77896eeced0c6`, tree `d4cf9c207f134063ce3312d8c370b5a2d4bbabc4`), rispetto ai 1.673 iniziali riduzione netta di 78 file. 34 sostituzioni, 24 ponti ritirati, nessun nuovo sorgente nella candidata finale. Riferimenti canonici, 11 ponti sensibili e 19 impronte di sicurezza conservati; URL, frontend pubblico e regole Apache preservati. Le card stato barriera writer e ripristino operatività sono affiancate dove c'è spazio e impilate su mobile, senza mutare condizioni o POST. QA sintetica PHP 8.0.30/8.4.28: 623 sorgenti parse, 10 prove grafo, 9 entrypoint confrontati con limite DB, 20 fixture renderer, 15 viewport/stati, rollback byte-esatto. Non attribuire all'assistente un deploy o verifica indipendente filesystem, produzione, DB o job esterni; esito dell’owner è evidenza di accettazione. Compattazione MySQL fisica già accettata (tre checksum invariati), non ripeterla; non rimuovere lock protetti o righe/tabelle/indici senza nuova decisione motivata. Il kit source-only è non installabile e sostituisce le baseline documentali precedenti. Riprendere la roadmap da 5.3.1 gate 2–5, 20% (1/5), poi 5.4; 34 requisiti originari e 45 gate immutati. Nessun nuovo gate/costo/deploy.
