<?php
declare(strict_types=1);
namespace App\Services;

final class Returns14
{
    public static function load(int $plan,?int $historyMonth=null):array
    {
        $today=new \DateTimeImmutable('today',new \DateTimeZone('America/Bogota'));
        // El plan territorial usa el año previo. El historial mide el año elegido hasta el mes indicado.
        $last=min($historyMonth===null?$plan-1:$plan,(int)$today->format('Y'));
        $limit="$last-12-31";
        if($last===$plan && $historyMonth>=1 && $historyMonth<=12){
            $limit=$today->setDate($last,$historyMonth,1)->format('Y-m-t');
        }
        $end=min($today->format('Y-m-d'),$limit);
        $events=$deals=$audit=$details=[];
        foreach([$last-1,$last] as $y){
            $until=min($end,"$y-12-31");
            $audit[$y]=['events'=>[],'lines'=>[],'linked'=>[]];
            foreach(MarketReconciliation::pages('reportes/captaciones/eventos',['desde'=>"$y-01-01",'hasta'=>$until],'eventos','id_evento') as $e){
                $d=substr($e['fecha']??'',0,10);
                if($d<"$y-01-01"||$d>$until)continue;
                $kind=$e['tipo']??'Sin tipo';
                $op=DistrictCoverage::key($e['operacion']??'');
                $ref=$e['ref']??'';
                $cycle=$e['id_ciclo']??$e['id_captacion']??'';
                $a=&$audit[$y];
                $a['events'][$kind]=($a['events'][$kind]??0)+1;
                $a['lines'][$op?:'Sin línea']=($a['lines'][$op?:'Sin línea']??0)+1;
                if(!$ref||!$cycle){$a['missing']=($a['missing']??0)+1;continue;}
                $historical=DistrictCoverage::key($e['al_evento']['modalidad']??$e['al_evento']['operacion']??'');
                $op=$op?:$historical;
                if(!$op){
                    $op=DistrictCoverage::key($e['actual']['modalidad']??'');
                    if($kind==='retirada')$a['proxy']=($a['proxy']??0)+1;
                }
                if($kind==='retirada')$a['modes'][$op?:'Sin identificar']=($a['modes'][$op?:'Sin identificar']??0)+1;
                $events[$ref][]=[$d,$kind,$op,(string)$cycle];
                if($kind==='captada')$details[$ref]['zone']=$e['actual']['barrio']??'';
                if($kind==='retirada'){
                    $reason=$e['motivo_retiro']??$e['motivo']??$e['al_evento']['motivo_retiro']??'';
                    $details[$ref][$d]=['actual'=>$e['actual']??[],'reason'=>is_string($reason)?trim($reason):''];
                }
            }
            $source=AdvisorReview::readSeries(['closed'=>['route'=>'reportes/negocios/cerrados','year'=>$y,'month_from'=>1,'month_to'=>(int)substr($until,5,2),'incluir_negocios'=>1]]);
            $raw=$source['closed']??[];
            foreach($raw['lineas']??[] as $line){
                $op=strtolower($line['linea']??'');
                if(!in_array($op,['arriendo','venta'],true))continue;
                $audit[$y]['linked'][$op]=0;
                foreach($raw['negocios']??$line['negocios']??[] as $deal){
                    if(strtolower($deal['linea']??$op)!==$op)continue;
                    if($op==='venta'&&(($deal['intermediacion']??'')!=='propia'||empty($deal['confirmada'])))continue;
                    $ref=$deal['ref']??$deal['inmueble_ref']??'';
                    $date=substr($deal['fecha_ejecucion']??'',0,10);
                    if(!$ref||$date<"$y-01-01"||$date>$until)continue;
                    $audit[$y]['linked'][$op]++;
                    $deals[$ref][$op][]=$date;
                }
            }
        }
        $withdrawals=Withdrawal14::load($events,$details,$deals,$last,$end);
        return compact('audit','end','withdrawals')+self::count($events,$deals,$end);
    }

    public static function count(array $events,array $deals,string $end):array
    {
        $groups=[];
        $cutoff=(new \DateTimeImmutable($end))->modify('-90 days')->format('Y-m-d');
        foreach($events as $ref=>$list){
            $void=[];
            foreach($list as [$date,$kind,$op,$cycle])if($kind==='anulada')$void[$cycle]=true;
            usort($list,static fn($a,$b)=>strcmp($a[0],$b[0]));
            foreach(['arriendo','venta','total'] as $line){
                $withdrawals=$publications=[];
                foreach($list as [$date,$kind,$op,$cycle]){
                    if(isset($void[$cycle])||($line!=='total'&&!in_array($op,[$line,'mixta','arriendo/venta','arriendo o venta','mixto'],true)))continue;
                    if($kind==='retirada')$withdrawals[$date]=$cycle;
                    if(in_array($kind,['publicada','reactivada'],true))$publications[$date]=$cycle;
                }
                $days=array_keys($withdrawals);
                foreach($days as $idx=>$day){
                    $y=substr($day,0,4);
                    if(isset($groups[$y][$line][$ref]))continue;
                    $g=['start'=>$day];
                    foreach($publications as $back=>$new){
                        if($back<=$day||$back>$end)continue;
                        if(isset($days[$idx+1])&&$days[$idx+1]<=$back)break;
                        $g['days']=(new \DateTimeImmutable($day))->diff(new \DateTimeImmutable($back))->days;
                        $g['new']=$withdrawals[$day]!==$new;
                        $closes=$line==='total'?array_merge($deals[$ref]['arriendo']??[],$deals[$ref]['venta']??[]):($deals[$ref][$line]??[]);
                        foreach($closes as $close){
                            if($close<=$back||$close>$end||$close>($days[$idx+1]??$end))continue;
                            $g['closed']=1;
                            break;
                        }
                        break;
                    }
                    $groups[$y][$line][$ref]=$g;
                }
            }
        }
        $rows=[];
        foreach($groups as $y=>$lines)foreach($lines as $line=>$refs){
            $delays=array_column($refs,'days');
            sort($delays);
            $n=count($delays);
            $middle=intdiv($n,2);
            $median=$n?($delays[$middle]+$delays[intdiv($n-1,2)])/2:null;
            $eligible=array_filter($refs,static fn($r)=>$r['start']<=$cutoff);
            $quick=count(array_filter($eligible,static fn($r)=>($r['days']??999)<=90));
            $rows[$y][$line]=[count($refs),$n,$median,array_sum(array_column($refs,'new')),array_sum(array_column($refs,'closed')),
                $n?round(array_sum($delays)/$n,1):null,$quick,count($eligible)];
        }
        return compact('rows');
    }
}
