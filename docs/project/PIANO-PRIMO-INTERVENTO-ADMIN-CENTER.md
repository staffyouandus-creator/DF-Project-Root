# Piano storico — restyling mirato Admin Center

**CONCLUSO il 24 dicembre 2026 alle 12:23 CET:** [chiusura Admin Center 08](CHIUSURA-ADMIN-CENTER-2026-12-24.md). Il piano sotto è storico; non ripetere. Riprendere 5.3.1 dal 20% (1/5).

**Decisione owner 23 dicembre 2026, 19:13 CET:** il ciclo Brand è accettato. Priorità al restyling dell'Admin Center con la stessa meticolosità, qualità, ordine, equilibrio visivo e cura UX/UI del lavoro Account Center. Non è il restyling generale del frontend, né una nuova funzionalità o un nuovo requisito/gate. 5.3.1 resta **20%** (residuo 80% · 1/5 gate) e viene ripreso dopo questa priorità; 6.2 resta **100%** (4/4). Nessuna nuova versione è associata alla proposta prima dell'implementazione.

## Approccio multidisciplinare e confini
Operare come team di Software Architect, Senior PHP e Frontend Engineer, UX/UI e Product Designer, Accessibility Specialist, Security Engineer, Database Engineer, DevOps e QA. Il lavoro grafico non giustifica cambi di autorità dati, contratti, login, sicurezza, schema, API o configurazioni; mantenere l'esperienza attuale del portale pubblico. Il risultato deve essere una console professionale, desktop e mobile, con chiarezza e densità appropriate a un amministratore, non una copia meccanica dell'Account Center.

### 1 — Audit in sola lettura (iniziare qui)
- Verificare il kit e il pin accettato, manifest e baseline installata senza probe impliciti. Rileggere AGENTS, CHANGELOG, UI-UX, ADR, registro, QA, roadmap. Individuare i reali componenti e i contratti nel sorgente privato, non ricostruire da screenshot.
- Il sorgente accettato presenta una shell PHP condivisa e Tabler locale, stile premium/compact, CSS/JS stratificati e asset specifici. Non sostituire stack a priori. Ricensire layout, shell, nav/sidebar, typography, palette/token spacing, breakpoints, card, tabelle, filtri, tooltip, modali, form, messaggi, stati vuoti/errore, microinterazioni e focus. Distinguere difetti di design da difetti funzionali.
- Superfici da verificare: Dashboard/cockpit; Newsletter; API e cache con manutenzione separata; Blog/editor, bozze e preview; Configurazioni; Promozioni e contenuti/Promotion Studio; Offerte del portale (inclusi controlli Brand); SEO; Sistema; Sicurezza e schermate login/MFA/recupero/step-up. Includere tutte le superfici realmente presenti, i ruoli e gli stati; non presumere accessibilità di aree non autorizzate.
- Matrice privata: pagina/ruolo/operazione/stato, percorso/metodo, campi, azioni, asset/dipendenze, rischio, evidenza e criteri di verifica. Audit visuale desktop/mobile, tema effettivo (light e dark solo se già supportato), duplicazioni e specificità CSS; screenshot sintetici, non dati/credenziali reali. Individuare affordance e priorità con severity/effort motivati, non percentuali inventate.

### 2 — Proposta visuale per approvazione owner
- Due mockup offline originali: Dashboard e Configurazioni come schermate campione; varianti tabella, navigazione mobile/drawer, form e dialogo sensibile; confronto prima/dopo su fixture sintetiche. Mostrare concretamente cosa cambia e quali azioni restano uguali.
- Coerenza con Account Center e linguaggio DealFinder: tipografia leggibile, gerarchia di titoli, spaziatura equilibrata, card funzionali e pulite, badge discreti; icone Lucide già autorizzate quando pertinenti, azioni differenti distinguibili, contrasto/focus adeguati. Niente copie grafiche da terzi senza provenienza autorizzata. Mantieni sidebar e navigazione, uniformità già approvata Configurazioni/Promozioni, niente «Vista comoda». Ridurre ridondanze senza eliminare capacità. Admin/Developer può e deve vedere termini diagnostici utili, distinti dal linguaggio shopper.
- Sottoporre mockup e proposta precisa all'owner; specificare desktop/mobile e cosa approvare. Non avviare applicazione prima dell'approvazione. Documentare decisione e rifiuti.

