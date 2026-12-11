<?php
declare(strict_types=1);
/**
 * Politica HTTP condivisa. [TECNICO] La cache lunga si applica esclusivamente
 * agli URL CSS/JS dei manifesti con revisione SHA-256 esatta. Dopo una modifica
 * ai manifesti rigenerare le regole con tests/http_policy.py --sync-rules.
 * Le risposte con sessione o token non possono essere memorizzate.
 * Non modificare le scadenze applicative dei dati Amazon tramite questo file.
 */
return [
    'immutable_max_age' => 31536000,
    'private_cache_control' => 'private, no-store, max-age=0',
];
