<?php
declare(strict_types=1);
namespace App\Services;

/** Captaciones nuevas por fecha de publicación, agrupadas por procedencia declarada. */
final class MarketOrigins
{
    private const MODES=['rent'=>'Arriendo','mixed'=>'Arriendo/Venta','sale'=>'Venta'];

    public static function queries(int $year,int $month,int $cut,int $advisor=0):array
    {
        if(!$cut||$month>$cut)return [];
        $queries=[];
        foreach(self::MODES as $mode=>$label){
            $base=['route'=>'reportes/captaciones','categoria'=>$label,'tipo_captacion'=>'Nueva',
                'month_from'=>$month?:1,'month_to'=>$month?:$cut];
            if($advisor)$base['id_empleado']=$advisor;
            $queries["new_$mode"]=$base+['year'=>$year];
            $queries["prior_$mode"]=$base+['year'=>$year-1];
            $queries["state_$mode"]=$base+['year'=>$year,'estado'=>$mode==='sale'?'Vendido':'Arrendado'];
        }
        $queries['sold_mixed']=['estado'=>'Vendido']+$queries['new_mixed'];
        return $queries;
    }

    // El año de ejecución y el año de publicación corresponden a universos distintos.
    public static function comparison(array $source,int $month,int $cut,int $year):array
    {
        $result=['groups'=>self::build($source,$month,$cut),'deals'=>[]];
        $closed=$source['deals']??[];
        foreach($closed['lineas']??[] as $line){
            $key=strtolower($line['linea']??'');
            if(!in_array($key,['arriendo','venta'],true))continue;
            $list=$closed['negocios']??$line['negocios']??[];
            if(!isset($closed['negocios'])&&!isset($line['negocios'])&&($line['total']['negocios']??null)!==0)continue;
            $line['negocios']=array_filter($list,static fn($d)=>strtolower($d['linea']??$key)===$key);
            $project=MarketClosedDeals::project($line,$key==='venta',$month,$year);
            $count=0;
            foreach($project['rows'] as $row)if($row[6]<=$cut)$count++;
            $result['deals'][$key]=['count'=>$count,'complete'=>$project['complete']&&$count===count($project['rows'])];
        }
        if(isset($source['sales'])){
            $seen=[];
            $sales=SalesHistory322::extract($source['sales'],$year,$cut,$seen);
            if($sales){
                $n=count(array_filter($sales['deals'],static fn($d)=>!$month||(int)substr($d['fecha_ejecucion'],5,2)===$month));
                $result['deals']['venta']=['count'=>$n,'complete'=>$sales['confirmed']===$n,
                    'unsigned'=>$sales['unsigned'],'pending'=>$sales['pending'],'outside'=>$sales['outside'],'confirmed'=>$sales['confirmed']];
            }
        }
        return $result;
    }

    public static function newSources(array $data,string $mode,int $cut,int $month=0):?array
    {
        return self::extract($data,[$mode],'new',$month,$cut);
    }

    private static function extract(array $source,array $modes,string $prefix,int $month,int $cut):?array
    {
        $rows=[];
        foreach($modes as $mode){
            $r=$source[$prefix.'_'.$mode]??[];
            $total=$r['total_year']??null;
            if(!is_numeric($total)||$total<0||($total>0&&empty($r['por_categoria'])))return null;
            $months=$origins=[];
            foreach($r['por_categoria']??[] as $category)
                if($category['categoria']!==self::MODES[$mode])return null;
            foreach($r['por_procedencia_por_mes']??[] as $item){
                $m=(int)$item['month'];
                if($m<1||$m>$cut||($month&&$m!==$month)||!is_numeric($item['total'])||$item['total']<0)return null;
                $key=trim($item['categoria']??'')?:'Sin identificar';
                $months[$key]=($months[$key]??0)+(int)$item['total'];
            }
            foreach($r['por_procedencia']??[] as $item){
                $key=trim($item['categoria']??'')?:'Sin identificar';
                $origins[$key]=($origins[$key]??0)+(int)$item['total'];
            }
            if(array_sum($months)!=(int)$total||$months!=$origins)return null;
            foreach($months as $key=>$quantity)$rows[$key]=($rows[$key]??0)+$quantity;
        }
        return $rows;
    }

    // En el informe individual se exige el mismo ID en la sesión y la consulta.
    public static function scope(array $auth,int $advisor):?int
    {
        $actor=(int)($auth['id_empleado']??0);
        if(empty($auth['ok'])||$actor<1||$advisor<0)return null;
        if(SalesReview::marketing($auth))return $advisor;
        return $advisor===$actor?$actor:null;
    }

    private static function series(array $source,string $mode,string $key,int $month,int $cut,int $id):?array
    {
        $channels=self::extract($source,[$mode],$key,$month,$cut);
        if($channels===null)return null;
        $people=$names=[];
        foreach($source[$key.'_'.$mode]['por_funcionario']??[] as $person){
            $employee=(int)($person['func_id']??0);
            if($id&&(string)($person['func_id']??'')!==(string)$id)return null;
            if(!is_numeric($person['total']??null)||$person['total']<0)return null;
            if($employee&&isset($people[$employee]))return null;
            $people[$employee]=($people[$employee]??0)+(int)$person['total'];
            $names[$employee]=$employee?trim($person['funcionario']??''):'Sin asignar';
        }
        if(array_sum($people)!==array_sum($channels)){
            if($id)return null;
            $people=null;
        }
        return compact('channels','people','names');
    }

    private static function rows(array $new,?array $prior,?array $rent,?array $sale):array
    {
        arsort($new);
        $items=[];
        foreach($new+($prior??[]) as $key=>$_){
            $items[$key]=[$new[$key]??0,$prior===null?null:($prior[$key]??0),
                $rent===null?null:($rent[$key]??0),$sale===null?null:($sale[$key]??0)];
        }
        return $items;
    }

    public static function build(array $source,int $month,int $cut,int $id=0):array
    {
        $groups=[];
        foreach(self::MODES as $mode=>$name){
            $read=static fn($key)=>self::series($source,$mode,$key,$month,$cut,$id);
            $new=$read('new');
            if(!$new)continue;
            $prior=$read('prior');
            $rent=$mode==='sale'?null:$read('state');
            $sale=$mode==='rent'?null:$read($mode==='mixed'?'sold':'state');
            foreach(['channels','people'] as $field){
                if($new[$field]===null)continue;
                foreach(($rent[$field]??[])+($sale[$field]??[]) as $key=>$_){
                    if(($rent[$field][$key]??0)+($sale[$field][$key]??0)>($new[$field][$key]??0)){
                        $rent=$sale=null;
                        break 2;
                    }
                }
            }
            $rows=static fn($field)=>self::rows($new[$field],$prior[$field]??null,$rent[$field]??null,$sale[$field]??null);
            $sum=static fn($s)=>$s===null?null:array_sum($s['channels']);
            $groups[$mode]=['label'=>$name,'totals'=>[$sum($new),$sum($prior),$sum($rent),$sum($sale)],
                'items'=>$rows('channels'),'staff'=>!$id&&$new['people']!==null?$rows('people'):null,
                'names'=>$new['names']+($prior['names']??[])];
        }
        return $groups;
    }
}
