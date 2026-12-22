<?php
declare(strict_types=1);
namespace App\Services;

final class OwnerReport
{
    public const METRICS=['casos'=>'Casos de interés','cotizaciones'=>'Cotizaciones','contratos'=>'Contratos',
        'portales'=>'Portales confirmados','leads'=>'Interesados únicos','toques'=>'Contactos','visitas'=>'Visitas realizadas',
        'destacados'=>'Destacados activos','postergados'=>'Casos postergados'];

    /** Lista operativa al día. No transferir contactos ni observaciones al navegador. */
    public static function listings(string $today,array $rules):array
    {
        $from=PromotionWatch::shift($today,1-$rules['period']);
        $stock=AdvisorReview::readSeries(['stock'=>['route'=>'reportes/oferta/cobertura','desde'=>$from,'fecha_corte'=>$today,'incluir_inmuebles'=>1]])['stock']??[];
        if(substr($stock['corte']['fecha']??'',0,10)!==$today||empty($stock['inmuebles']))throw new \RuntimeException();
        return self::catalog($stock['inmuebles'],$today,$rules);
    }

    public static function catalog(array $units,string $today,array $rules):array
    {
        $rows=$conflicts=$unknown=$seen=[];
        foreach($units as $i=>$u){
            if(DistrictCoverage::key($u['estado_actual']??'')!=='publico')continue;
            $p=$u['promocion']??[];
            $code=trim((string)($p['codigo']??$u['codigo_inmueble']??''));
            $mode=$u['modalidad']??'';
            $last=substr($u['fecha_validacion']??'',0,10);
            $due=substr($p['vence_revision']??'',0,10);
            $ref=$u['ref']??"row-$i";
            if(!preg_match('/^\d{1,12}$/D',$code)||!in_array($mode,['venta','arriendo','mixta'],true)){
                $unknown[$ref]=true;
                continue;
            }
            $signature=[$ref,$last,$due,$mode,$u['tipo']??null,$u['barrio']??null,$u['canon']??null,$u['precio_venta']??null,$p];
            if(isset($seen[$code])&&$seen[$code]!=$signature){$conflicts[$code]=true;continue;}
            $seen[$code]=$signature;
            if(InventoryStrategy::elapsed($last,$today)===null)$last='';
            $estimated=false;
            if(InventoryStrategy::elapsed($due,$due)===null){
                if(!$last){$unknown[$ref]=true;continue;}
                $estimated=true;
                $due=PromotionWatch::shift($last,$rules[$mode]);
            }
            if($due>PromotionWatch::shift($today,$rules['notice']))continue;
            $row=compact('code','last','due','mode','estimated')+['tipo'=>$u['tipo']??'','barrio'=>$u['barrio']??'',
                'canon'=>$u['canon']??null,'venta'=>$u['precio_venta']??null,'area'=>$u['area_m2']??null,
                'habitaciones'=>$u['habitaciones']??null,'banos'=>$u['banos']??null,'web'=>'si'];
            if(($p['hasta']??'')===$today&&InventoryStrategy::elapsed($p['desde']??null,$today)!==null){
                $row['desde']=$p['desde'];
                foreach(self::METRICS as $k=>$name){
                    $value=$p[$k]??null;
                    if($k==='portales'&&is_array($value))$value=count(array_unique(array_filter($value,'is_string')));
                    if(is_numeric($value))$row[$k]=$value;
                }
            }
            $rows[$code]=$row;
        }
        return ['rows'=>array_values(array_diff_key($rows,$conflicts)),'pending'=>count($unknown)+count($conflicts)];
    }

    public static function validate(array $d,string $today,int $notice):array
    {
        $a=[];
        foreach(['code','mode','tipo','barrio','last','due','desde','web'] as $k){
            $a[$k]=is_string($d[$k]??null)?trim($d[$k]):'';
        }
        if(!preg_match('/^\d{1,12}$/D',$a['code'])||!in_array($a['mode'],['arriendo','venta','mixta'],true)
            ||($d['check']??'')!=='1')throw new \InvalidArgumentException('Confirma el código, la modalidad y los datos de la ficha.');
        foreach(['tipo','barrio'] as $k)if(!preg_match("/^[\p{L}\p{M}0-9 .,'\/()&-]{1,40}$/uD",$a[$k]))
            throw new \InvalidArgumentException('Verifica el tipo y el barrio. Admite hasta 40 caracteres.');
        foreach(['last','due','desde'] as $k){
            if($k==='last'&&!$a[$k])continue;
            if(strlen($a[$k])!==10||InventoryStrategy::elapsed($a[$k],$a[$k])===null)throw new \InvalidArgumentException('Revisa las fechas del informe.');
        }
        if($a['desde']>$today||$a['last']>$today||$a['due']<=$a['last']||$a['due']>PromotionWatch::shift($today,$notice))
            throw new \InvalidArgumentException('Comprueba las fechas. Solo se admiten vencidos o dentro del preaviso.');
        foreach(array_keys(self::METRICS) as $k)$a[$k]=self::number($d[$k]??'',999999);
        foreach(['canon','venta','habitaciones','banos','area'] as $k)$a[$k]=self::number($d[$k]??'',match($k){'area'=>9999999,'habitaciones','banos'=>999,default=>99999999999999},$k==='area');
        if(($a['mode']!=='venta'&&!$a['canon'])||($a['mode']!=='arriendo'&&!$a['venta']))throw new \InvalidArgumentException('Falta el precio de la modalidad indicada.');
        if(isset($a['postergados'],$a['casos'])&&$a['postergados']>$a['casos'])throw new \InvalidArgumentException('Hay más casos postergados que casos registrados.');
        $a['today']=$today;
        return $a;
    }

    private static function number(mixed $v,int $max,bool $area=false):int|float|null
    {
        if($v===''||$v===null)return null;
        if(!is_scalar($v)||!preg_match($area?'/^\d+(\.\d{1,2})?$/D':'/^\d+$/D',(string)$v)||$v>$max)
            throw new \InvalidArgumentException('Revisa las cantidades. Escribe los valores en pesos enteros.');
        return $area?(float)$v:(int)$v;
    }
}
