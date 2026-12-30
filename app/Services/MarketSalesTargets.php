<?php
declare(strict_types=1);
namespace App\Services;

final class MarketSalesTargets
{
    private const PILOT=['ownerShare'=>40,'ownerRate'=>70,'offerRate'=>25];
    public static function load(int $year,array $params,?array $budgets=null):array
    {
        $prior=$year-1;
        $cut=StrategicObjectivesService::closedMonth($prior);
        if($budgets===null){
            $raw=AdvisorReview::readSeries(['plan'=>['route'=>'presupuestos/list','year'=>$year,'sin_cache'=>1]]);
            $budgets=$raw['plan']['presupuestos']??throw new \RuntimeException();
        }
        $plans=self::plans($budgets,$year);
        if(!$plans)return [];
        $quota=self::rentalQuota($budgets,$year);
        $queries=[];
        if($cut){
            foreach(['sale'=>'Valores de negocios','stock'=>'Captaciones'] as $key=>$type)
                $queries[$key]=['route'=>'ejecucion/mensual','year'=>$prior,'area'=>'Ventas','categoria'=>'Venta',
                    'tipo'=>$type,'tipo_valor'=>$key==='sale'?'valor':'cantidad','incluir_detalle'=>1];
            foreach($plans as $id=>$plan)$queries[$id]=['route'=>'reportes/tickets','year'=>$prior,'tema'=>'Venta',
                'month_from'=>1,'month_to'=>$cut,'id_empleado'=>$id];
        }
        $history=$queries?AdvisorReview::readSeries($queries):[];
        $references=[];
        foreach(array_keys($plans) as $id)$references[$id]=self::reference($history,$id,$cut);
        $references=self::allianceReferences($references);
        foreach($plans as $id=>&$plan){
            foreach($plan['budget'] as $n=>$amount){
                if($amount>0&&!isset(SalesReview::EXTERNAL[$id])&&isset($quota[$n]['value']))
                    $plan['quota'][$n]=$quota[$n]['value'];
            }
            $ref=$references[$id];
            $edit=$params[$id]??[];
            $number=static fn($v,$default,$max,$min=0)=>is_numeric($v)&&$v>=$min&&$v<=$max?(float)$v:$default;
            $price=$number($edit['price']??null,$ref['price']??$ref['teamPrice']??null,1e13,1);
            $share=$number($edit['share']??null,$ref['share']??$ref['teamShare']??null,100);
            $buyers=$number($edit['buyers']??null,2,100,0.01);
            $rotation=$number($edit['rotation']??null,10,100,0.01);
            $inventory=(int)$number($edit['inventory']??null,0,100000);
            $strict=($edit['strict']??'')==='1';
            foreach(self::PILOT as $key=>$default)
                $plan[$key]=$number($edit[$key]??null,$default,100,$key==='ownerShare'?0:0.01);
            $plan+=compact('ref','price','share','buyers','rotation','inventory','strict','cut');
            $plan['rows']=self::calculate($plan);
        }
        unset($plan);
        return $plans;
    }

    /** Referencia provisional para alianzas con presupuesto, sin imputarles resultados del equipo. */
    public static function allianceReferences(array $references):array
    {
        $sales=$value=$tickets=0;
        $channels=array_fill(0,count(AdvisorReview::CHANNELS),0);
        foreach($references as $id=>$ref){
            if(isset(SalesReview::EXTERNAL[$id]))continue;
            $sales+=$ref['sales'];
            $value+=$ref['price']*$ref['sales'];
            if($ref['share']===null)continue;
            $tickets+=$ref['all'];
            foreach($ref['channels'] as $i=>$n)$channels[$i]+=$n;
        }
        foreach(array_intersect_key($references,SalesReview::EXTERNAL) as $id=>$ref){
            if(!$ref['price']&&$sales)$references[$id]['teamPrice']=round($value/$sales);
            if(!$ref['all']&&$tickets&&array_sum($channels)){
                $references[$id]['teamShare']=round(100*array_sum($channels)/$tickets,4);
                $references[$id]['teamChannels']=$channels;
            }
        }
        return $references;
    }

