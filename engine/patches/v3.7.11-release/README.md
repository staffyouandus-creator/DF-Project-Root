# DealFinder v3.7.11 — overlay di versione unica

Overlay applicato alla ROOT completa nella pipeline isolata. Non esegue DDL, scritture MySQL, importazioni, cambi di autorità, chiamate di rete o deploy.
- La fonte di verità è engine/release/manifest.json: versione 3.7.11, canale RC, contatore globale 11. Il ROOT manifest PHP viene generato da questo file.
- Etichetta mostrata: v3.7.11 (RC11). Le RC successive incrementano soltanto il contatore.
- Il contatore globale non si azzera quando cambia la versione stabile.
- Admin mostra una sola riga DealFinder e una sola versione; nessuna colonna, campo o schermata aggiuntiva.
- Le versioni tecniche dei componenti restano interne e non vengono presentate come versioni autonome.
- La produzione resta v3.7.10.6 fino alla promozione e installazione manuale della v3.7.11.
- Mantiene i controlli fail-closed e gli aggiornamenti di compatibilità già presenti nell'overlay precedente.

L'overlay fallisce se la ROOT non corrisponde agli anchor attesi. La fixture CI è ridotta e non sostituisce la QA della ROOT completa prima del packaging.
