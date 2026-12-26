# Smart Search — proposta di evoluzione mirata

26/12/2026. Owner approva il principio di uno Smart Search nell'header globale, subordinandone l'attuazione alla verifica di fonti commerciali autorizzate. Nessuna modifica applicativa, patch, deploy, aggiornamento dati o avanzamento di gate. Baseline v3.7.46 invariata. Il dossier pubblico descrive esclusivamente requisiti e scelte del progetto DealFinder.

## Funzionalità

- Testo di invito rotante ogni 3 secondi, sospeso durante digitazione, focus, pagina nascosta e impostazione movimento ridotto; il valore del form resta invariato.
- Pannello di ricerca a campo vuoto, con suggerimenti cliccabili e miniature editoriali proprie per categorie e collezioni; localizzazioni nelle sette lingue e corretti marketplace.
- Lista di completamento durante digitazione, con riuso dell'attuale contratto di ricerca, annullamento richieste obsolete, gestione errori e selezione accessibile.
- Invio singolo, collegamenti a pagine esistenti, nessuna modifica al layout dell'header chiuso, ai prezzi, alle query commerciali o alle funzionalità Search/Compare.
- Dati discovery piccoli e per lingua/mercato, aggiornati tramite snapshot senza chiamate provider durante apertura o rotazione; fallback locale, nessuna attribuzione di popolarità su Amazon senza fonte verificata.
- Evitare dipendenze duplicate e nuove infrastrutture. Compatibilità PHP/MySQL e integrazione progressiva coerente con Next.js precompilato, form nativo funzionante senza JS. Usare componenti e token del progetto.
- Ricerca per intenti/semantica avanzata e cronologia opzionale sono ampliamenti indipendenti, soggetti a verifica di pertinenza, privacy, costi e autorizzazioni.

## Gate prima della patch

1. Requisiti definitivi e prototipo sul vero header, desktop/mobile, UI invariata fuori dal nuovo pannello.
2. Contratto dati, fonti consentite, fallback, no richieste provider non necessarie.
3. Controlli di accessibilità, keyboard/focus, zoom, forced colors, sette lingue, viewport 320–1440 e desktop ampio.
4. Performance e sicurezza: assenza di CLS imputabile al pannello, limiti misurati di payload e JS aggiuntivi, no duplicazione o esposizione dati riservati.
5. QA su baseline accettata (PHP 8.0.30), verifica route, asset, versioni e parità Search/Compare. Rilascio incrementale installato manualmente solo a seguito di collaudo.

Le analisi comparative, i riferimenti di mercato e la documentazione di fornitori restano nella documentazione interna riservata. La matrice dei 34 requisiti originari conserva ID e stati; l'eventuale aggiornamento del perimetro del 6.5 sarà registrato dopo la verifica delle fonti.