    public static function plans(array $data,int $year):array
    {
        $plans=[];
        foreach($data as $r){
            $id=(int)($r['id_empleado']??0);
            $month=(int)($r['month']??0);
            if($id<=0||$month<1||$month>12||(int)$r['year']!==$year||$r['area']!=='Ventas'
                ||(int)$r['id_tipo']!==26||$r['tipo_valor']!=='valor')continue;
            $value=$r['amount']??$r['value']??null;
            if(!is_numeric($value)||$value<0||isset($plans[$id]['budget'][$month]))throw new \RuntimeException();
            $plans[$id]['name']=$r['nombre_funcionario']??"Asesor $id";
            $plans[$id]['budget'][$month]=(int)round((float)$value);
        }
        foreach($data as $r){
            $id=(int)($r['id_empleado']??0);
            $month=(int)($r['month']??0);
            $key=match((int)($r['id_tipo']??0)){19=>'pre',21=>'captureGoal',25=>'closeGoal',57=>'taskRate',default=>null};
            if(!$key||!isset($plans[$id])||(int)$r['year']!==$year||$r['area']!=='Ventas'||$r['tipo_valor']!=='cantidad'||$month<1||$month>12)continue;
            $value=$r['cantidad']??$r['value']??null;
            if(!is_numeric($value)||$value<0||isset($plans[$id][$key][$month]))throw new \RuntimeException();
            $plans[$id][$key][$month]=(float)$value;
        }
        ksort($plans);
        return array_filter($plans,static fn($p)=>array_sum($p['budget'])>0);
    }

    public static function rentalQuota(array $data,int $year):array
    {
        if($year<2027)return [];
        $groups=$out=[];
        foreach($data as $r){
            if((int)($r['year']??0)!==$year||(int)($r['id_area']??0)!==1||(int)$r['id_tipo']!==5||$r['tipo_valor']!=='cantidad')continue;
            $n=(int)$r['month'];
            $id=(int)$r['id_empleado'];
            $v=$r['cantidad']??$r['value']??null;
            if($n<1||$n>12||$id<=0||!is_numeric($v)||$v<=0)continue;
            if(isset($groups[$n][$id]))throw new \RuntimeException('Cuota duplicada');
            $groups[$n][$id]=(float)$v;
        }
        foreach($groups as $n=>$values){
            $out[$n]=['people'=>count($values),'value'=>count(array_unique($values))===1?reset($values):null];
        }
        return $out;
    }

    public static function totals(array $plans,int $month):array
    {
        $totals=[];
        foreach(['budget','sales','marketing','captures','pre','captureGoal','captureReference','closeGoal','owners','attributed','offers','digitalOffers'] as $key){
            $values=[];
            foreach($plans as $plan){
                foreach($plan['rows'] as $n=>$row){
                    if($month&&$month!==$n)continue;
                    $values[]=$row[$key]??$plan[$key][$n]??null;
                }
            }
            $totals[$key]=!$values||in_array(null,$values,true)?null:array_sum($values);
        }
        return $totals;
    }

    public static function reference(array $history,int $id,int $cut):array
    {
        $values=$properties=[];
        foreach(['sale','stock'] as $key)foreach($history[$key]['items']??[] as $month){
            if((int)$month['month']>$cut)continue;
            foreach($month['detalle']??[] as $row){
                if((int)$row['id_empleado']!==$id||empty($row['_ID']))continue;
                if($key==='sale'&&($row['precio_venta']??0)>0)$values[$row['_ID']]=(float)$row['precio_venta'];
                if($key==='stock')$properties[$row['_ID']]=$row['estado']??'';
            }
        }
        $tickets=$history[$id]??[];
        $all=(int)($tickets['total_year']??0);
        $digital=$total=0;
        $channels=array_fill(0,count(AdvisorReview::CHANNELS),0);
        foreach($tickets['por_medio']??[] as $row){
            $total+=(int)$row['total'];
            $channel=MarketChannelPlan::channel($row['categoria']);
            if($channel!==null){
                $channels[$channel]+=(int)$row['total'];
                $digital+=(int)$row['total'];
            }
        }
        $personal=count($tickets['por_funcionario']??[])===1&&(int)$tickets['por_funcionario'][0]['id_empleado']===$id;
        $share=$all>0&&$personal&&$all===$total?round(100*$digital/$all,4):null;
        $sales=count($values);
        $price=$sales?round(array_sum($values)/$sales):null;
        $stock=count($properties);
        $sold=count(array_filter($properties,static fn($s)=>$s==='Vendido'));
        return compact('all','digital','share','sales','price','stock','sold','channels');
    }

