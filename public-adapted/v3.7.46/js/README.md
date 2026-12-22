# Standalone synthetic UI examples

Open `demo.html` locally. These educational examples do not reproduce the deployed application and are not a patch. Data and shapes are fabricated; no APIs, external assets, analytics collection, tracking, customer forms, credentials, affiliate links or persistence. Consent is a local display, optional worker registration is a deliberately inert illustration. Native HTML dialog replaces a generated gallery bundle: focus return, keyboard navigation and a local caption. No historical vendor bundle or dependency code copied. The examples use vanilla JS and CSS; no external runtime dependencies.

Examples demonstrate keyboard autocomplete, gallery/lightbox, local directory filtering/local selection, carousel, product/discovery/article/result cards with local category navigation, consent/no-op analytics, local validation and an optional offline feature placeholder. The same small implementation represents historical alternative revisions without redistributing generated bundles.

Use `node test-components.cjs` for component logic, `node test-dom.cjs` for synthetic DOM behavior, and `node test-browser.cjs` when local Chromium and Playwright are already available. Browser test opens only the local file, denies external requests, and uses fabricated interactions. No installation or registration required.
