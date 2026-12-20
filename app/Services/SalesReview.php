<?php
declare(strict_types=1);
namespace App\Services;

final class SalesReview
{
    // Consultores externos de Ventas que participan incluso sin tickets del período.
    public const EXTERNAL=[1223=>'Ciro Castillo Cabarcas',1225=>'Nancy Pizarro Escobar'];
    private const METRICS=[
        19=>'Precaptaciones',21=>'Captaciones',29=>'Oferta inmobiliaria',20=>'Club PPH',
        32=>'Tareas asignadas en colocacion',25=>'Numero de negocios',26=>'Valores de negocios'
    ];

    public static function marketing(array $auth):bool
    {
        return DemandJourney::manager($auth)||preg_match('/\b(mercadeo|marketing|promoci[oó]n y colocaci[oó]n)\b/iu',$auth['cargo']??'')===1;
    }

    public static function load(int $year,int $month,int $id):array
    {
        $cut=StrategicObjectivesService::closedMonth($year);
        $queries=['staff'=>['route'=>'funcionarios/list'],'plans'=>['route'=>'presupuestos/list','year'=>$year]];
        if($cut){
            $queries['tickets']=['route'=>'reportes/tickets','year'=>$year,'tema'=>'Venta','month_from'=>1,'month_to'=>$cut];
            if($month<=$cut)foreach(self::METRICS as $code=>$label){
                $queries[$code]=['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>$label,'tipo_valor'=>$code===26?'valor':'cantidad',
                    'area'=>'Ventas','categoria'=>'Venta','incluir_detalle'=>0]+($id?['id_empleado'=>$id]:[]);
            }
        }
        $sources=[];
        foreach(ReportesApi::many($queries) as $key=>[$body,$http]){
            $response=json_decode((string)$body,true);
            if($http===200&&ReportesApi::valid($response))$sources[$key]=$response;
        }
        return self::build($sources,$year,$month,$cut,$id);
    }

    public static function build(array $sources,int $year,int $month,int $cut,int $id):array
    {
        $team=$history=$targets=$rows=[];
        foreach($sources['tickets']['por_funcionario']??[] as $person){
            $history[(int)($person['id_empleado']??0)]=true;
        }
        foreach($sources['staff']['funcionarios']??[] as $person){
            $key=(int)$person['id_empleado'];
            $role=$person['nombre_cargo']??'';
            $external=isset(self::EXTERNAL[$key])||(isset($history[$key])&&preg_match('/consultor[ií]a comercial/iu',$role));
            if($key&&($external||preg_match('/consultor[a]? de ventas?\b/iu',$role)))
                $team[$key]=['name'=>$person['nombre'].($external?' · externo':'')];
        }
        $end=$month?:($cut?:12);
        $period=$month?[$month]:range(1,$end);
        foreach($sources['plans']['presupuestos']??[] as $p){
            $key=(int)$p['id_empleado'];
            if($p['area']!=='Ventas'||(int)$p['year']!==$year||($id&&$key!==$id)||!in_array((int)$p['month'],$period,true))continue;
            $code=(int)$p['id_tipo'];
            if($code===57&&(int)$p['month']!==$end)continue;
            $value=$p[$p['tipo_valor']==='valor'?'amount':'cantidad']??null;
            if(is_numeric($value))$targets[$code][$key.'-'.$p['month']]=(float)$value;
        }
        foreach(self::METRICS as $code=>$label){
            $values=[];
            foreach($sources[$code]['items']??[] as $item){
                $n=(int)$item['month'];
                if($n<=$cut&&in_array($n,$period,true)&&is_numeric($item['ejecutado']??null))$values[$n]=(float)$item['ejecutado'];
            }
            $goal=array_sum($targets[$code]??[])?:null;
            $actual=count($values)===count($period)?array_sum($values):null;
            $format=static fn($v)=>$v===null?'Pendiente':($code===26?'$ ':'').number_format($v,0,',','.');
            $rows[]=[match($code){25=>'Negocios',26=>'Valor de ventas (COP)',32=>'Tareas de colocación',default=>$label},
                $format($goal),$format($actual),$goal&&$actual!==null?number_format(100*$actual/$goal,1,',','.').' %':'—',
                $goal&&$actual!==null?$format(max(0,$goal-$actual)):'—'];
        }
        if(!empty($targets[57])){
            $rates=array_unique($targets[57]);
            $rows[]=['Efectividad de precaptación al corte',count($rates)===1?reset($rates).' %':'Ver por consultor','Pendiente','—','—'];
        }
        $caption=($month?AdvisorReview::MONTHS[$month]:($cut?'Enero a '.mb_strtolower(AdvisorReview::MONTHS[$cut]):'Plan anual')).' '.$year;
        return compact('team','rows','caption');
    }
}