    /** Reparte primero el año y luego el saldo de cada canal sin volver a redondear el total. */
    public static function portals(array $plans,int $month):array
    {
        $zero=array_fill(0,count(AdvisorReview::CHANNELS),0);
        $out=['marketing'=>$zero,'digitalOffers'=>$zero,'history'=>$zero];
        $included=0;
        foreach($plans as $plan){
            if($month&&!isset($plan['rows'][$month]))continue;
            $weights=$plan['ref']['teamChannels']??$plan['ref']['channels']??[];
            if((!isset($plan['ref']['share'])&&!isset($plan['ref']['teamShare']))||!array_sum($weights))return [];
            $included++;
            if(!isset($plan['ref']['teamChannels']))foreach($weights as $i=>$v)$out['history'][$i]+=$v;
            foreach(['marketing','digitalOffers'] as $key){
                $series=array_column($plan['rows'],$key);
                if(in_array(null,$series,true))return [];
                $balance=AdvisorReview::spread(array_sum($series),$weights);
                foreach($plan['rows'] as $m=>$row){
                    foreach(AdvisorReview::spread($row[$key],$balance) as $i=>$v){
                        $balance[$i]-=$v;
                        if(!$month||$m===$month)$out[$key][$i]+=$v;
                    }
                }
            }
        }
        return $included?$out:[];
    }

    public static function calculate(array $p):array
    {
        $p+=self::PILOT;
        $previous=['owners'=>0,'attributed'=>0,'offers'=>0,'digitalOffers'=>0];
        $rows=[];
        $sum=$closed=$demand=$marketing=$captures=0;
        $captureBase=$salesBase=0;
        foreach(range(1,12) as $m){
            if(!isset($p['budget'][$m]))continue;
            $budget=$p['budget'][$m];
            $sum+=$budget;
            $row=['budget'=>$budget,'sum'=>$sum,'sales'=>null,'buyers'=>null,'marketing'=>null,'captures'=>null];
            if($p['price']>0){
                $row['sales']=$p['strict']?(int)ceil($budget/$p['price']):(int)ceil($sum/$p['price'])-$closed;
                $closed+=$row['sales'];
                $needed=(int)ceil($closed*100/$p['buyers']);
                $row['buyers']=$needed-$demand;
                $demand=$needed;
                if($p['share']!==null){
                    $part=(int)ceil($needed*$p['share']/100);
                    $row['marketing']=$part-$marketing;
                    $marketing=$part;
                }
                $net=max(0,(int)ceil($closed*100/$p['rotation'])-$p['inventory']);
                $row['captures']=$net-$captures;
                $captures=$net;
            }
            $row['captureReference']=$p['captureGoal'][$m]??$p['quota'][$m]??null;
            $goalCaptures=$row['captureReference']??$row['captures'];
            $goalSales=$p['closeGoal'][$m]??$row['sales'];
            $captureBase+=$goalCaptures??0;
            $salesBase+=$goalSales??0;
            $attributed=$goalCaptures===null?null:(int)ceil($captureBase*$p['ownerShare']/100);
            $owners=$attributed===null?null:(int)ceil($attributed*100/$p['ownerRate']);
            $offers=$goalSales===null?null:(int)ceil($salesBase*100/$p['offerRate']);
            $digitalOffers=$offers===null||$p['share']===null?null:(int)ceil($offers*$p['share']/100);
            foreach(compact('owners','attributed','offers','digitalOffers') as $key=>$total){
                $row[$key]=$total===null?null:$total-$previous[$key];
                if($total!==null)$previous[$key]=$total;
            }
            $rows[$m]=$row;
        }
        return $rows;
    }
}
