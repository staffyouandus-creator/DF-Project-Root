# DealFinder — convenzione release Frontend / Backend

Da questo checkpoint, ogni aggiornamento, report QA, changelog, manifest e pacchetto deve mostrare **sempre due release distinte**, senza confondere la numerazione interna R17 con le versioni applicative.

## Formato obbligatorio nei report

1. **Release FRONTEND**
   - versione interna della release R17;
   - bundle/componenti effettivamente inclusi;
   - hash/SRI dei bundle distribuiti;
   - indicazione esplicita se Next.js è solo in laboratorio oppure è effettivamente pubblicato.
2. **Release BACKEND**
   - versione interna R17;
   - versione Portale;
   - versione Search/Compare;
   - versione Hub;
   - indicare le applicazioni che ereditano la versione Portale e quelle che hanno versione autonoma.
3. **Stato di installazione**
   - installata su AlterVista;
   - candidata di sviluppo;
   - CI superata ma non installabile;
   - patch ROOT pronta, in attesa di installazione.
   Non usare mai "rilasciata" come sinonimo di "CI superata".

## Baseline di produzione verificata il 10 dicembre 2026

L'archivio privato completo `backup-sito-20261210.zip` è stato ispezionato localmente. Contiene 7.005 file, CRC valido, nessuna entry duplicata e compressione DEFLATE. Il suo SHA-256 è `711cb051cc08c4bfae4ed380d76efe403ccb656447f090ab61942524463194b6`. L'archivio contiene anche configurazioni locali potenzialmente sensibili: non caricarlo nel repository, non pubblicarlo e non includere segreti nei pacchetti.

### FRONTEND
- Bundle React ProductCard presente: `assets/js/portal-product-react-r17.js`.
- SHA-256: `98258b59858ffc7fa11c8b1514745e1cb487661f4dca37cb6fa0cdaa02c07f56`.
- SRI verificato contro l'integrità dichiarata in `app/templates/portal-home.php`.
- Il bundle è integrato progressivamente nel renderer PHP esistente.
- Non è presente una build Next.js pubblicata nella ROOT: Next.js resta nel laboratorio CI. Non dichiarare Next.js come frontend live.

### BACKEND
- Portale: `3.7.10.6`.
- Search: `4.3.16`.
- Compare: `4.3.16` (versione condivisa con Search).
- Hub: `9.4.0`.
- Blog, Amazon Forward e Administration Center ereditano la versione Portale `3.7.10.6`.

### CSS e font
- `search/assets/css/site.css` SHA-256 effettivo: `eff03c19eadfacfb0965f7c027eff9118bb903c6b6ab62089a2ae633931cffd1`, coerente con il manifest `css-assets.php`.
- Il CSS contiene `@font-face` Lane e l'archivio include EOT, SVG, TTF e WOFF. La presenza e l'integrità dei file non sostituiscono il controllo visivo/computed-style nei browser.
- Conservare i font originali; nessuna sostituzione arbitraria.

## Candidata cumulativa R17 R11 — non installata

- **FRONTEND R17 R11:** bundle React Blog article-navigation progressivo, generato dal toolchain Next.js; 193.933 byte; SHA-256 `618b671602f4b6340bfad8fbbba801bc9e854c44a713efd92e20af02ce86a4b3`; SRI `sha256-YYtnFgL0tjQL+tj7u6gBvJ6FTESnE+/ZLiCvAs6GpLM=`. Il renderer PHP e la navigazione server-side restano fallback. La route Blog completa non è ancora Next.js.
- **BACKEND R17 R11:** repository SQL Blog R10 e Hero Campaign SQL R11, entrambi con CI MySQL disposable superata. Nessun cutover live incluso.
- **CI:** run `48529738548` — SUCCESS.
- **Stato:** candidata su copia ROOT; PATCH ROOT e ROLLBACK ROOT non ancora consegnate; non installare.

## Numerazione interna R17 e stato

- Ultima release interna confermata installata dall'utente: **R17 R08**.
- R17 R09 non risulta installata nella cronologia del progetto.
- R17 R10 è una candidata di sviluppo con CI superata, ma non è una patch ROOT installabile e non è stata installata.
- La ROOT di produzione mostra le versioni applicative sopra elencate; non contiene un campo autonomo che dichiari la subrelease interna R17 R08/R09. La subrelease installata è quindi tracciata dalla cronologia di installazione, non inferita dal nome del bundle.

## Regola permanente

In ogni risposta sullo stato DealFinder mostrare un'intestazione sintetica:

- **FRONTEND:** release interna + bundle/build effettivamente distribuito + stato Next.js.
- **BACKEND:** release interna + versioni Portale/Search/Compare/Hub.
- **STATO:** installato / in sviluppo / CI / pronto all'installazione.

Quando una versione non è indipendente o non è disponibile, scrivere "eredita la versione ..." o "non dichiarata" invece di inventarla.
