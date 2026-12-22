<?php
declare(strict_types=1);
namespace App\Services;

final class OwnerReport
{
    public const METRICS=['casos'=>'Casos de interés','cotizaciones'=>'Cotizaciones','contratos'=>'Contratos',
        'portales'=>'Portales confirmados','leads'=>'Interesados únicos','toques'=>'Toques efectivos','visitas'=>'Visitas realizadas',
        'destacados'=>'Destacados activos','postergados'=>'Casos postergados','llamadas'=>'Registros de llamada'];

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
        $rows=$conflicts=$unknown=$seen=$resolved=$assigned=[];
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
            // Un null explícito de Comercial invalida el nombre de un corte anterior.
            foreach([[$p,'consultor_asignado'],[$u,'consultor_asignado'],[$u,'asesor_nombre']] as [$source,$field]){
                if(is_array($source)&&array_key_exists($field,$source)){
                    $assigned[$code]=$source[$field];
                    break;
                }
            }
            $signature=[$assigned[$code]??null,$ref,$last,$due,$mode,$u['tipo']??null,$u['barrio']??null,$u['canon']??null,$u['precio_venta']??null,$p];
            if(isset($seen[$code])&&$seen[$code]!=$signature){$conflicts[$code]=true;continue;}
            $seen[$code]=$signature;
            if(InventoryStrategy::elapsed($last,$today)===null)$last='';
            $estimated=false;
            if(InventoryStrategy::elapsed($due,$due)===null){
                if(!$last){$unknown[$ref]=true;continue;}
                $estimated=true;
                $due=PromotionWatch::shift($last,$rules[$mode]);
            }
            $resolved[$code]=true;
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
        return ['rows'=>array_values(array_diff_key($rows,$conflicts)),'pending'=>count($unknown)+count($conflicts),'assigned'=>$assigned,'resolved'=>$resolved+$conflicts];
    }

    public static function importRows(array $rows,string $day,int $notice):array
    {
        if(!array_is_list($rows)||!$rows||count($rows)>3000)throw new \InvalidArgumentException('Listado vacío o inválido.');
        $out=[];
        foreach($rows as $i=>$row){
            if(!is_array($row)||empty($row['last']))throw new \InvalidArgumentException('Falta la fecha de la tarjeta.');
            $row=array_intersect_key($row,array_flip(['code','mode','tipo','barrio','last','due','canon','venta','area','habitaciones','banos','base']));
            try{
                $clean=self::validate($row+['desde'=>$row['last'],'web'=>'si','check'=>'1'],$day,$notice);
            }catch(\InvalidArgumentException $e){throw new \InvalidArgumentException('Fila '.($i+1).' · '.$e->getMessage());}
            if(isset($out[$clean['code']]))throw new \InvalidArgumentException('Código duplicado en la fila '.($i+1));
            unset($clean['today']);
            $out[$clean['code']]=array_filter($clean,static fn($v)=>$v!==null);
        }
        return array_values($out);
    }

    public static function attachHistory(array $batch,array $history,string $day):array
    {
        $cards=array_column($batch['rows']??[],null,'code');
        if(!$cards||count($cards)!==count($history))throw new \InvalidArgumentException('La cantidad de historiales difiere del listado.');
        $seen=[];
        foreach($history as $h){
            $code=$h['code']??'';
            if(!is_string($code)||!isset($cards[$code])||isset($seen[$code])||$cards[$code]['last']!==($h['last']??null))
                throw new \InvalidArgumentException('Código repetido o fecha distinta. Revisa el corte.');
            $advisor=trim((string)($h['advisor']??''));
            if($advisor!==''&&!preg_match("/^[\p{L}\p{M} .'-]{2,100}$/uD",$advisor))throw new \InvalidArgumentException('Revisa los nombres de consultores.');
            $seen[$code]=['advisor'=>$advisor,'llamadas'=>self::number($h['llamadas']??null,999999),'last'=>$h['last']];
        }
        $batch['history']=$seen;
        $batch['historyDay']=$day;
        return $batch;
    }

    public static function combine(array $api,array $batch):array
    {
        $rows=[];
        foreach($batch['rows']??[] as $row){
            if(!isset($api['resolved'][$row['code']]))$rows[$row['code']]=$row+['snapshot'=>$batch['day']];
        }
        $fallback=count($rows);
        foreach($api['rows'] as $row)$rows[$row['code']]=$row;
        // Respaldo provisional para el historial sin vigencia. La API tiene prioridad.
        $inactive=array_map([DistrictCoverage::class,'key'],json_decode(file_get_contents(__DIR__.'/../Data/owner_report_inactive.json'),true,512,JSON_THROW_ON_ERROR));
        foreach($rows as $code=>$row){
            $h=$batch['history'][$code]??null;
            $a=array_key_exists($code,$api['assigned']??[])?$api['assigned'][$code]:($h['advisor']??null);
            $name=is_array($a)?($a['nombre']??null):$a;
            $name=is_string($name)?trim($name):'';
            $key=DistrictCoverage::key($name);
            $flag=is_array($a)?($a['vigente']??$a['activo']??$a['estado']??null):null;
            $active=match(DistrictCoverage::key((string)$flag)){
                '0','false','no','inactivo','retirado','no vigente'=>false,
                '1','true','si','activo','vigente'=>true,
                default=>$flag===false?false:null,
            };
            $missing=in_array($key,['','por confirmar','sin asignar','sin consultor','sin asesor','sin dato','pendiente','-'],true);
            $rows[$code]['advisor']=$missing?'Sin consultor':$name;
            if($active===null&&in_array($key,$inactive,true))$active=false;
            $rows[$code]['advisorStatus']=$missing?'missing':match($active){true=>'active',false=>'inactive',null=>'unknown'};
            if($h&&$h['last']===$row['last']&&($row['desde']??null)===$h['last']&&!isset($row['llamadas'])){
                $rows[$code]['llamadas']=$h['llamadas'];
                $rows[$code]['historyDay']=$batch['historyDay'];
            }
        }
        usort($rows,static fn($a,$b)=>[$a['due'],$a['code']]<=>[$b['due'],$b['code']]);
        return ['rows'=>$rows,'pending'=>$api['pending'],'fallback'=>$fallback,'day'=>$batch['day']??'','offline'=>!empty($api['offline'])];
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
        if(isset($a['llamadas'])){
            $stamp=$d['historyDay']??'';
            if(!is_string($stamp)||strlen($stamp)!==10||$stamp<$a['desde']||InventoryStrategy::elapsed($stamp,$today)===null)
                throw new \InvalidArgumentException('Verifica el corte de llamadas.');
            $a['historyDay']=$stamp;
        }
        $a['base']=($d['base']??'')==='publicacion'?'publicacion':'actualizacion';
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
