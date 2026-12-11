<?php
declare(strict_types=1);
namespace App\Services;

/** Conservative extraction: only recognized, reconcilable rows become a proposal. */
final class InterestPdfService
{
    private static function normalize(string $s):string{$s=strtr($s,['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N']);return preg_replace('/\s+/',' ',strtolower(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s)?:$s));}
    public static function extract(string $bytes,string $name):array
    {
        \App\Repositories\TravelDocumentRepository::validatePdf($bytes,$name);
        spl_autoload_register(static function(string $class):void{$prefix='Smalot\\PdfParser\\';if(str_starts_with($class,$prefix)){$file=dirname(__DIR__).'/Libraries/pdfparser/src/Smalot/PdfParser/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php';if(is_file($file))require_once $file;}});
        $settings=new \Smalot\PdfParser\Config();$settings->setDecodeMemoryLimit(16*1024*1024);$settings->setRetainImageContent(false);
        try{$document=(new \Smalot\PdfParser\Parser([],$settings))->parseContent($bytes);$pages=$document->getPages();if(count($pages)>60)throw new \InvalidArgumentException('Máximo 60 páginas por cotización.');$lines=[];$length=0;
            foreach($pages as$page){$items=$page->getDataTm();usort($items,static fn($a,$b)=>abs($a[0][5]-$b[0][5])>2?($b[0][5]<=>$a[0][5]):($a[0][4]<=>$b[0][4]));$y=null;$line='';foreach($items as$item){$length+=strlen($item[1]);if($length>1000000)throw new \InvalidArgumentException('El PDF contiene demasiado texto.');if($y!==null&&abs($y-$item[0][5])>2){$lines[]=$line;$line='';}$y=$item[0][5];$line.=$item[1]."\t";}$lines[]=$line;}
        }catch(\Throwable $e){throw new \InvalidArgumentException('No se pudo leer el PDF. Usa el original sin contraseña; si está escaneado, solicita al banco una versión con texto seleccionable.');}
        return self::fromLines($lines,$name);
    }
    private static function amount(string $s):float
    {
        $s=preg_replace('/[^0-9.,]/','',$s);if(str_contains($s,',')&&str_contains($s,'.'))$s=strrpos($s,',')>strrpos($s,'.')?str_replace(',','.',str_replace('.','',$s)):str_replace(',','',$s);
        elseif(preg_match('/^\d{1,3}([.,]\d{3})+$/D',$s))$s=str_replace([',','.'],'',$s);else $s=str_replace(',','.',$s);
        $n=InterestBudgetService::number($s);if($n===null)throw new \InvalidArgumentException('Importe ilegible.');return round($n,2);
    }
    private static function date(string $s):?string
    {
        $months=['ene'=>1,'feb'=>2,'mar'=>3,'abr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'ago'=>8,'sep'=>9,'sept'=>9,'oct'=>10,'nov'=>11,'dic'=>12,'jan'=>1,'apr'=>4,'aug'=>8,'dec'=>12];$p=preg_split('/[-\/]/',self::normalize($s));if(count($p)!==3)return null;
        if(strlen($p[0])===4)[$y,$m,$d]=$p;else{[$d,$m,$y]=$p;$m=$months[$m]??$m;}if(!is_numeric($m)||!checkdate((int)$m,(int)$d,(int)$y))return null;return sprintf('%04d-%02d-%02d',$y,$m,$d);
    }
    public static function fromLines(array $lines,string $name):array
    {
        $text=implode("\n",$lines);$normalized=self::normalize($text);$type='unspecified';foreach(['leaseback'=>'leaseback','leasing habitacional'=>'leasing_housing','leasing operativo'=>'leasing_operating','renting'=>'leasing_operating','leasing'=>'leasing_financial','hipotec'=>'mortgage','vehicul'=>'vehicle','credito comercial'=>'commercial','capital de trabajo'=>'working_capital','libre inversion'=>'free_investment']as$word=>$key)if(str_contains($normalized,$word)){$type=$key;break;}
        $currency=preg_match('/\b(UVR|USD|EUR)\b/i',$text,$c)?strtoupper($c[1]):'COP';$warnings=[];$rows=[];$balance=null;$previous=null;$last=null;$projection=str_contains($normalized,'total cuota')&&str_contains($normalized,'pago de capital')&&str_contains($normalized,'pago de intereses')&&str_contains($normalized,'saldo de capital')&&(preg_match('/sistema cuota variable.*credito comercial en ibr/',$normalized)||str_contains($normalized,'total cuota pago de intereses pago de capital saldo de capital'));
        $simple=preg_match('/fecha[^\r\n]*capital[^\r\n]*inter[eé]s/iu',$text)&&!str_contains($normalized,'saldo')&&!str_contains($normalized,'total cuota');$dated=0;
        foreach($lines as$line){if(!preg_match('/\b(?:\d{4}-\d{2}-\d{2}|\d{1,2}[-\/](?:\d{1,2}|[a-z]{3,4})[-\/]\d{4})\b/iu',$line,$d,PREG_OFFSET_CAPTURE))continue;$date=self::date($d[0][0]);if(!$date)continue;
            $tail=substr($line,$d[0][1]+strlen($d[0][0]));$dated++;preg_match_all('/\$\s*([0-9][0-9.,]*)/u',$tail,$money);$amounts=array_map([self::class,'amount'],$money[1]);
            if($projection&&count($amounts)===4){[$payment,$interest,$capital,$closing]=$amounts;if(abs($payment-$interest-$capital)>.02){$warnings[]='Una cuota no concilia capital más intereses con el total; revisa seguros u otros cargos.';continue;}$initial=round($capital+$closing,2);if($previous!==null&&abs($initial-$previous)>.02){$warnings[]='Los saldos de capital no concilian entre cuotas.';continue;}if($balance===null)$balance=$initial;$previous=$closing;
            }elseif($simple&&count($amounts)===2){[$capital,$interest]=$amounts;}else{continue;}
            if($last!==null&&$date<=$last){$warnings[]='Hay fechas repetidas o fuera de orden en la tabla.';continue;}$last=$date;$rows[]=['date'=>$date,'capital'=>$capital,'interest'=>$interest];if(count($rows)>600)throw new \InvalidArgumentException('Máximo 600 cuotas.');
        }
        if($warnings||count($rows)!==$dated){$rows=[];$balance=null;$warnings[]='No se pudo reconocer y conciliar toda la tabla. El PDF se conserva; completa o corrige la ficha manualmente.';}
        if(!$rows)$warnings[]=trim($text)===''?'El PDF no contiene texto legible. Solicita una versión digital u OCR.':'No se identificó una tabla compatible con fechas, capital e intereses desglosados.';
        if($balance===null&&preg_match('/(?:valor\s+cr[eé]dito\s+solicitado|monto\s+(?:financiado|solicitado)|valor\s+financiado)[^\r\n$]*\$\s*([0-9][0-9.,]*)/iu',$text,$m))$balance=self::amount($m[1]);
        $rate=null;if(preg_match('/tasa\s+total\s+e\.?a\.?[\s\t]*([0-9.,]+)\s*%/iu',$text,$m))$rate=(float)str_replace(',','.',$m[1]);
        $schedule=implode("\n",array_map(static fn($r)=>$r['date'].';'.$r['capital'].';'.$r['interest'],$rows));
        if($schedule!==''&&$balance!==null){$loan=['balance'=>$balance,'mode'=>'schedule','schedule_text'=>$schedule,'name'=>'PDF'];try{InterestBudgetService::schedule($loan);}catch(\Throwable){$schedule='';$warnings[]='Revisa el monto financiado: los abonos extraídos lo superan.';}}
        if(InterestBudgetService::isLease($type))$warnings[]='Confirma el tratamiento contable del leasing y registra la opción de compra; no se infiere del canon.';
        if($currency!=='COP')$warnings[]='El documento usa '.$currency.'. Se requiere una tabla soportada en COP para presupuestar.';
        $warnings[]='Revisa la ficha contra el PDF antes de guardar. La fecha de emisión no se toma como fecha de desembolso.';
        return ['name'=>pathinfo(basename($name),PATHINFO_FILENAME),'product_type'=>$type,'currency'=>$currency,'balance'=>$balance,'mode'=>'schedule','schedule_text'=>$schedule,'terms'=>count($rows)?:null,'first_payment'=>$rows[0]['date']??null,'start_date'=>null,'rate_pct'=>$rate,'rate_unit'=>'ea','rate_notes'=>$rate!==null?'Tasa total E.A. leída: '.$rate.' %. La tabla original gobierna el cálculo; revisar IBR, condiciones, seguros y cargos.':'Revisar tasa y condiciones en el PDF; no se reconstruyen automáticamente.','observations'=>'Fuente PDF: '.basename($name).'. Extracción para revisión del analista.','warnings'=>array_values(array_unique($warnings)),'detected_rows'=>$schedule===''?0:count($rows)];
    }
}
