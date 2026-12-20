<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorDevelopment
{
    public const SERVICE=[
        'first'=>['Primera gestión en 1 h',90],
        'quote'=>['Cotización en 2 h',85],
        'after'=>['Retoma en 8 h',90],
    ];

    public static function load(int $year,int $month,int $id,array $data):array
    {
        $bins=$districts=null;
        try{
            $batch=RentalSilence::fetch(['year'=>$year,'month'=>$month,'tema'=>'Arriendo','rol'=>'consultor','id_empleado'=>$id],$id);
            $bins=RentalSilence::fromBatch($batch)['conversion']['all']??null;
            if($bins){
                $profiles=DemandEvidence::summarize($batch['rows'])['profiles'];
                $supply=DistrictCoverage::load($year,$month,'',$month);
                if($supply)$districts=DistrictCoverage::cross($supply,$profiles,'');
            }
        }catch(\Throwable){error_log('Consulta parcial del informe de desarrollo comercial');}
        return self::summary($data,$bins,$districts);
    }

    public static function summary(array $data,?array $bins,?array $districts):array
    {
        $m=$data['month'];
        $a=$data['actual'];
        $t=$data['goals'][$m];
        $prev=$data['results'][$m-1]??[];
        $num=static fn($n)=>isset($n)?number_format($n,0,',','.'):'—';
        $pct=static fn($n,$d)=>isset($n)&&$d>0?number_format(100*$n/$d,2,',','.').' %':'—';
        $activity=[];
        foreach([3=>'Precaptaciones',5=>'Captaciones',14=>'Estudios',9=>'Entregas','studyCop'=>'Estudios ($)','entryCop'=>'Canon sin admón. ($)'] as $k=>$label){
            $key=$k===14?'total':$k;
            $real=$a[$key]??null;
            $goal=$t[$k]??null;
            $activity[]=[$label,$num($prev[$key]??null),$num($real),$num($goal),$pct($real,$goal),isset($real,$goal)?$num(max(0,$goal-$real)):'—'];
        }
        $kpi=AdvisorReview::values($a,$t);
        $rates=[
            ['Eficacia','Entregas / meta',$pct($kpi[0],100),'100 %'],
            ['Eficiencia',isset($a['linked'],$a['tasks'])?"Con estudio / tareas · {$a['linked']} de {$a['tasks']}":'Tareas con estudio / tareas' ,$pct($kpi[1],100),'20 % *'],
            ['Efectividad','Entregas de aprobados / estudios',$pct($kpi[2],100),$pct($t[9]??null,$t[14]??null)],
            ['Productividad','Entregas por consultor al mes',$num($kpi[3]),$num($t[9]??null)]
        ];
        $service=[];
        $total=$bins['total'][0][1]??null;
        foreach(self::SERVICE as $key=>[$label,$target]){
            $n=$total;
            if($key==='after'&&$total)$n=array_sum(array_column(array_intersect_key($bins[$key],array_flip([0,1,2,3])),1));
            $ok=$n?($bins[$key][0][1]??0):null;
            $service[]=[$label,$n?"$ok de $n":'—',$pct($ok,$n),"$target %",$n?(string)max(0,(int)ceil($n*$target/100)-$ok):'—'];
        }
        $zones=[];
        foreach($districts??[] as $row){
            if(!$row['asked']&&!$row['notes'])continue;
            $zones[]=[$row['name'],$row['asked'],$row['notes'],$row['lost'],$row['action']];
            if(count($zones)===4)break;
        }
        $findings=[];
        if(isset($prev['rechazados'],$a['rechazados'],$prev['total'],$a['total']))
            $findings[]='Rechazos del mes anterior y del actual · '.$prev['rechazados'].' de '.$prev['total'].' y '.$a['rechazados'].' de '.$a['total'].'.';
        if(!empty($a['aprobados_caidos']))$findings[]='Revisar '.$a['aprobados_caidos'].' aprobaciones caídas y acordar fecha de firma al aprobar.';
        if($total){
            $findings[]='Tickets válidos de demanda · '.$bins['total'][0][0].' entregados de '.$total.' ('.$pct($bins['total'][0][0],$total).'). Incluye cierres posteriores si los hay.';
            $findings[]='Sin hora de cotización · '.($bins['quote'][3][1]??0).'. Sin retoma registrada · '.($bins['after'][3][1]??0).'. Validar el historial antes de atribuir demoras.';
        }
        $plan=[];
        if($total){
            $plan['Consultor · cada día']='Registrar la gestión humana y agendar el siguiente contacto al cotizar. Revisar antes del cierre los tickets que vencen en la próxima jornada.';
            $plan['Supervisor · cada semana']='Verificar las retomas sin hora y las tardías. Contrastar el historial con el consultor y comparar el porcentaje en plazo con las metas piloto.';
        }
        if($zones)$plan['Consultor · próxima revisión']='Confirmar preferencias en '.$zones[0][0].'. Registrar barrio, tipo y canon máximo antes de pedir una captación.';
        if(isset($a[9],$t[9])&&$a[9]<$t[9])$plan['Coordinación · cada viernes']='Revisar las aprobaciones sin firma y acordar una fecha de entrega. Brecha del mes frente a la meta · '.($t[9]-$a[9]).'.';
        return compact('activity','rates','service','zones','findings','plan')+['coverage'=>$districts!==null,'tickets'=>$total];
    }
}
