<?php declare(strict_types=1);
namespace ExampleKit;
interface ListingSource {
    /** Demo records are plain, invented names and generic categories only. */
    public function find(string $term):array;
}
final class SampleListings implements ListingSource {
    private array $items;
    public function __construct(array $items){$this->items=$items;}
    public function find(string $term):array {
        $term=trim($term);if($term==='')return [];
        return array_values(array_filter($this->items,static fn($row)=>is_array($row)&&is_string($row['name']??null)&&is_string($row['category']??null)&&stripos($row['name'].' '.$row['category'],$term)!==false));
    }
}
