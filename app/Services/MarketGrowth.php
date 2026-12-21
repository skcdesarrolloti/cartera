<?php
declare(strict_types=1);
namespace App\Services;

final class MarketGrowth
{
    private const METRICS=[3=>'Precaptaciones',5=>'Captaciones',14=>'Estudios',9=>'Negocios entregados',50=>'Desocupaciones máximas'];
    public const RENTAL_PLAN_2027=[604,107,573,270,270];

    public static function weekFor(int $year,int $month,string $today):string
    {
        $first=sprintf('%04d-%02d-01',$year,$month?:1);
        $last=$month?(new \DateTimeImmutable($first))->format('Y-m-t'):"$year-12-31";
        $start=PropertyNeeds::week(max($first,min($today,$last)));
        if($today<$first&&$start<$first)return date('Y-m-d',strtotime($start.' +7 days'));
        if($today>$last&&date('Y-m-d',strtotime($start.' +6 days'))>$last)
            return date('Y-m-d',strtotime($start.' -7 days'));
        return $start;
    }

    public static function dashboard(array $growth,array $owners,array $actual,array $model,array $traffic,int $month,int $cut):array
    {
        $list=[];
        $closed=$cut>0&&$month<=$cut;
        $add=static function($label,$target,$plan,$result,$source,$limit=false)use(&$list,$closed){
            if(!$closed)$plan=$result=null;
            $gap=isset($plan,$result)?max(0,$limit?$result-$plan:$plan-$result):null;
            $list[]=compact('label','target','plan','result','source','limit','gap');
        };
        $period=static function(array $series,int $end)use($month){
            if($month)return $series[$month-1]??null;
            return $end&&count($series)>=$end?array_sum(array_slice($series,0,$end)):null;
        };
        $volume=[];
        foreach($owners['plans'][1]??[] as $series)
            foreach($series as $n=>$v)$volume[$n-1]=($volume[$n-1]??0)+$v;
        $add('Oportunidades de propietarios',$period($volume,12),$period($volume,$cut),$actual['n']??null,'Empresa · proyección');
        $add('Oportunidades calificadas',null,null,$actual['q']??null,'Empresa · criterio provisional');
        $metrics=$growth['rows']??[];
        foreach([3,5,14,9,50] as $code){
            if($code===14){
                $rent=$model['months']??[];
                $tasks=null;
                if(!empty($traffic['tasks'])&&count($traffic['tasks'])===count(AdvisorReview::CHANNELS)){
                    $values=array_map(static fn($v)=>$period($v,$cut),$traffic['tasks']);
                    if(!in_array(null,$values,true))$tasks=array_sum($values);
                }
                $add('Tareas de arrendatarios',$period($rent,12),$period($rent,$cut),$tasks,'Cinco canales · proyección');
            }
            $row=$metrics[$code]??[];
            $add(self::METRICS[$code],$row['target']??null,$row['plan']??null,$row['actual']??null,'Empresa · presupuesto',$code===50);
            if($code===5)$add('Tareas con publicación',null,null,$actual['pub']??null,'Empresa · por creación de tarea');
        }
        return $list;
    }

    public static function load(int $year,int $month,int $cut):array
    {
        $queries=['plan'=>['route'=>'presupuestos/list','year'=>$year,'sin_cache'=>1]];
        if($cut&&$month<=$cut){
            foreach([3=>'Precaptaciones',5=>'Captaciones'] as $id=>$label)
                $queries[$id]=['route'=>'ejecucion/mensual','year'=>$year,'area'=>'Arrendamientos','categoria'=>'Arriendo','tipo'=>$label,'tipo_valor'=>'cantidad'];
            $queries[14]=['route'=>'reportes/estudios-aseguradoras','year'=>$year];
            $queries[9]=['route'=>'reportes/colocaciones/indicadores','year'=>$year];
            $queries['exits']=['route'=>'reportes/contratos/desocupaciones','year'=>$year];
        }
        $reports=AdvisorReview::readSeries($queries);
        $goals=RentalOffer::targets($reports['plan']['presupuestos']??[],0,$year,array_keys(self::METRICS));
        if(!$goals)throw new \RuntimeException('Presupuesto pendiente');
        $reportsPlan=$reports['plan']['presupuestos'];
        unset($reports['plan']);
        return self::build(['goals'=>$goals,'growthSources'=>$reports],$reports[9]??[],$year,$month,$cut)
            +['budgets'=>$reportsPlan,'trafficRows'=>$reports[9]['embudo_medio']??[]];
    }

    private static function scenarios(int $year):array
    {
        if($year!==2027)return [];
        $renters=array_sum(self::RENTAL_PLAN_2027);
        $levels=static fn(?int $n)=>$n===null?[null,null,null]:[intdiv($n*90+99,100),$n,intdiv($n*110+99,100)];
        $parts=implode(' + ',self::RENTAL_PLAN_2027);
        return [
            'Arrendatarios'=>['levels'=>$levels($renters),'help'=>"El plan de Mercadeo de 2027 asigna cinco cupos de consultor. Sus tareas previstas suman $parts = $renters. Son tareas de arriendo previstas para Mercadeo dentro del plan comercial. Falta conciliar las búsquedas únicas y el origen real con la API."]
        ];
    }

    private static function sum(array $rows,int $key,int $from,int $to):?int
    {
        if($from>$to)return null;
        $total=0;
        for($n=$from;$n<=$to;$n++){
            if(!isset($rows[$n][$key]))return null;
            $total+=$rows[$n][$key];
        }
        return $total;
    }

    public static function build(array $offer,array $placements,int $year,int $month,int $cut):array
    {
        $goals=$offer['goals']??[];
        $results=$offer['results']??[];
        $sources=$offer['growthSources']??[];
        foreach([14,'exits'] as $k)
            if((int)($sources[$k]['year']??$year)!==$year)unset($sources[$k]);
        $monthly=AdvisorReview::monthlyRows([9=>$placements]+$sources,$year,0,$cut);
        foreach($monthly as $n=>$row){
            foreach([3=>3,5=>5,14=>'total',9=>9,50=>50] as $key=>$field)
                if(isset($row[$field]))$results[$n][$key]=$row[$field];
        }
        $end=$month?:$cut;
        $rows=[];
        foreach(self::METRICS as $key=>$label){
            $target=self::sum($goals,$key,$month?:1,$month?:12);
            $plan=self::sum($goals,$key,$month?:1,$end);
            $actual=$end<=$cut?self::sum($results,$key,$month?:1,$end):null;
            $gap=$actual===null||$plan===null?null:($key===50?$plan-$actual:$actual-$plan);
            $rows[$key]=compact('label','target','plan','actual','gap');
        }
        return ['rows'=>$rows,'scenarios'=>self::scenarios($year)];
    }
}
