<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) { fwrite(STDERR, "Generate the local autoloader first.\n"); exit(1); }
require $autoload;
if (\Example\Offline\Message::sample() !== 'Portable autoload example') { exit(1); }
echo "PASS portable autoload example\n";
