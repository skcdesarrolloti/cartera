<?php
declare(strict_types=1);
namespace App\Services;

use DateTimeImmutable as Day;
use DateTimeZone;

final class AdvisorWeekly
{
    public const LABELS=['reject'=>'Rechazos','early'=>'Desistimientos iniciales','late'=>'Desistimientos tras aprobar'];
    public const ACTIONS=[
        'reject'=>'Antes de radicar, revisar documentos y requisitos de la aseguradora. Registrar la causa de cada rechazo y revisar los casos el viernes.',
        'early'=>'Confirmar canon, disponibilidad y codeudor antes del estudio. Llamar en 24 horas y ofrecer dos alternativas si el inmueble dejó de estar disponible.',
        'late'=>'Contactar al aprobado en 24 horas y acordar firma y entrega. Revisar cada martes y viernes los aprobados sin fecha hasta resolver el bloqueo.'
    ];

    public static function weeks(int $year):array
    {
        $d=new Day("$year-01-01",new DateTimeZone('America/Bogota'));
        $last=$d->modify('last day of December');
        $weeks=[];
        while($d<=$last){
            $end=min($last,$d->modify('sunday this week'));
            $weeks[$d->format('Y-m-d')]=$end->format('Y-m-d');
            $d=$end->modify('+1 day');
        }
        return $weeks;
    }

    public static function plan(array $team):array
    {
        $annual=AdvisorGrowth::funnel($team,[],0,2027,0,0,[],[]);
        $limits=AdvisorGrowth::prevention($team,$annual);
        $plan=[];
        for($m=1;$m<=12;$m++){
            foreach(AdvisorGrowth::funnel($team,[],0,2027,$m,0,[],[]) as $id=>$row){
                foreach(['deals','studies','approved'] as $k)$plan[$id][$k][$m]=$row[$k];
            }
        }
        foreach($limits as $id=>$loss){
            foreach(array_keys(self::LABELS) as $i=>$key){
                $n=$loss['expected'][$i]-$loss['reduce'][$i];
                $plan[$id][$key]=AdvisorReview::spread($n,$plan[$id][$i===2?'approved':'studies']);
            }
        }
        return $plan;
    }

    /**
     * Compara las metas mensuales de negocios (9) y estudios (14) del acuerdo anual con los
     * presupuestos publicados en Reportes (área 1, cantidad). No cambia el plan: solo informa.
     * diff: meses distintos por asesor; extra: asesores con meta de negocios en Reportes que no están en el acuerdo.
     */
    public static function reconcile(array $plan,array $budgets,array $team):array
    {
        $api=[];
        foreach($budgets as $r){
            if((int)($r['id_area']??0)!==1||($r['tipo_valor']??'')!=='cantidad')continue;
            $k=match((int)($r['id_tipo']??0)){9=>'deals',14=>'studies',default=>null};
            $who=(int)($r['id_empleado']??0);$m=(int)($r['month']??0);
            if(!$k||$who<1||$m<1||$m>12||!is_numeric($r['cantidad']??null))continue;
            $api[$who][$k][$m]=($api[$who][$k][$m]??0)+(int)$r['cantidad'];
        }
        $diff=[];
        foreach($plan as $who=>$p){
            foreach(['deals','studies'] as $k){
                if(!isset($p[$k]))continue;
                for($m=1;$m<=12;$m++){
                    $mine=(int)($p[$k][$m]??0);$theirs=$api[$who][$k][$m]??null;
                    if($theirs===null&&$mine===0)continue;
                    if($theirs!==$mine)$diff[]=['id'=>$who,'name'=>$team[$who]['name']??"Asesor $who",'metric'=>$k,'month'=>$m,'plan'=>$mine,'api'=>$theirs];
                }
            }
        }
        $extra=[];
        foreach($api as $who=>$cols)if(!isset($plan[$who])&&array_sum($cols['deals']??[])>0)$extra[$who]=array_sum($cols['deals']);
        return ['diff'=>$diff,'extra'=>$extra];
    }

    /** Cumulative rounding preserves whole monthly and annual targets across week boundaries. */
    public static function toDate(array $months,string $date):int
    {
        $day=new Day($date);
        $month=(int)$day->format('n');
        $sum=0;
        for($i=1;$i<$month;$i++)$sum+=($months[$i]??0);
        return $sum+(int)round(($months[$month]??0)*(int)$day->format('j')/(int)$day->format('t'));
    }

    public static function read(int $year):array
    {
        $d=AdvisorReview::readSeries([
            'studies'=>['route'=>'reportes/estudios-aseguradoras','year'=>$year],
            'contracts'=>['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>'Numero de negocios',
                'tipo_valor'=>'cantidad','area'=>'Arrendamientos','incluir_detalle'=>1]
        ]);
        return self::events($year,$d['studies']??[],$d['contracts']??[]);
    }

