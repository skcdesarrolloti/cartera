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

    private const EXTRA=[
        57=>'Efectividad de precaptación',22=>'Actualizaciones',27=>'Avisos nuevos',
        23=>'Recaptaciones',31=>'Tareas de captación'
    ];

    public static function marketing(array $auth):bool
    {
        return DemandJourney::manager($auth)||preg_match('/\b(mercadeo|marketing|promoci[oó]n y colocaci[oó]n)\b/iu',$auth['cargo']??'')===1;
    }

    public static function personalLine(array $auth):?string
    {
        if(self::marketing($auth))return null;
        return isset(self::EXTERNAL[(int)($auth['id_empleado']??0)])||preg_match('/\bventas?\b/iu',$auth['cargo']??'')?'venta':'arriendo';
    }

    public static function load(int $year,int $month,int $id):array
    {
        $cut=StrategicObjectivesService::closedMonth($year);
        $queries=['staff'=>['route'=>'funcionarios/list'],'plans'=>['route'=>'presupuestos/list','year'=>$year,'sin_cache'=>1]];
        if($id)foreach(['sale'=>'Venta','mixed'=>'Arriendo/Venta'] as $key=>$category)
            $queries[$key]=['route'=>'reportes/oferta','year'=>$year,'id_empleado'=>$id,'categoria'=>$category];
        if($cut){
            $queries['tickets']=['route'=>'reportes/tickets','year'=>$year,'tema'=>'Venta','month_from'=>1,'month_to'=>$cut];
            if($month<=$cut)foreach(self::METRICS as $code=>$label){
                // Las consultas por funcionario pueden contener movimientos de otros asesores.
                if(in_array($code,[20,29,32],true))continue;
                $queries[$code]=['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>$label,'tipo_valor'=>$code===26?'valor':'cantidad',
                    'area'=>'Ventas','categoria'=>'Venta','incluir_detalle'=>1];
            }
        }
        if($cut&&$month&&$month<=$cut)$queries['monthTickets']=['route'=>'reportes/tickets','year'=>$year,'tema'=>'Venta','month'=>$month];
        $sources=[];
        foreach(ReportesApi::many($queries) as $key=>[$body,$http]){
            $response=json_decode((string)$body,true);
            if($http===200&&ReportesApi::valid($response))$sources[$key]=$response;
        }
        return self::build($sources,$year,$month,$cut,$id);
    }

    public static function roster(array $staff,array $history=[]):array
    {
        $team=[];
        foreach($staff as $person){
            $key=(int)$person['id_empleado'];
            $role=$person['nombre_cargo']??'';
            $external=isset(self::EXTERNAL[$key])||(isset($history[$key])&&preg_match('/consultor[ií]a comercial/iu',$role));
            if($key&&($external||preg_match('/consultor[a]? de ventas?\b/iu',$role)))
                $team[$key]=['name'=>$person['nombre'].($external?' · externo':'')];
        }
        return $team;
    }

    public static function build(array $sources,int $year,int $month,int $cut,int $id):array
    {
        $team=$history=$rows=[];
        foreach($sources['tickets']['por_funcionario']??[] as $person){
            $history[(int)($person['id_empleado']??0)]=true;
        }
        $team=self::roster($sources['staff']['funcionarios']??[],$history);
        $end=$month?:($cut?:12);
        $period=$month?[$month]:range(1,$end);
        $available=is_array($sources['plans']['presupuestos']??null);
        $monthly=$assigned=$missing=$schedule=[];
        $labels=[25=>'Negocios',26=>'Valor de ventas (COP)',32=>'Tareas de colocación']+self::METRICS+self::EXTRA;
        foreach($sources['plans']['presupuestos']??[] as $p){
            $key=(int)$p['id_empleado'];
            $n=(int)$p['month'];
            $code=(int)$p['id_tipo'];
            if($p['area']!=='Ventas'||(int)$p['year']!==$year||($id&&$key!==$id)||$n<1||$n>12||!isset($labels[$code]))continue;
            $value=$p[$p['tipo_valor']==='valor'?'amount':'cantidad']??null;
            if(is_numeric($value))$monthly[$code][$n][$key]=(float)$value;
        }
        foreach(self::METRICS+self::EXTRA as $code=>$label){
            $format=static fn($v)=>$v===null?'Pendiente':($code===26?'$ ':'').number_format($v,0,',','.').($code===57?' %':'');
            $goals=[];
            foreach($monthly[$code]??[] as $n=>$amounts){
                $goals[$n]=$code===57?(count(array_unique($amounts))===1?reset($amounts):null):array_sum($amounts);
                $schedule[$code][$n]=$goals[$n]===null?'Ver por consultor':$format($goals[$n]);
            }
            $selected=array_intersect_key($goals,array_flip($period));
            $goal=$code===57?($goals[$end]??null):($selected?array_sum($selected):null);
            if($selected)$assigned[$code]=$labels[$code];
            else $missing[$code]=$labels[$code];
            $actual=self::result($sources,$code,$period,$cut,$id,$month);
            $rows[$code]=[$labels[$code],$selected?($code===57&&array_key_exists($end,$selected)&&$goal===null?'Ver por consultor':$format($goal)):($available?'Sin asignar':'Sin conexión'),
                $format($actual),$goal&&$actual!==null?number_format(100*$actual/$goal,1,',','.').' %':'—',
                $goal&&$actual!==null?$format(max(0,$goal-$actual)):'—'];
        }
        $byCode=$rows;
        $rows=array_values($rows);
        $caption=($month?AdvisorReview::MONTHS[$month]:($cut?'Enero a '.mb_strtolower(AdvisorReview::MONTHS[$cut]):'Plan anual')).' '.$year;
        $portfolio=[];
        if($id){
            foreach($sources['sale']['inventario_actual']??[] as $stock){
                if((int)$stock['id_funcionario']!==$id)continue;
                $portfolio['sale']=(int)$stock['venta'];
                $portfolio['missing']=max(0,$portfolio['sale']-(int)$stock['venta_n']);
            }
            foreach(['sale','mixed'] as $key){
                $totals=$sources[$key]['por_tipo_negocio_historico']??[];
                if(count($totals)!==1||($key==='sale'&&(int)$totals[0]['total']!==($portfolio['sale']??null)))continue;
                $zones=$sources[$key]['por_barrio_historico']??[];
                if(array_sum(array_column($zones,'total'))!==(int)$totals[0]['total'])continue;
                $portfolio[$key.'Zones']=array_slice($zones,0,4);
            }
        }
        return compact('portfolio','team','rows','caption','available','assigned','missing','schedule','byCode','labels','end','cut');
    }

    private static function result(array $sources,int $code,array $period,int $cut,int $id,int $month):?float
    {
        if(max($period)>$cut)return null;
        if($code===32){
            $report=$sources[$month?'monthTickets':'tickets']??[];
            if(($report['filters']['tema']??'')!=='Venta'||empty($report['por_funcionario']))return null;
            $count=0;
            foreach($report['por_funcionario'] as $person){
                if(!$id||(int)($person['id_empleado']??0)===$id)$count+=(int)$person['total'];
            }
            return $count;
        }
        $values=[];
        foreach($sources[$code]['items']??[] as $item){
            $n=(int)$item['month'];
            if(!in_array($n,$period,true)||!is_numeric($item['ejecutado']??null))continue;
            $total=(float)$item['ejecutado'];
            if(array_key_exists('detalle',$item)){
                $sum=$totalForPerson=0;
                $seen=[];
                foreach($item['detalle']??[] as $event){
                    if(!isset($event['_ID'],$event['id_empleado'])||isset($seen[$event['_ID']]))return null;
                    $seen[$event['_ID']]=true;
                    $amount=$code===26?($event['precio_venta']??null):1;
                    if(!is_numeric($amount))return null;
                    $sum+=$amount;
                    if(in_array($code,[19,21],true)&&($event['categoria']??'')!=='Venta')continue;
                    if(!$id||(int)$event['id_empleado']===$id)$totalForPerson+=$amount;
                }
                if(abs($sum-$total)>.005)return null;
                $total=$totalForPerson;
            }elseif($total&&($id||$code===19))return null;
            $values[$n]=$total;
        }
        return count($values)===count($period)?array_sum($values):null;
    }
}
