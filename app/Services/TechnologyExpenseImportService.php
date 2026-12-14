<?php
declare(strict_types=1);
namespace App\Services;

/** Lee bases tipadas; nunca ejecuta fórmulas de un archivo recibido. */
final class TechnologyExpenseImportService
{
    public static function read(string $path,string $filename,int $year):array
    {
        $items=XlsxReaderService::readInputSheet($path,'Ítems')['cells'];
        $parameters=XlsxReaderService::readInputSheet($path,'Parámetros')['cells'];
        $value=static function(array $cells,string $ref){$c=$cells[$ref]??[];if(($c['formula']??null)!==null)throw new \InvalidArgumentException('La base '.$ref.' debe ser un dato, no una fórmula.');return $c['value']??null;};
        $s=static fn($v)=>is_scalar($v)?trim((string)$v):'';
        if($s($value($items,'B1'))!=='Concepto'||$s($value($items,'F1'))!=='Moneda')throw new \InvalidArgumentException('Usa el libro de tecnología con las hojas Ítems y Parámetros y sus encabezados originales.');
        if((int)$value($parameters,'B5')!==$year)throw new \InvalidArgumentException('El año del Excel no coincide con el presupuesto seleccionado.');
        $fx=$value($parameters,'B3');$margin=$value($parameters,'B4');
        if(!is_numeric($fx)||(float)$fx<=0||!is_numeric($margin)||(float)$margin<0||(float)$margin>1)throw new \InvalidArgumentException('Revisa la tasa y el margen de dólar del Excel.');
        $config=CurrencyExpenseBudgetService::defaults();$config['annual_fx']=round((float)$fx*(1+(float)$margin),2);
        $config['fx_notes']='Referencia del Excel '.$filename.'. Tasa base '.$fx.'; margen '.((float)$margin*100).' %. Hipótesis presupuestal del archivo.';
        for($r=2;$r<=2000;$r++){
            $name=$s($value($items,'B'.$r));if($name==='')continue;
            if(count($config['rows'])>=100)throw new \InvalidArgumentException('Máximo 100 servicios.');
            $c=TechnologyExpenseCalculator::defaults();
            foreach(['beneficiary'=>'C','provider'=>'E']as$k=>$col)$c[$k]=$s($value($items,$col.$r));
            foreach(['price'=>'G','quantity'=>'H','increase_pct'=>'J','increase_from'=>'K']as$k=>$col){$v=$value($items,$col.$r);if($v!==null&&$v!==''&&!is_numeric($v))throw new \InvalidArgumentException('Revisa '.$col.$r.': se espera una base numérica.');$c[$k]=$v===null||$v===''?null:(float)$v;}
            if($c['increase_pct']!==null)$c['increase_pct']*=100;
            $c['source_row']=$r;$c['description']=$name;$c['payment_months']=[];
            foreach(['P','Q','R','S','T','U','V','W','X','Y','Z','AA']as$i=>$col){$v=$value($items,$col.$r);if(!in_array($v,[0,0.,1,1.,null,''],true))throw new \InvalidArgumentException('El calendario '.$col.$r.' debe contener 0 o 1.');if((float)$v===1.)$c['payment_months'][]=$i+1;}
            $currency=$s($value($items,'F'.$r));
            $config['rows'][]=['id'=>'tech-xlsx-'.$r,'name'=>$name,'category'=>$s($value($items,'D'.$r)),'currency'=>$currency,'observations'=>$s($value($items,'AG'.$r)),'months'=>[],'technology'=>$c];
        }
        if(!$config['rows'])throw new \InvalidArgumentException('No hay conceptos en la hoja Ítems.');
        $config=CurrencyExpenseBudgetService::validate($config);
        $calculation=CurrencyExpenseBudgetService::calculate($config);
        $cached=null;try{$summary=XlsxReaderService::readInputSheet($path,'Resumen')['cells'];$v=$summary['B4']['value']??null;if(is_numeric($v))$cached=round((float)$v,2);}catch(\RuntimeException $e){}
        return ['config'=>$config,'reference'=>['filename'=>basename($filename),'sha256'=>hash_file('sha256',$path),'year'=>$year,'imported_at'=>(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format(DATE_ATOM),'sheet'=>'Ítems','range'=>'A1:AG'.(max(array_column(array_column($config['rows'],'technology'),'source_row'))),'source_fx'=>(float)$fx,'margin_pct'=>(float)$margin*100,'effective_fx'=>$config['annual_fx'],'cached_annual'=>$cached,'calculated_annual'=>$calculation['annual'],'count'=>count($config['rows'])]];
    }
}
