<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database/SchemaMetadataReader.php';
require_once __DIR__ . '/../src/Database/PdoSchemaMetadataReader.php';
require_once __DIR__ . '/../src/Database/SchemaInspector.php';
require_once __DIR__ . '/SchemaInspectorTest.php';

$tests = \DealFinder\Engine\Tests\SchemaInspectorTest::run();
echo 'SchemaInspector tests passed: ' . $tests . PHP_EOL;
