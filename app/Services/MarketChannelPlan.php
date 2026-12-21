<?php
declare(strict_types=1);
namespace App\Services;

final class MarketChannelPlan
{
    private static function channel(string $name):?int
    {
        return match(str_replace([' ','í'],['','i'],mb_strtolower(trim($name)))){
            'fincaraiz'=>0,'sitioweb'=>1,'ciencuadras'=>2,'proppit'=>3,
            'mercadolibre','publicidad','facebook','mitula','instagram','googleads'=>4,default=>null
        };
    }

    public static function traffic(array $rows,int $year,int $cut):array
    {
        $zero=array_fill(0,5,array_fill(0,$cut,0));
        $tasks=$wins=$studies=$zero;
        $by=$seen=[];
        foreach($rows as $row){
            $m=(int)$row['month'];
            if((int)$row['year']!==$year||$m<1||$m>$cut)continue;
            $seen[$m]=true;
            $c=self::channel($row['medio']??'');
            if($c===null)continue;
            $id=(int)($row['funcionario_id']??0);
            foreach(['tareas','colocadas','con_estudio'] as $field)
                if(!is_numeric($row[$field]??null)||$row[$field]<0)throw new \RuntimeException('Serie incompleta');
            $tasks[$c][$m-1]+=(int)$row['tareas'];
            $wins[$c][$m-1]+=(int)$row['colocadas'];
            $studies[$c][$m-1]+=(int)$row['con_estudio'];
            $by[$id][$c]=($by[$id][$c]??0)+(int)$row['tareas'];
        }
        if(!$cut||count($seen)!==$cut)return [];
        return compact('tasks','wins','studies','by','cut');
    }

    public static function baseline(array $traffic,array $reports,int $year):array
    {
        $cut=$traffic['cut']??0;
        if(!$cut||$cut<11)return [];
        $counts=[];
        foreach(($cut===12?['prior'=>1]:['prior'=>1,'open'=>-1]) as $key=>$sign){
            $report=$reports[$key]??[];
            if(!$report||!isset($report['por_funcionario'])||(int)($report['year']??$year)!==$year)return [];
            foreach($report['por_funcionario'] as $r){
                $id=(int)$r['id_empleado'];
                $counts[$id]=($counts[$id]??0)+$sign*(int)$r['total'];
            }
        }
        $ratios=[];$weights=array_fill(0,5,0);
        foreach($counts as $id=>$count){
            $channels=$traffic['by'][$id]??[];
            if(!$id||$count<=0||!array_sum($channels))continue;
            $ratios[$id]=[array_sum($channels),$count];
            foreach($channels as $c=>$v)$weights[$c]+=$v;
        }
        unset($traffic['by']);
        return $ratios?$traffic+compact('ratios','weights'):[];
    }

    public static function calculate(int $year,array $budgets,array $base,array $ads):array
    {
        if(!$base||!array_sum($base['weights']))return [];
        $targets=[];$months=array_fill(0,12,0);
        foreach($budgets as $row){
            $id=(int)$row['id_empleado'];$m=(int)$row['month'];
            if((int)$row['year']!==$year||(int)$row['id_area']!==1||(int)$row['id_tipo']!==14||$row['tipo_valor']!=='cantidad'||$id<1)continue;
            if(!is_numeric($row['cantidad'])||$row['cantidad']<0||isset($targets[$id][$m])||$m<1||$m>12)return [];
            $targets[$id][$m]=(int)$row['cantidad'];
        }
        ksort($targets);
        $pool=[array_sum(array_column($base['ratios'],0)),array_sum(array_column($base['ratios'],1))];
        $parts=[];
        foreach($targets as $id=>$series){
            if(count($series)!==12)return [];
            ksort($series);
            $goal=array_sum($series);
            if(!$goal)continue;
            [$n,$d]=$base['ratios'][$id]??$pool;
            if(!$d)return [];
            $qty=(int)ceil($goal*$n/$d);
            $parts[]=[$goal,$n,$d,$qty,isset($base['ratios'][$id])?'Individual':'Equipo'];
            foreach(AdvisorReview::spread($qty,array_values($series)) as $i=>$v)$months[$i]+=$v;
        }
        if(!$parts)return [];
        $left=AdvisorReview::spread(array_sum($months),$base['weights']);
        $plan=array_fill(0,5,[]);
        foreach($months as $qty){
            foreach(AdvisorReview::spread($qty,$left) as $c=>$n){
                $plan[$c][]=$n;
                $left[$c]-=$n;
            }
        }
        $cost=$ads['by']??[];
        return compact('year','base','parts','plan','months','cost')+[
            'version'=>1,'budgetId'=>$ads['id']??null,'payments'=>$ads['months']??[],
            'annual'=>$ads['annual']??null,'targets'=>array_values(array_map('array_values',$targets))];
    }

    public static function load(int $year,int $cut,array $budgets,array $ads):array
    {
        $prior=$year-1;
        $end=StrategicObjectivesService::closedMonth($prior);
        $queries=[];
        if($cut||$year>2027)$queries[9]=['route'=>'reportes/colocaciones/indicadores'];
        if($year>2027&&$end>=11){
            $queries['prior']=['route'=>'reportes/estudios-aseguradoras','year'=>$prior];
            if($end===11)$queries['open']=$queries['prior']+['month'=>12];
        }
        $reports=$queries?AdvisorReview::readSeries($queries):[];
        $rows=$reports[9]['embudo_medio']??[];
        $base=$year===2027?json_decode(file_get_contents(__DIR__.'/market_baseline_2027.json'),true,512,JSON_THROW_ON_ERROR):
            self::baseline(self::traffic($rows,$prior,$end),$reports,$prior);
        $actual=$cut?self::traffic($rows,$year,$cut):[];
        unset($actual['by']);
        return [self::calculate($year,$budgets,$base,$ads),$actual];
    }
}
