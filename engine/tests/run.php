<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database/SchemaMetadataReader.php';
require_once __DIR__ . '/../src/Database/PdoSchemaMetadataReader.php';
require_once __DIR__ . '/../src/Database/SchemaInspector.php';
require_once __DIR__ . '/SchemaInspectorTest.php';
require_once __DIR__ . '/../patches/r15-home-offers-api/app/services/PortalHomeOffersReadModel.php';
require_once __DIR__ . '/PortalHomeOffersReadModelTest.php';

$schemaTests = \DealFinder\Engine\Tests\SchemaInspectorTest::run();
$offersTests = PortalHomeOffersReadModelTest::run();
$total = $schemaTests + $offersTests;
echo 'SchemaInspector tests passed: ' . $schemaTests . PHP_EOL;
echo 'Homepage offers read-model tests passed: ' . $offersTests . PHP_EOL;
echo 'Total R15 PHP tests passed: ' . $total . PHP_EOL;