### 3 — Implementazione incrementale solo dopo approvazione
1. Fondazioni shell, token e componenti compatibili; Dashboard e Configurazioni.
2. Promozioni/Offerte, quindi Blog/Newsletter/SEO.
3. API/cache, Sistema, Sicurezza e autenticazione (confini privilegiati e modali sensibili). L'ordine può essere ottimizzato dopo audit e approvazione, non creare tranche artificiali.
Ogni gruppo: patch limitata, confronti prima/dopo, manifest, precheck, rollback, QA visivo e funzionale, istruzioni chiare, collaudo owner e registrazione. Evitare nuova spesa e proliferazione di librerie; preservare stack e componenti esistenti, riuso dove appropriato.

### 4 — Invarianti funzionali e di sicurezza
- URL, route, metodi, parametri, name/id/value/default/range dei campi, azioni, CSRF, POST/303, ruoli e permessi; la UI non è autorità. Login, sessioni, MFA, step-up, recovery e rate-limit, noindex, segreti mai resi visibili, log e audit redatti. Non esporre nuove capacità a ruoli non abilitati; niente bypass neppure per test.
- Distinguere anteprima dall'effetto reale; nessuna azione mutativa non confermata, controlli distruttivi distinti, feedback di stato veritiero. Conservare autorità PHP/MySQL e writer admission, cache/LKI, cron, quote e vincoli Brand, prezzi, redirect SEO, credenziali, preferenze Push e schema. Non cambiare configurazioni attuali, non riaprire precedenti problemi senza evidenza.
- Durata Brand e limite API locale separati e configurabili come concordato; 24h è massimo contrattuale per cache dei contenuti Amazon coperti e non mera raccomandazione. Il codice attuale permette valori di test oltre il massimo, anche nel percorso dedicato di lettura. Non usarli con dati commerciali coperti sul live; rischio e rimedio eventuale separati dall'intervento grafico. Non alterare impostazioni o backend durante il redesign.

### 5 — QA e accettazione
- Fixture deterministiche, PHP 8.0.30/8.4.28 (compatibilità pregressa; confermare runtime effettivo), browser reale offline 1440/1024/780/390/320 px, tema reale supportato, zoom/reflow, contrasto AA, focus, tastiera, semantica/ARIA, moto ridotto, menu responsive e stato attivo, tabelle con scroll controllato, feedback e validazione. Non imporre dark mode nuova.
- Confrontare contratti DOM/form/permessi prima e dopo, test positivo/negativo (401/403/503, CSRF, MFA, sessione, stati vuoti/errori, ruoli), azioni sensibili simulate; check dei componenti account/brand e altre superfici condivise. Nessuna chiamata Amazon o probe live solo per il collaudo visuale, niente schema/deploy senza esplicita autorizzazione. Budget €0.
- Registro CHANGELOG, QA, ADR/UI-UX, checkpoint e docs pertinenti; registrare esito e limiti. Draft privata, Root sanificata, QA separata e pin immutati se subset invariato. Verificare commit e CI, eseguire `python3 ci/verify-project-governance.py --write-dashboard`. Conservare 34 requisiti originari /45 gate; nessuna chiusura senza evidenze ed accettazione.
- Chiusura: mockup approvato + evidenze visive/fixture + parità funzionale e di sicurezza + precheck/rollback + conferma owner. Riaprire 5.3.1 e 5.4 residue dopo chiusura. Kit/installatore mai automatici.

**Prima consegna della nuova conversazione:** inventario e criticità prioritarie da sorgente verificato, con proposta di direzione visiva e mockup da sottoporre all'owner. Non fornire subito patch; non affermare che l'audit o il restyling siano già conclusi.
