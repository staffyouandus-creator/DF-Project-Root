<?php declare(strict_types=1);
// No application autoloader or installed dependency tree needed.
require __DIR__.'/src/AssetCatalog.php';
require __DIR__.'/src/Locale.php';
require __DIR__.'/src/ContentCatalog.php';
require __DIR__.'/src/ListingSource.php';
require __DIR__.'/src/DemoRenderer.php';
function exampleFixture(string $name):array {
    if(!in_array($name,['assets','release','locales','content','listings'],true))throw new InvalidArgumentException('unknown fixture');
    $raw=file_get_contents(__DIR__.'/fixtures/'.$name.'.json');if(!is_string($raw))throw new RuntimeException('fixture unavailable');
    return json_decode($raw,true,32,JSON_THROW_ON_ERROR);
}
function exampleRenderer():\ExampleKit\DemoRenderer {
    $assets=exampleFixture('assets');$content=exampleFixture('content');
    return new \ExampleKit\DemoRenderer(new \ExampleKit\AssetCatalog($assets['entries'],$assets['aliases']),new \ExampleKit\Locale(exampleFixture('locales')),new \ExampleKit\ContentCatalog($content['pages'],$content['articles']));
}
