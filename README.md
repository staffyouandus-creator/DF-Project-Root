# DealFinder — archivio privato ROOT di produzione

Questo repository è **PRIVATE**. Non modificarne la visibilità.

## Baseline ricevuta

- Versione: DealFinder v3.7.35
- File ricevuto: \`v3.7.35.zip\`
- SHA-256 originale: \`b54a314ab1f285e7976a69aee7f4b1232d6797743e1db4362531ae9b2ce5b329\`
- Dimensione originale: 51,474,981 byte
- Inventario: 8.412 file (8.572 elementi ZIP inclusi directory)

## Snapshot sorgenti sanificato

L'archivio originale contiene configurazioni operative locali e materiale riservato. Per evitare di mettere credenziali e chiavi in Git, è stato creato uno snapshot sorgenti sanificato:

- Nome: \`DealFinder-v3.7.35-SOURCE-SNAPSHOT-SANITIZED.zip\`
- SHA-256: \`e250fd549edbbecbc2ceeb4dc51d9a1e770c462c443b1700f88e1a0cd4fded61\`
- Dimensione: 48,608,186 byte
- File inclusi: 1.530
- Elementi esclusi: 6.882 (principalmente cache, lock, runtime, sessioni e configurazioni locali)

Esclusi esplicitamente: credenziali Admin/DB, file affiliate/provider locali, chiave locale del Creators Vault, account service Google Analytics con chiave privata, .htpasswd, sessioni, cache, diagnostica e stato runtime/authority. I file originali sul server e l'archivio originale caricato dall'utente non sono stati modificati.

**Lo snapshot sanificato è un riferimento per lo sviluppo, non un ROOT installabile e non un backup ripristinabile.** Le configurazioni operative vanno mantenute separatamente e non vanno mai committate.

## Upload asset

Caricare come asset della release privata \`root-v3.7.35-sanitized\` il file ZIP sanificato usando il link di download fornito nella conversazione. Dopo il caricamento, verificare nome, dimensione e SHA-256.

## Regola di continuità

Per le prossime chat DealFinder usare questo repository privato come indice permanente della baseline v3.7.35. Non chiedere nuovamente all'utente il ROOT se la release asset è presente. Se serve un nuovo snapshot, aggiornare la release mantenendo la versione precedente e i checksum.