    public static function events(int $year,array $studies,array $contracts):array
    {
        $tz=new DateTimeZone('America/Bogota');
        $names=$lookup=$events=$counts=$valid=$seen=$monthly=[];
        foreach($studies['por_funcionario']??[] as $person){
            $id=(int)$person['id_empleado'];
            $name=trim($person['funcionario']);
            $lookup[$name]=isset($lookup[$name])?-1:$id;
            $names[$id]=$name;
        }
        $ok=(int)($studies['year']??0)===$year&&isset($studies['motivos']['detalle']);
        foreach($studies['motivos']['detalle']??[] as $r){
            $key=match($r['etapa']??''){
                'rechazados'=>'reject','desistidos'=>'early',
                'aprobados_no_entregados'=>($r['estado_contrato']??'')==='Desistido'?'late':null,
                default=>null
            };
            if(!$key)continue;
            if(empty($r['id'])||isset($seen[$r['id']])||!is_numeric($r['fecha']??null)){$ok=false;continue;}
            $seen[$r['id']]=true;
            $day=(new Day('@'.(int)$r['fecha']))->setTimezone($tz);
            if((int)$day->format('Y')!==$year){$ok=false;continue;}
            $j=(int)$day->format('n');
            $counts[$j][$key]=($counts[$j][$key]??0)+1;
            $id=$lookup[trim($r['funcionario']??'')]??-1;
            $events[]=[$day->format('Y-m-d'),$id,$key,trim($r['categoria']??'')?:'Sin motivo registrado'];
        }
        foreach($studies['serie_mensual']??[] as $r){
            $j=(int)$r['month'];
            foreach(['reject'=>'rechazados','early'=>'desistidos','late'=>'aprobados_caidos'] as $k=>$field)
                $valid[$j][$k]=$ok&&($r['total']??0)>0&&isset($r[$field])&&(int)$r[$field]===($counts[$j][$k]??0);
        }
        $seen=[];
        foreach($contracts['items']??[] as $r){
            $j=(int)$r['month'];
            $valid[$j]['deals']=($r['ejecutado']??0)>0&&count($r['detalle']??[])===(int)$r['ejecutado'];
            foreach($r['detalle']??[] as $c){
                $date=substr($c['fecha_entrega']??'',0,10);
                $key=$c['_ID']??'';
                if(!$key||isset($seen[$key])||substr($date,0,7)!==sprintf('%04d-%02d',$year,$j)||!checkdate($j,(int)substr($date,8),$year)){
                    $valid[$j]['deals']=false;
                    if(isset($seen[$key]))$valid[$seen[$key]]['deals']=false;
                    continue;
                }
                $seen[$key]=$j;
                $id=(int)($c['id_empleado']??0);
                $names[$id]??=$c['funcionario']??'Sin asignar';
                $events[]=[$date,$id,'deals',''];
            }
        }
        return compact('events','valid','names');
    }

    public static function report(array $team,array $plan,array $source,string $from,string $until,string $today):array
    {
        $last=min($until,$today);
        $before=(new Day($from))->modify('-1 day')->format('Y-m-d');
        $year=substr($from,0,4);
        $rows=$losses=$targets=$totals=[];
        foreach($team as $id=>$p)$rows[$id]=['name'=>$p['name']];
        foreach($source['events'] as [$date,$id,$key,$cause]){
            if($date>$last)continue;
            if(!$id)$id=-1;
            $rows[$id]??=['name'=>$source['names'][$id]??'Sin asignar'];
            foreach([$id,0] as $person){
                $totals[$person]['ytd'][$key]=($totals[$person]['ytd'][$key]??0)+1;
                if($date<$from)continue;
                $totals[$person]['week'][$key]=($totals[$person]['week'][$key]??0)+1;
            }
            if($date>=$from&&$key!=='deals')$losses[$id][$key][$cause]=($losses[$id][$key][$cause]??0)+1;
        }
        $rows[0]=['name'=>'Empresa'];
        foreach($plan as $id=>$columns){
            foreach($columns as $k=>$months){
                $full=self::toDate($months,$until);
                $prev=substr($before,0,4)===$year?self::toDate($months,$before):0;
                $cut=$from>$today?$full:self::toDate($months,$last);
                foreach([$id,0] as $person){
                    foreach(['annual'=>array_sum($months),'week'=>$full-$prev,'ytd'=>$cut,'scheduled'=>$full] as $period=>$n)
                        $targets[$person][$period][$k]=($targets[$person][$period][$k]??0)+$n;
                }
            }
        }
        foreach($rows as $id=>&$row){
            $row['plan']=$targets[$id]??[];
            foreach(['week'=>(int)substr($from,5,2),'ytd'=>1] as $period=>$start){
                foreach([...array_keys(self::LABELS),'deals'] as $k){
                    $ok=$from<=$today&&($id===0||isset($totals[$id])||($row['plan']['ytd']['deals']??0)>0);
                    for($j=$start;$j<=(int)substr($last,5,2);$j++)$ok=$ok&&($source['valid'][$j][$k]??false);
                    $row[$period][$k]=$ok?($totals[$id][$period][$k]??0):null;
                }
            }
        }
        unset($row);
        return compact('rows','losses');
    }
}
