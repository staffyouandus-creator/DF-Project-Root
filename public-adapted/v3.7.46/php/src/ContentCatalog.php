<?php declare(strict_types=1);
namespace ExampleKit;
use InvalidArgumentException;
final class ContentCatalog {
    private array $pages;
    private array $articles;
    public function __construct(array $pages,array $articles) {
        $this->pages=[];$this->articles=[];
        foreach($pages as $id=>$locales){self::id($id);$this->pages[$id]=self::translations($locales);}
        foreach($articles as $id=>$article){self::id($id);if(!is_array($article)||!is_string($article['date']??null)||!self::date($article['date'])||!is_array($article['related']??null))throw new InvalidArgumentException('article metadata');
            $related=[];foreach($article['related'] as $value){self::id($value);if($value===$id||in_array($value,$related,true))throw new InvalidArgumentException('related id');$related[]=$value;}
            $this->articles[$id]=['date'=>$article['date'],'translations'=>self::translations($article['translations']??null),'related'=>$related];
        }
        foreach($this->articles as $row)foreach($row['related'] as $id)if(!isset($this->articles[$id]))throw new InvalidArgumentException('missing related item');
    }
    private static function id(mixed $v):void{if(!is_string($v)||!preg_match('/^[a-z][a-z0-9-]{0,40}$/D',$v))throw new InvalidArgumentException('content id');}
    private static function date(string $value):bool {if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))return false;[$y,$m,$d]=array_map('intval',explode('-',$value));return checkdate($m,$d,$y);}
    private static function translations(mixed $dict):array {
        if(!is_array($dict)||!isset($dict['en']))throw new InvalidArgumentException('base content');
        foreach($dict as $l=>$row){if(!is_string($l)||!preg_match('/^[a-z]{2}$/D',$l)||!is_array($row)||array_keys($row)!==['title','summary','sections']||!is_array($row['sections'])||$row['sections']===[])throw new InvalidArgumentException('content record');foreach(array_merge([$row['title'],$row['summary']],$row['sections']) as $text)if(!is_string($text)||trim($text)===''||strlen($text)>1000||preg_match('~<|https?://~i',$text))throw new InvalidArgumentException('plain text only');}
        return $dict;
    }
    public function page(string $id,string $locale):array {if(!isset($this->pages[$id]))throw new InvalidArgumentException('unknown page');return $this->pages[$id][$locale]??$this->pages[$id]['en'];}
    public function article(string $id,string $locale):array {if(!isset($this->articles[$id]))throw new InvalidArgumentException('unknown article');$r=$this->articles[$id];return ['id'=>$id,'date'=>$r['date']]+($r['translations'][$locale]??$r['translations']['en']);}
    public function published(string $date,string $locale):array {if(!self::date($date))throw new InvalidArgumentException('invalid date');$result=[];foreach($this->articles as $id=>$r)if($r['date']<=$date)$result[]=$this->article($id,$locale);usort($result,static fn($a,$b)=>strcmp($b['date'],$a['date'])?:strcmp($a['id'],$b['id']));return $result;}
    public function related(string $id,string $date,string $locale):array {if(!self::date($date)||!isset($this->articles[$id]))throw new InvalidArgumentException('invalid query');$result=[];foreach($this->articles[$id]['related'] as $related)if($this->articles[$related]['date']<=$date)$result[]=$this->article($related,$locale);return $result;}
}
