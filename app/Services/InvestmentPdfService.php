<?php
declare(strict_types=1);
namespace App\Services;

/** Document text is data only. Unambiguous labelled fields become reviewable candidates. */
final class InvestmentPdfService
{
    public static function extract(string $bytes,string $name):array
    {
        \App\Repositories\TravelDocumentRepository::validatePdf($bytes,$name);
        spl_autoload_register(static function(string $class):void{$p='Smalot\\PdfParser\\';if(str_starts_with($class,$p)){$f=dirname(__DIR__).'/Libraries/pdfparser/src/Smalot/PdfParser/'.str_replace('\\','/',substr($class,strlen($p))).'.php';if(is_file($f))require_once $f;}});
        try{
            $c=new \Smalot\PdfParser\Config();$c->setDecodeMemoryLimit(16*1024*1024);$c->setRetainImageContent(false);
            $pdf=(new \Smalot\PdfParser\Parser([],$c))->parseContent($bytes);$pages=$pdf->getPages();if(count($pages)>60)throw new \RuntimeException();
            $text='';foreach($pages as$page){
                $items=$page->getDataTm();usort($items,static fn($a,$b)=>abs($a[0][5]-$b[0][5])>2?($b[0][5]<=>$a[0][5]):($a[0][4]<=>$b[0][4]));$y=null;
                foreach($items as$item){if($y!==null&&abs($y-$item[0][5])>2)$text.="\n";$y=$item[0][5];$text.=$item[1]."\t";if(strlen($text)>500000)throw new \RuntimeException();}$text.="\n";
            }
            return self::fromText($text,$name);
        }catch(\Throwable){return ['fields'=>[],'evidence'=>[],'warnings'=>['El PDF se conservó, pero no pudo leerse. Usa un original sin contraseña y con texto seleccionable; si es escaneado, solicita OCR.']];}
    }
    private static function amount(string $s):?float
    {
        $s=preg_replace('/[^0-9.,]/','',$s);if($s==='')return null;
        if(str_contains($s,',')&&str_contains($s,'.'))$s=strrpos($s,',')>strrpos($s,'.')?str_replace(',','.',str_replace('.','',$s)):str_replace(',','',$s);
        elseif(preg_match('/^\d{1,3}([.,]\d{3})+$/D',$s))$s=str_replace([',','.'],'',$s);else $s=str_replace(',','.',$s);
        return InterestBudgetService::number($s);
    }
    public static function fromText(string $text,string $name):array
    {
        $fields=[];$evidence=[];$warnings=[];
        $clean=strtr(mb_strtolower($text),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u']);
        $patterns=[
            'entity'=>'(?:banco|fiduciaria|entidad)\s*:\s*([^\r\n\t]{3,180})',
            'reference'=>'(?:numero\s+(?:del\s+)?(?:titulo|cdt|contrato)|(?:titulo|cdt|contrato)\s*(?:no\.?|nro\.?|numero))\s*[:#-]?\s*([a-z0-9][a-z0-9 -]{2,100})',
            'holder'=>'(?:titular|razon social|a la orden de)\s*:\s*([^\r\n\t]{3,180})',
            'capital'=>'(?:capital(?:\s+invertido)?|valor\s+(?:del\s+)?(?:titulo|inversion)|monto\s+invertido|v\.\s*nominal)\s*[:$\s]*([0-9][0-9.,]*)',
            'start'=>'(?:fecha\s+(?:de\s+)?(?:apertura|constitucion|inicio)|f\.\s*emision)\s*:?\s*(\d{4}[-/]\d{2}[-/]\d{2}|\d{2}[-/]\d{2}[-/]\d{4})',
            'maturity'=>'(?:fecha\s+(?:de\s+)?(?:vencimiento|redencion)|f\.\s*vencimiento)\s*:?\s*(\d{4}[-/]\d{2}[-/]\d{2}|\d{2}[-/]\d{2}[-/]\d{4})',
            'day_basis'=>'(?:base\s+(?:de\s+)?dias|dias\s+reales\s*/|actual\s*/)\s*:?\s*(360|365)\b',
            'frequency'=>'(?:periodicidad(?:\s+(?:de\s+)?pago)?|pago\s+(?:de\s+)?intereses)\s*:\s*(mensual|trimestral|semestral|anual|al vencimiento)',
        ];
        foreach($patterns as$key=>$pattern){preg_match_all('~'.$pattern.'~u',$clean,$matches,PREG_SET_ORDER);$values=[];foreach($matches as$m)$values[trim($m[1])]=trim($m[0]);if(count($values)>1){$warnings[]='Hay varios valores de '.$key.'; no se elige automáticamente.';continue;}if(!$values)continue;$v=(string)array_key_first($values);$line=$values[$v];
            if($key==='capital')$v=self::amount($v);
            elseif(in_array($key,['start','maturity'],true)){$parts=preg_split('/[-\/]/',$v);[$y,$mo,$d]=strlen($parts[0])===4?$parts:[$parts[2],$parts[1],$parts[0]];$v=checkdate((int)$mo,(int)$d,(int)$y)?sprintf('%04d-%02d-%02d',$y,$mo,$d):null;}
            elseif($key==='frequency')$v=['mensual'=>'monthly','trimestral'=>'quarterly','semestral'=>'semiannual','anual'=>'annual','al vencimiento'=>'maturity'][$v];
            elseif($key==='day_basis')$v=(int)$v;
            if($v!==null){$fields[$key]=$v;$evidence[$key]=$line;}
        }
        preg_match_all('/(?:tasa(?:\s+(?:de\s+)?interes)?\s*:?\s*)([0-9]+(?:[.,][0-9]+)?)\s*%?\s*(e\.?\s*a\.?|e\.?\s*m\.?|namv)\b/u',$clean,$rates,PREG_SET_ORDER);
        preg_match_all('/tasa(?:\s+(?:de\s+)?interes)?\s+(e\.?\s*a\.?|e\.?\s*m\.?|namv)\s*:?\s*([0-9]+(?:[.,][0-9]+)?)\s*%?/u',$clean,$prefixed,PREG_SET_ORDER);foreach($prefixed as$rate)$rates[]=[$rate[0],$rate[2],$rate[1]];
        $unique=[];foreach($rates as$rate)$unique[(float)str_replace(',','.',$rate[1]).':'.preg_replace('/[.\s]/','',$rate[2])]=$rate;$rates=array_values($unique);
        if(preg_match('/^\s*bancien\s+s\.?a\.?\s*$/mu',$clean)){$fields['entity']='BANCIEN S.A.';$evidence['entity']='BANCIEN S.A. en el encabezado del documento.';}
        if(preg_match('/mod\.\s*pago\s+intereses\s*:\s*av\b/u',$clean)){$fields['frequency']='maturity';$evidence['frequency']='MOD. PAGO INTERESES: AV; confirmar al vencimiento con el título.';}
        if(preg_match('/360\s*\/\s*360/u',$clean))$warnings[]='El documento indica 360/360. Confirma la convención antes de calcular: días reales/360 no equivale necesariamente a 360/360. Contrasta el calendario de intereses del título; no se asigna esa base automáticamente.';
        if(count($rates)===1){$fields['rate_pct']=(float)str_replace(',','.',$rates[0][1]);$fields['rate_unit']=match(preg_replace('/[.\s]/','',$rates[0][2])){'ea'=>'ea','em'=>'monthly','namv'=>'namv'};$evidence['rate_pct']=$evidence['rate_unit']=$rates[0][0];}
        elseif(count($rates)>1)$warnings[]='Se encontraron varias tasas. Revisa cuál corresponde al título y a su plazo.';
        if(preg_match('/\b(usd|eur|uvr)\b/u',$clean)){$fields=[];$evidence=[];$warnings[]='Posible moneda o unidad diferente de COP: registra una conversión sustentada; no se importan importes.';}
        if(preg_match('/\bcdt\b/u',$clean)){$fields['type']='cdt';$evidence['type']='CDT reconocido en el texto.';}
        elseif(preg_match('/fiducia|fondo de inversion colectiva/u',$clean)){$fields['type']='fiducia';$fields['certainty']='estimate';$evidence['type']='Producto fiduciario: confirmar si acumula rendimientos en el valor de unidad.';}
        $warnings[]='Propuesta de lectura de '.basename($name).'. Revisa cada campo antes de usarlo. Retenciones, cargos y condiciones ausentes quedan pendientes; no se inventan.';
        if(trim($text)==='')$warnings[]='Sin texto seleccionable: requiere original digital u OCR.';
        return ['source'=>basename($name),'fields'=>$fields,'evidence'=>$evidence,'warnings'=>$warnings];
    }
}
