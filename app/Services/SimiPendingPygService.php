<?php
declare(strict_types=1);
namespace App\Services;

use RuntimeException;

/** Lee cuentas del P&G y calcula su resultado sin usar diferencias de balance. */
final class SimiPendingPygService
{
    public function inspect(string $path,string $extension,int $year,string $mode,string $signs,string $sheet=''):array
    {
        return $this->fromWorkbook((new SimiPendingBalanceService())->readWorkbook($path,$extension),$year,$mode,$signs,$sheet);
    }

    public function fromWorkbook(array $book,int $year,string $mode,string $signs,string $sheet=''):array
    {
        if($year<2000||$year>2100||!in_array($mode,['monthly','accumulated'],true)||!in_array($signs,['natural','accounting'],true))throw new RuntimeException('Confirma el año, si los valores son mensuales o acumulados y la convención de signos del P&G.');
        if($sheet===''){if(count($book)!==1)throw new RuntimeException('Escribe el nombre exacto de la hoja del P&G.');$sheet=(string)array_key_first($book);}
        if(!isset($book[$sheet])||count($book[$sheet])>5000)throw new RuntimeException('La hoja no existe o supera 5.000 filas.');
        $adapted=(new OriginalBalanceFormatService())->adapt([$sheet=>$book[$sheet]]);
        if(isset($adapted['formats'][$sheet]['error']))throw new RuntimeException($adapted['formats'][$sheet]['error']);
        $rows=array_values($adapted['workbook'][$sheet]);$head=null;$accountCol=null;$nameCol=null;$columns=[];$periods=[];
        $normalize=static fn($s)=>trim(strtolower((string)iconv('UTF-8','ASCII//TRANSLIT//IGNORE',(string)$s)));
        $months=['enero'=>1,'febrero'=>2,'marzo'=>3,'abril'=>4,'mayo'=>5,'junio'=>6,'julio'=>7,'agosto'=>8,'septiembre'=>9,'setiembre'=>9,'octubre'=>10,'noviembre'=>11,'diciembre'=>12];
        foreach(array_slice($rows,0,40,true)as$i=>$row){
            $a=null;$n=null;
            foreach($row as$col=>$label){$label=$normalize($label);if(in_array($label,['cuenta','cuenta_aux'],true))$a=$col;if(in_array($label,['nombre','nombre cuenta'],true))$n=$col;}
            if($a===null||$n===null)continue;
            foreach($row as$col=>$label){
                if($col<=$n)continue;$label=$normalize($label);
                if(!preg_match('/^([a-z]+)(?:\s+(?:de\s+)?(20\d{2}))?$/',$label,$match)||!isset($months[$match[1]]))continue;
                $y=isset($match[2])?(int)$match[2]:$year;if($y!==$year)throw new RuntimeException('El año elegido no coincide con los encabezados del P&G.');
                $m=$months[$match[1]];$key=sprintf('%04d-%02d',$y,$m);if(isset($periods[$key]))throw new RuntimeException('El encabezado repite un mes del P&G.');
                $columns[$col]=$key;$periods[$key]=['year'=>$y,'month'=>$m];
            }
            if($columns!==[]){$head=$i;$accountCol=$a;$nameCol=$n;break;}
        }
        if($head===null)throw new RuntimeException('No se encontraron Cuenta, Nombre y columnas de meses del P&G.');
        $accounts=[];$ignored=[];
        foreach(array_slice($rows,$head+1,null,true)as$i=>$row){
            $code=trim((string)($row[$accountCol]??''));$name=trim((string)($row[$nameCol]??''));
            if($code===''){
                if($name!==''||array_filter($columns,static fn($key,$col)=>trim((string)($row[$col]??''))!=='',ARRAY_FILTER_USE_BOTH)!==[])$ignored[]=['row'=>$i+1,'label'=>$name?:'Fila sin cuenta'];
                continue;
            }
            if(!preg_match('/^[4567]\d{0,19}$/',$code))throw new RuntimeException('Cuenta no válida para P&G: '.$code.'. No se mezclan cuentas de balance.');
            if(isset($accounts[$code]))throw new RuntimeException('Cuenta repetida en el P&G: '.$code.'.');
            $values=[];
            foreach($columns as$col=>$key){$v=trim((string)($row[$col]??''));if($v===''){$values[$key]=null;continue;}if(!is_numeric($v)||!is_finite((float)$v)||abs((float)$v)>1e14)throw new RuntimeException('Importe no válido en '.$code.' para '.$key.'.');$values[$key]=round((float)$v,2);}
            $accounts[$code]=['code'=>$code,'name'=>$name,'values'=>$values,'source_row'=>$i+1,'kind'=>'Detalle'];
        }
        if($accounts===[])throw new RuntimeException('No se encontraron cuentas del P&G.');
        foreach($accounts as$code=>&$account)foreach($accounts as$other=>$_)if((string)$other!==(string)$code&&str_starts_with((string)$other,(string)$code)){$account['kind']='Padre';break;}unset($account);
        ksort($accounts,SORT_STRING);ksort($periods,SORT_STRING);
        foreach($periods as$key=>&$cut){$totals=[4=>0.0,5=>0.0,6=>0.0,7=>0.0];$missing=0;$details=0;$classes=[];$review7=false;
            foreach($accounts as$code=>$account){if($account['kind']!=='Detalle')continue;$details++;$class=(int)substr((string)$code,0,1);$classes[$class]=true;$v=$account['values'][$key];if($v===null){$missing++;continue;}$totals[$class]+=$v;if($class===7&&abs($v)>0.005)$review7=true;}
            $income=($signs==='accounting'?-1:1)*$totals[4];$expense=$totals[5]+$totals[6]+$totals[7];
            $cut+=['income'=>round($income,2),'expense'=>round($expense,2),'earnings'=>round($income-$expense,2),'missing'=>$missing,'details'=>$details,'review_class7'=>$review7,
                'has_income_expense'=>isset($classes[4],$classes[5]),'status'=>'Pendiente de cruzar con balance'];
        }unset($cut);
        return ['version'=>1,'kind'=>'pyg','sheet'=>$sheet,'year'=>$year,'mode'=>$mode,'signs'=>$signs,'periods'=>$periods,'accounts'=>$accounts,'ignored_rows'=>$ignored,
            'status'=>'Pendiente de cruzar con balance','note'=>'Resultado calculado desde cuentas 4 menos 5/6/7 con signos declarados. Las filas sin cuenta no se importan. Clase 7 con importe requiere revisión de costos.'];
    }
}
