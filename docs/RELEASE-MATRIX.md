# DealFinder — quadro unico della versione

**Produzione installata:** v3.7.10.6.  
**Candidata in laboratorio:** v3.7.11 (RC11).  
**Prossimo stabile previsto:** v3.7.11.

## Un solo prodotto, una sola versione
Portale, Search, Compare, Hub, Blog, Administration Center, Amazon Forward, CMS, API/Cache, Newsletter, Creators, Promotion Studio, Offerte, Categorie/Collezioni e componenti React fanno parte di DealFinder e seguono la stessa release del prodotto.
La schermata Admin non deve più elencare versioni separate di piattaforma, frontend, backend o applicazioni. Mostra una sola riga:

| Prodotto | Versione |
|---|---|
| DealFinder | v3.7.11 (RC11) |

Le versioni tecniche di librerie, schemi dati, estensioni browser e servizi esterni restano nei rispettivi manifest tecnici soltanto se necessarie alla compatibilità. Non sono versioni autonome di DealFinder e non compaiono nella schermata ordinaria.

## Impostazioni operative in consolidamento
Il perimetro tipizzato del primo blocco comprende 34 valori: 8 offers, 19 provider e 7 forward. La policy Load Balancer è codificata separatamente in righe `lb.*` nella stessa revisione provider, con codec chiuso e limiti espliciti. L'importazione è gestita dal coordinatore Admin esistente, un dominio per volta, con preflight, token legato alla revisione, lock advisory e verifica readback. Il ledger schema v2 mantiene ancora l'autorità sui file; la copia SQL è soltanto shadow e non attiva alcun cutover.

## Confini già migrati da preservare
- Configurazioni tecniche e preferenze già migrate a MySQL.
- Partner Tag e Personalizzazione.
- SEO.
- Blog e relative pubblicazioni.
- Catalogo campagne HERO; file media binari conservati sul filesystem.
- Dati commerciali e snapshot coperti dal passaggio SQL già verificato.
Non ripetere migrazioni, DDL o cutover già completati. La matrice dei dettagli tecnici e dei test resta nel repository per gli sviluppatori, non nell'interfaccia utente.

## Lavori ancora aperti
1. Persistenza MySQL delle configurazioni e stati operativi residui, contatori, snapshot non coperti, metadati di lock, recovery e audit.
2. CMS/Newsletter: completare i domini non ancora SQL-authoritative e i processi programmati.
3. Creators: migrazione live protetta al vault cifrato, dopo backup, preflight e approvazione esplicita.
4. Next.js: completare la replatform statica con API PHP same-origin e fallback, mantenendo tutte le pagine pubbliche e la SEO.
5. QA completa e pacchetto cumulativo stabile v3.7.11 con rollback e checksum.
