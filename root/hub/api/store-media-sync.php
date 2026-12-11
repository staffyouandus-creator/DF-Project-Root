<?php
/** Production safety gate: the write-capable media sync is available only to administrators through app/tools/hub-media-sync.php via PHP CLI. */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
http_response_code(403);
echo json_encode(['ok'=>false,'error'=>'Administrative sync only']);
