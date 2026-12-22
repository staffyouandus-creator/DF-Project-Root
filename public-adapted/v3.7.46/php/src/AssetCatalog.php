<?php declare(strict_types=1);
namespace ExampleKit;
use InvalidArgumentException;
final class AssetCatalog {
    private array $entries;
    private array $aliases;
    public function __construct(array $entries,array $aliases=[]) {
        $this->entries=[];$this->aliases=[];
        foreach($entries as $id=>$row){
            if(!is_string($id)||!preg_match('/^[a-z][a-z0-9-]*$/D',$id)||!is_array($row))throw new InvalidArgumentException('asset id');
            $path=$row['path']??null;$kind=$row['kind']??null;$checksum=$row['sha256']??null;
            if(!is_string($path)||!preg_match('~^assets/[a-z0-9-]+\.(?:css|js|svg)$~D',$path)||!in_array($kind,['style','script','image'],true)||!is_string($checksum)||!preg_match('/^[a-f0-9]{64}$/D',$checksum))throw new InvalidArgumentException('asset metadata');
            $ext=pathinfo($path,PATHINFO_EXTENSION);if(['style'=>'css','script'=>'js','image'=>'svg'][$kind]!==$ext)throw new InvalidArgumentException('asset kind');
            if($kind==='image'&&(!is_int($row['width']??null)||$row['width']<1||$row['width']>4096||!is_int($row['height']??null)||$row['height']<1||$row['height']>4096))throw new InvalidArgumentException('image dimensions');
            $this->entries[$id]=$row;
        }
        foreach($aliases as $alias=>$id){if(!is_string($alias)||!preg_match('/^[a-z][a-z0-9-]*$/D',$alias)||isset($this->entries[$alias])||!is_string($id)||!isset($this->entries[$id]))throw new InvalidArgumentException('alias');$this->aliases[$alias]=$id;}
    }
    public function row(string $id):array {$id=$this->aliases[$id]??$id;if(!isset($this->entries[$id]))throw new InvalidArgumentException('unknown asset');return $this->entries[$id];}
    public function url(string $id):string {$row=$this->row($id);return $row['path'].'?v='.substr($row['sha256'],0,12);}
    public function stylesheet(string $id):string {if($this->row($id)['kind']!=='style')throw new InvalidArgumentException('not a style');return '<link rel="stylesheet" href="'.self::escape($this->url($id)).'">';}
    public function script(string $id):string {if($this->row($id)['kind']!=='script')throw new InvalidArgumentException('not a script');return '<script defer src="'.self::escape($this->url($id)).'"></script>';}
    public function image(string $id,array $variants,string $alt):string {
        $row=$this->row($id);if($row['kind']!=='image')throw new InvalidArgumentException('not an image');
        $sources=[$row['width']=>$this->url($id)];
        foreach($variants as $variant){if(!is_string($variant))throw new InvalidArgumentException('image variant');$v=$this->row($variant);if($v['kind']!=='image'||isset($sources[$v['width']])||$v['width']*$row['height']!==$row['width']*$v['height'])throw new InvalidArgumentException('image variant geometry');$sources[$v['width']]=$this->url($variant);}
        ksort($sources,SORT_NUMERIC);$srcset=[];foreach($sources as $w=>$url)$srcset[]=$url.' '.$w.'w';
        return '<img src="'.self::escape($this->url($id)).'" srcset="'.self::escape(implode(', ',$srcset)).'" sizes="(max-width: 480px) 100vw, 480px" width="'.$row['width'].'" height="'.$row['height'].'" alt="'.self::escape($alt).'">';
    }
    public static function escape(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
}
