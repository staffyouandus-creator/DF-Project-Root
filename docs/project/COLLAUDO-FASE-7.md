# Fase 7 — collaudo conclusivo

Avvio 28/12/2026, 11:47 CET, dopo accettazione owner del 6-bis su v3.7.47.27. Checklist operativa separata, non modifica i 34 requisiti originari né i 64 gate, né presume una nuova release. L'esito globale richiede evidenze e accettazione esplicita, senza ripetere interventi già accettati.

| Area | Verifica | Stato iniziale / limite |
|---|---|---|
| A — Riproducibilità | Source-only, checksum, pin, patch incrementali e rollback, PHP 8.0.30; controllare differenze di rollback intenzionali | Pin accettato verificato: 1.752 file, 71.596.987 byte; ricostruzione e rollback in corso |
| B — Superfici e localizzazione | Percorsi pubblici e legacy, sette lingue, navigazione e contenuti, asset/SRI e regressione Next/PHP | Regressioni recenti acquisite nella QA .27, verifica globale in corso |
| C — SEO | Canonical e hreflang reciproci, sitemap, JSON-LD, robots, errori e archivi realmente tradotti | Verifica passiva pubblica in corso |
| D — Accessibilità e UX | Desktop/tablet/mobile, tastiera, focus, menu, contrasto, fallback, UI senza nuove variazioni estetiche | Evidenze comparative .25–.27 acquisite; verifiche globali e prove owner residue |
| E — Dati e servizi | Trends: pubblicazione e copertura effettiva, distinguere snapshot da editoriale; Smart Search: ricevuta e risultato del giro naturale | Aperto, nessuna chiamata pubblicitaria o provider aggiuntiva; controllo naturale 12:05 CET |
| F — Sicurezza e operatività | Superfici protette senza tentativi di autenticazione, sessione/2FA, permessi, funzionalità account/admin e flussi scrittura solo in fixture o normale uso owner; policy e rollback | Evidenze precedenti e nuove verifiche passive; l'owner ha l'accesso reale |
| G — Dossier e decisione | Risultati, difetti motivati, limiti, eventuale patch mirata con rollback; aggiornamento documenti, accettazione owner finale | Aperto, non pubblicare dati commerciali, segreti o report grezzi |

Ordine operativo: A–C subito; D/F in fixture e verifiche passive; E dipende dal normale ciclo e dalle evidenze aggregate dell'owner. Nessuna forzatura job, reset, modifica a DB/cache/configurazione/quote o deploy automatico. Se un difetto richiede codice, usare la baseline privata verificata, riprodurre, correggere e collaudare la patch, senza ampliare il perimetro. Il monitoraggio CrUX del 28/01/2027 resta separato. Le misure di fixture non costituiscono prova di produzione o del provider.
