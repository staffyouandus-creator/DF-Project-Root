<?php declare(strict_types=1);
require __DIR__.'/bootstrap.php';
// Optional CLI arguments: locale, view and a sample search word. No HTTP actions.
$locale=$argv[1]??'en';$view=$argv[2]??'home';$term=$argv[3]??'sample';
$listings=(new \ExampleKit\SampleListings(exampleFixture('listings')))->find($term);
echo exampleRenderer()->document($locale,$view,$listings),PHP_EOL;
