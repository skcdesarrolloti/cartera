<?php
declare(strict_types=1);
namespace App\Services;

final class CompanyResults14
{
    public const LABELS=[3=>'Precaptaciones',5=>'Captaciones',7=>'Recaptaciones',9=>'Colocaciones · entregas',
        19=>'Precaptaciones',21=>'Captaciones',23=>'Recaptaciones',25=>'Numero de negocios',26=>'Valores de negocios'];

    public static function load(int $year,int $month,int $cut,array $growth):array
    {
        if(!$cut||$month>$cut)return [];
        $out=[];
        foreach([$year-1,$year] as $y){
            $q=[];
            $reuse=$y===$year&&!empty($growth['budgets']);
            if(!$reuse)$q['plan']=['route'=>'presupuestos/list','year'=>$y,'sin_cache'=>1];
            foreach(self::LABELS as $k=>$label){
                if($reuse&&in_array($k,[3,5,9],true))continue;
                $q[$k]=$k===9?['route'=>'reportes/colocaciones/indicadores','year'=>$y]:
                    ['route'=>'ejecucion/mensual','year'=>$y,'tipo'=>$label,'tipo_valor'=>$k===26?'valor':'cantidad',
                     'area'=>$k<19?'Arrendamientos':'Ventas','categoria'=>$k<19?'Arriendo':'Venta']
                    +($k>=19?['incluir_detalle'=>1]:[]);
            }
            $q['sales']=['route'=>'reportes/negocios/cerrados','linea'=>'venta','year'=>$y,'month_from'=>$month?:1,'month_to'=>$month?:$cut,'incluir_negocios'=>1];
            foreach(MarketOrigins::queries($y,$month,$cut) as $key=>$query){
                if(!str_starts_with($key,'new_'))continue;
                $q[$key]=$query;
                unset($query['tipo_captacion']);
                $q['all_'.$key]=$query;
            }
            $data=[];
            foreach(array_chunk($q,5,true) as $batch)$data+=AdvisorReview::readSeries($batch);
            if($reuse)$data['plan']['presupuestos']=$growth['budgets'];
            $out[$y]=self::build($data,$y,$month,$cut,$reuse?$growth['rows']:[]);
        }
        return $out;
    }

    public static function build(array $data,int $year,int $month,int $cut,array $reuse=[]):array
    {
        $period=$month?[$month]:range(1,$cut);
        $sum=static function(array $series)use($period){
            $total=0;
            foreach($period as $n){
                if(!isset($series[$n]))return null;
                $total+=$series[$n];
            }
            return $total;
        };
        $budgets=$data['plan']['presupuestos']??[];
        $goals=RentalOffer::targets($budgets,0,$year,[3,5,7,9]);
        $people=[];
        foreach($budgets as $r){
            $k=(int)$r['id_tipo'];
            if($k<19||!isset(self::LABELS[$k])||($r['area']??'')!=='Ventas'||(int)$r['year']!==$year)continue;
            if($r['tipo_valor']!==($k===26?'valor':'cantidad'))continue;
            $v=$r[$k===26?'amount':'cantidad']??null;
            $n=(int)$r['month'];
            $id=(int)$r['id_empleado'];
            if(isset($people[$k][$n][$id]))throw new \RuntimeException('Meta de ventas repetida');
            if(is_numeric($v))$people[$k][$n][$id]=(float)$v;
        }
        foreach($people as $k=>$series)foreach($series as $n=>$values)$goals[$n][$k]=array_sum($values);
        $monthly=AdvisorReview::monthlyRows(array_intersect_key($data,[3=>1,5=>1,9=>1]),$year,0,$cut);
        $rows=[];
        foreach(self::LABELS as $k=>$label){
            $plan=$sum(array_map(static fn($r)=>$r[$k]??null,$goals));
            $actual=null;
            if(isset($reuse[$k]))$actual=$reuse[$k]['actual']??null;
            elseif(in_array($k,[3,5,9],true))$actual=$sum(array_map(static fn($r)=>$r[$k]??null,$monthly));
            else{
                $series=[];
                foreach($data[$k]['items']??[] as $item){
                    $n=(int)$item['month'];
                    if(!in_array($n,$period,true)||!is_numeric($item['ejecutado']??null))continue;
                    if(isset($series[$n]))throw new \RuntimeException('Mes repetido');
                    $v=(float)$item['ejecutado'];
                    if(in_array($k,[19,21],true)&&$v>0){
                        $events=$item['detalle']??[];
                        if(count($events)!=$v||count(array_unique(array_column($events,'_ID')))!=$v)continue;
                        $v=count(array_filter($events,static fn($d)=>($d['categoria']??'')==='Venta'));
                    }
                    $series[$n]=$v;
                }
                $actual=$sum($series);
            }
            $rows[$k]=compact('actual','plan');
        }
        $seen=[];
        $sales=SalesHistory322::extract($data['sales']??[],$year,$month?:$cut,$seen);
        $rows['own']=($sales['confirmed']??null)===count($sales['deals']??[])?$sales['confirmed']:null;
        $rows['external']=$sales['outside']??null;
        foreach(['rent'=>'Arriendo','sale'=>'Venta','mixed'=>'Arriendo/Venta'] as $mode=>$category){
            foreach(['new_','all_new_'] as $prefix){
                $report=$data[$prefix.$mode]??[];
                $v=$report['total_year']??null;
                $rows[$prefix.$mode]=is_numeric($v)&&($v==0||array_unique(array_column($report['por_categoria']??[],'categoria'))===[$category])
                    ?(int)$v:null;
            }
            $rows[$mode]=$rows['new_'.$mode];
            $all=$rows['all_new_'.$mode];
            $rows['other_'.$mode]=isset($all,$rows[$mode])&&$all>=$rows[$mode]?$all-$rows[$mode]:null;
            $report=$data['all_new_'.$mode]??[];
            foreach($report['por_tipo_captacion']??$report['por_tipo']??[] as $group){
                $name=mb_strtolower($group['categoria']??$group['tipo_captacion']??'');
                $n=$group['total']??null;
                if(in_array($name,['recaptación','recaptacion','recaptada'],true)&&is_numeric($n)&&(int)$n===$rows['other_'.$mode]){
                    $rows['repeat_'.$mode]=(int)$n;
                    if($mode!=='mixed')$rows[$mode==='rent'?7:23]['actual']??=(int)$n;
                }
            }
        }
        return $rows;
    }
}
