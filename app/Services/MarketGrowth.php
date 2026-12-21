<?php
declare(strict_types=1);
namespace App\Services;

final class MarketGrowth
{
    private const METRICS=[3=>'Precaptaciones',5=>'Captaciones',14=>'Estudios',9=>'Negocios entregados',50=>'Desocupaciones máximas'];
    public const RENTAL_PLAN_2027=[604,107,573,270,270];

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
        unset($reports['plan']);
        return self::build(['goals'=>$goals,'growthSources'=>$reports],$reports[9]??[],$year,$month,$cut);
    }

    private static function scenarios(int $year,array $goals):array
    {
        if($year!==2027)return [];
        $annual=self::sum($goals,5,1,12);
        $base=$annual===null?null:(int)round($annual*351/800);
        $gap=$annual===null?null:$annual-$base;
        $owners=$gap===null?null:(int)ceil($gap*26/15);
        $renters=array_sum(self::RENTAL_PLAN_2027);
        $levels=static fn(?int $n)=>$n===null?[null,null,null]:[intdiv($n*90+99,100),$n,intdiv($n*110+99,100)];
        $ownerHelp=$annual===null?'Falta el presupuesto de captaciones de los doce meses.':
            "El presupuesto anual es de $annual captaciones. Si se repite la proporción de enero a noviembre de 2026 (351 de 800 presupuestadas), estimamos $base captaciones de base. Quedarían $gap por cubrir. En la muestra de tres consultores, 15 de 26 tareas de captación tuvieron vínculo registrado (57,69 %). Usamos esa proporción como supuesto. $gap × 26 ÷ 15, redondeado hacia arriba, da $owners oportunidades. La muestra es pequeña y puede incluir gestiones de Mercadeo. Falta verificar el aporte adicional real.";
        $parts=implode(' + ',self::RENTAL_PLAN_2027);
        return [
            'Propietarios'=>['levels'=>$levels($owners),'help'=>$ownerHelp],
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
        return ['rows'=>$rows,'scenarios'=>self::scenarios($year,$goals)];
    }
}
