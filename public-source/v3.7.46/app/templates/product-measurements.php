<?php
declare(strict_types=1);
/** Presentation only: known scalar dimensions, never product identities or free text. */
function df_product_measurement(string $key,string $original,string $lang):string {
    $groups=[
        'length'=>[
            [0.001,'mm|millimeters?|millimetres?|millimetri?|millimètres?|milímetros?|millimetern?|milimetry|milimetrów'],
            [0.01,'cm|centimeters?|centimetres?|centimetri?|centimètres?|centímetros?|zentimetern?|centymetry|centymetrów'],
            [1,'m|meters?|metres?|metri?|mètres?|metros?|metern?|metry|metrów'],
            [0.0254,'in|inch(?:es)?|pollic[ei]|pouces?|pulgadas?|zoll|duim(?:en)?|cal(?:e|i)?'],
            [0.3048,'ft|foot|feet|pied[ei]|pieds?|pies?|fuß|fuss|voet|voeten|stop[ay]|stóp'],
            [0.9144,'yd|yards?|iard[ae]|yardas?|jardy|jardów'],
            [1609.344,'mi|miles?|migli[ao]|millas?|meilen?|mijlen?|mile|mil'],
            [1000,'km|kilometers?|kilometres?|chilometri?|kilomètres?|kilómetros?|kilometern?|kilometry|kilometrów']
        ],
        'mass'=>[
            [0.001,'mg|milligrams?|milligrammi?|milligrammes?|miligramos?|milligramm|miligramy|miligramów'],
            [1,'g|grams?|grammi?|grammes?|gramos?|gramm|gramy|gramów'],
            [1000,'kg|kilograms?|chilogrammi?|kilogrammi?|kilogrammes?|kilogramos?|kilogramm|kilogramy|kilogramów'],
            [453.59237,'lb[s]?|pounds?|libbr[ae]|livres?|libras?|pfund|pond|funt(?:y|ów)?'],
            [28.349523125,'oz|ounces?|onc[ei]|onces?|onzas?|unzen?|uncj[aei]']
        ],
        'volume'=>[
            [1,'ml|milliliters?|millilitres?|millilitri?|mililitros?'],
            [1000,'l|liters?|litres?|litri?|litros?'],
            [29.5735295625,'us fl oz|fl oz \(us\)|us fluid ounces?'],
            [28.4130625,'imperial fl oz|uk fl oz|imperial fluid ounces?'],
            [3785.411784,'us gal|us gallons?|gallons? \(us\)'],
            [4546.09,'imperial gal|uk gal|imperial gallons?']
        ]
    ];
    $group=in_array($key,['height','length','width','depth','distance'],true)?'length':($key==='weight'?'mass':($key==='volume'?'volume':($key==='temperature'?'temperature':null)));
    if($group===null||!preg_match('/^\s*([+-]?\d+(?:[.,]\d+)?)\s+([^\r\n]+?)\s*$/uD',$original,$m))return $original;
    // Comma with three trailing digits may be a grouping separator. Source numbers use a dot.
    if(preg_match('/^[+-]?[1-9]\d{0,2},\d{3}$/D',$m[1]))return $original;
    $value=(float)str_replace(',','.',$m[1]);$unit=trim($m[2]);
    if(!is_finite($value)||abs($value)>1e12||($group!=='temperature'&&$value<0))return $original;
    if($group==='temperature'){
        if(preg_match('/^(?:°\s*f|fahrenheit)$/iuD',$unit))$value=($value-32)*5/9;
        elseif(!preg_match('/^(?:°\s*c|celsius)$/iuD',$unit))return $original;
        $symbol='°C';
    }else{
        $factor=null;foreach($groups[$group] as [$f,$aliases])if(preg_match('/^(?:'.$aliases.')$/iuD',$unit)){$factor=$f;break;}
        if($factor===null)return $original;$value*=$factor;
        if($group==='length'){
            if($value>=1000){$value/=1000;$symbol='km';}
            elseif($value>=1){$symbol='m';}
            elseif($value>=0.01){$value*=100;$symbol='cm';}
            else{$value*=1000;$symbol='mm';}
            // Common product dimensions remain in cm (5 mm → 0.5 cm for a thin product).
            if($symbol==='mm'&&$value>=1){$value/=10;$symbol='cm';}
        }elseif($group==='mass'){
            if($value>=999.9995){$value/=1000;$symbol='kg';}
            elseif($value>=1){$symbol='g';}
            else{$value*=1000;$symbol='mg';}
        }else{
            if($value>=1000){$value/=1000;$symbol='l';}else{$symbol='ml';}
        }
    }
    if(!is_finite($value)||abs($value)>1e15)return $original;
    $decimals=$value==0.0?0:min(8,max(2,2-(int)floor(log10(abs($value)))));
    $s=rtrim(rtrim(number_format($value,$decimals,'.',''),'0'),'.');
    // Do not trim integer trailing zeroes when precision is zero.
    if($decimals===0)$s=number_format($value,0,'.','');
    if($s===''||$s==='-0')$s='0';
    if($value!=0.0&&(float)$s==0.0)return $original;
    if(in_array($lang,['it','de','fr','es','nl','pl'],true))$s=str_replace('.',',',$s);
    return $s.' '.$symbol;
}
