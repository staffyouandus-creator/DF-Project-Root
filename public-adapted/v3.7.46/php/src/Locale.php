<?php declare(strict_types=1);
namespace ExampleKit;
use InvalidArgumentException;
final class Locale {
    private array $labels;
    private string $fallback;
    public function __construct(array $labels,string $fallback='en') {
        if(!isset($labels[$fallback])||!is_array($labels[$fallback])||$labels[$fallback]===[])throw new InvalidArgumentException('fallback dictionary');
        $keys=array_keys($labels[$fallback]);sort($keys,SORT_STRING);
        foreach($labels as $l=>$dict){if(!is_string($l)||!preg_match('/^[a-z]{2}$/D',$l)||!is_array($dict)||array_diff_key($dict,$labels[$fallback]))throw new InvalidArgumentException('locale dictionary');foreach($dict as $v)if(!is_string($v)||trim($v)==='')throw new InvalidArgumentException('locale label');}
        $this->labels=$labels;$this->fallback=$fallback;
    }
    public function resolve(string $locale):string {$locale=strtolower(trim($locale));if(!preg_match('/^[a-z]{2}(?:[-_][a-z]{2})?$/D',$locale))return $this->fallback;$base=substr($locale,0,2);return isset($this->labels[$base])?$base:$this->fallback;}
    public function label(string $locale,string $key):string {if(!isset($this->labels[$this->fallback][$key]))throw new InvalidArgumentException('unknown label');return $this->labels[$this->resolve($locale)][$key]??$this->labels[$this->fallback][$key];}
    public function languages():array{return array_keys($this->labels);}
}
