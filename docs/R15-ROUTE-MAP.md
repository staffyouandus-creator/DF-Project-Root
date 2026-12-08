# DealFinder R15 — mappa route e sorgenti visuali originali

Mappa ricavata dalla ROOT v3.7.10.6 RC verificata e confrontata con la baseline v3.7.10.5. Serve a migrare una route alla volta mantenendo il frontend esistente.

## Portale principale — router ROOT

Il front controller ROOT è index.php; le pagine del portale condividono template, chrome, catalogo, card, footer e renderer.

| Route | Rendering originale | Note di preservazione |
|---|---|---|
| / | index.php → app/content/portal/it.php → app/templates/portal-home.php | Homepage: header, hero grid, offerte, scelte rapide, categorie, guide, contatti e footer |
| /natale/ | index.php → portal-home.php | Variante della homepage con metadata/canonical specifici |
| /offerte/ | index.php → portal-home.php con view offerte | Catalogo offerte; stessa struttura condivisa |
| /collezioni/ e /collezioni/{slug}/ | index.php → portal-home.php | Lista e dettaglio collezioni |
| /categorie/ e /categorie/{slug}/ | index.php → portal-home.php | Lista e dettaglio categorie |
| /collezioni/natale/ | redirect 301 verso /natale/ | Redirect da preservare |
| /hub/ e /lang/* | app/modules/hub/Router.php e router Hub | Applicazione separata; preservare locale e URL |
| altre route ROOT | 404.php | 404 globale e header/footer da preservare |

## Template e componenti PHP condivisi

- app/templates/portal-home.php — composizione delle sezioni e delle pagine portale.
- app/templates/portal-chrome.php — header, navigazione e footer condivisi.
- app/templates/portal-catalog.php — dati e rendering catalogo.
- app/templates/portal-components.php — componenti presentazionali e markup comune.
- app/templates/portal-product-card.php — schede prodotto e relative CTA.
- app/templates/portal-mega.php — mega-menu.
- app/templates/renderer.php — head, metadata e renderer generale.
- app/templates/contact.php — sezione contatti.
- app/templates/hero-visuals.php — dati/visual degli hero.
- app/templates/stylesheet-assets.php e script-assets.php — manifest e ordine degli asset.
- app/content/portal/it.php — contenuti editoriali e dati di pagina italiani.

## Ordine delle sezioni homepage rilevato nel template

1. HERO grid e campagne.
2. Le migliori offerte di oggi.
3. Scelte rapide.
4. Categorie popolari.
5. Guide e approfondimenti.
6. Contatti.
7. Footer condiviso.

L'ordine è vincolante: non spostare o accorpare sezioni per adattarle a un nuovo componente.

## CSS e JavaScript condivisi

Il manifest app/config/css-assets.php definisce URL, revisioni e gruppi. L'ordine della cascata CSS è parte del contratto visuale e non va riordinato.

### CSS portale
- /assets/css/portal-home-v2.css
- /assets/css/portal-mega-v1.css
- /assets/css/portal-chrome-parity-v1.css
- /assets/css/portal-hero-compact.css
- Il CSS HERO specifico è inoltre presente in /assets/css/portal-hero-v323.css.

### JavaScript portale
- /assets/js/portal-home-v2.js
- /assets/js/portal-mega-v1.js
- /assets/js/portal-quick-v1.js
- /assets/js/portal-search-mega-v1.js

Non sostituire i carousel, i controlli, il menu o i comportamenti responsive con implementazioni nuove se è possibile riutilizzare gli script esistenti.

## Applicazioni e pagine indipendenti

| Area | Entry point | Dipendenze visuali da preservare |
|---|---|---|
| Search | search/index.php | CSS e JS Search, font, bridge col portale, lingua/marketplace e controlli ricerca |
| Compare | compare/index.php | CSS Compare, bridge condiviso, confronto prezzi, responsive e CTA |
| Blog | blog/index.php | CSS Blog, card, filtri, paginazione, immagini, metadata e footer condiviso |
| Hub | hub/index.php | UI Hub, asset, estensioni, localizzazione e route legacy |
| Admin | admin/index.php | AdminController/AdminScreen e CSS/JS admin; mantenere i flussi e la gerarchia esistenti |

## Sequenza R15

1. Homepage e chrome condiviso: è la prima vertical slice, perché determina header/footer e la maggior parte delle classi globali.
2. Offerte, categorie e collezioni: riusano il renderer portale e devono condividere esattamente il chrome.
3. Search e Compare: verificare i CSS bridge e le route indipendenti.
4. Blog e Hub.
5. Admin, con gate separati di autenticazione, MFA, CSRF e permessi.

Per ogni route: usare la sorgente originale come golden master, mantenere la route PHP attiva finché la Next.js non supera il confronto DOM/screenshot/interazioni/SEO e non modificare l'URL pubblico.
