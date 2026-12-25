# Consolidamento v3.7.46 — estensioni Account/Admin, 25 dicembre 2026

**Stato corrente verificato dall'owner alle 22:04 CET:** installazione e funzionamento dell'ultima patch confermati. Baseline cumulativa source-only: 1.608 file nella repository privata, tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`, commit accettato `1378d68074535703aad2ce91b9d7c558faacf5d0`, ramo `accepted/v3.7.46-api-cache-polish-2026-12-25`. Il pin descrive il sorgente riconciliato, non attestazione indipendente del filesystem FTP completo. Versione applicativa v3.7.46 invariata. 5.4 100% (19/19); 5.5 21%, SEO strutturata 50%. 34 requisiti originari / 45 gate invariati.

## Risultati
- Web Push e preferiti account: sincronizzazione riferita Edge/Chrome, registrazioni per browser con preferenza globale separata, consegna reale con sito chiuso e destinazione Amazon confermata. Deduplicazione del campione verificata; non prova tutte le ricezioni o i client.
- Email Price Alert: template Studio responsivo con foto autorizzata/fallback, CTA e identità del prodotto specifica, opt-in email indipendente e canale verificato; ricezione reale di email di test, apertura prodotto corretta. Alcune ricevute inizialmente in spam: nessuna garanzia di consegna universale. Resta in modalità test.
- Prezzo ultimo rilevato: storico scalare separato da prezzo attuale; conservazione del valore e data per prodotti tracciati, senza uso per avvisi o claim scaduti. Sei prezzi storici verificati oltre scadenza. Rinnovo intelligente in modalità test, intervallo configurabile inizialmente 6h, batch massimo 10 per marketplace, deduplica e vincoli budget.
- Contatori: tetto aggiornamenti manuali con residui effettivi, verifica soglie su dati locali senza API Amazon, intervalli e cap configurabili; calendario tetti giornalieri interni Europe/Rome, non confuso con quote ufficiali provider.
- Admin: otto tab omogenee Panoramica, Account Center, Snapshot Portale, Search, Compare, API Amazon, Affiliazione, Inoltro estensioni. 64 controlli originali preservati, pannelli indipendenti; Google Sign-In e Client ID in una card con mascheramento/reveal; Affiliazione quattro moduli e sette mercati, inoltro distribuzione configurabile, nessuna variazione al routing. Rimosse due tab ridondanti, report autorità mantenuti accessibili. Stampa sezione / stampa schermata in PDF, senza dati editabili o riservati.
- API e cache: report indipendenti, nuova tab Manutenzione cache, Budget & Economy Mode e continuità in Budget e storico; tabelle compatte e responsive. Rifiniture finali: rimosso banner introduttivo e collegamento ridondante; aggiornamento lettura soltanto in Panoramica, date contabili in Budget e storico; azioni senza collapse, conferme e MFA immutati; Applicazioni e credenziali/Load Balancer affiancati desktop, titoli e icone Lucide come Configurazioni.
- Nessun deploy automatico, modifica indiscriminata al database o richieste provider aggiuntive per QA. Le migrazioni operative autorizzate sono già applicate; nessun file di prova remoto residuo secondo conferma dell'owner. 

## Evidenze e prossimi passi
| Verifica | Stato |
|---|---|
| 5.4 Web Push / sincronizzazione / alert | Accettata 19/19 nel perimetro documentato |
| Email, link, grafica | Ricezione e destinazione confermate, test mode |
| Persistenza storico dopo scadenza | 6 prezzi con timestamp verificati |
| Quota manuale e limiti soglie | Verifiche owner superate |
| Layout configurazioni/stampa | PHP 8.0.30 e 8.4.28; Chromium 4 layout; 3 combinazioni stampa, 64 controlli, zero errori JS; owner conferma |
| Layout API e cache | Prima revisione: confronto fixture renderer (17 tabelle, 6 form, 4 layout), stampa; rifiniture: sintassi JS, 8 casi guardie refresh, verifica statica, collaudo visivo owner 22:04. Ultima UI non riprodotta localmente. |
| Calendario italiano a mezzanotte | Configurato, attesa verifica dopo passaggio |
| Rinnovo automatico effettivo dopo 6h | Attesa verifica del nuovo dato; nessuna acquisizione nuova attestata |
| Generalizzazione email e rinnovo | Non attiva: decisione owner dopo verifiche e autorizzazioni applicabili |

5.5 resta al 21%: inventario 763 URL / 138 cluster, 38 campioni live 200, 58 JSON-LD parse; semantica SEO, redirect, coerenza diagnostica, asset, misure prestazionali e collaudo globale ancora aperti. Nessuna certificazione CWV o accessibilità complessiva.

I dettagli tecnici e gli artefatti sorgente restano in custodia privata; nessun dato personale, segreto, dump, payload commerciale o ZIP operativo inserito nel repository pubblico.
