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

    public static function load(int $year,int $month,int $id,array $data,array $placements):array
    {
        $bins=$districts=$preferences=$evidence=null;
        try{
            $batch=RentalSilence::fetch(['year'=>$year,'month'=>$month,'tema'=>'Arriendo','rol'=>'consultor','id_empleado'=>$id],$id);
            $bins=RentalSilence::fromBatch($batch)['conversion']['all']??null;
            if($bins){
                $evidence=DemandEvidence::summarize($batch['rows']);
                $profiles=$evidence['profiles'];
                $preferences=[count(array_filter($profiles,static fn($p)=>!empty($p['asked']))),count($profiles)];
                $supply=DistrictCoverage::load($year,$month,'',$month);
                if($supply)$districts=DistrictCoverage::cross($supply,$profiles,'');
            }
        }catch(\Throwable){error_log('Consulta parcial del informe de desarrollo comercial');}
        $report=self::summary($data,$bins,$districts);
        $prior=AdvisorReview::monthlyRows([9=>$placements],$year-1,$id,$month);
        $report['progress']=self::progress($data,$year,$prior,$preferences);
        $types=[];
        foreach($evidence['profiles']??[] as $profile){
            $type=$profile['type']?:'Sin tipo';
            $types[$type]=($types[$type]??0)+1;
        }
        arsort($types);
        $main=array_key_first($types);
        $lost=$evidence['stats']['lost']??'—';
        $declared=$evidence['reasons']['declarada']??[];
        $reason=array_key_first($declared);
        $report['demand']=[
            'Inmuebles'=>$main?"$main · ".$types[$main].' de '.array_sum($types).' búsquedas':'Sin base',
            'Barrios'=>$preferences?"{$preferences[0]} de {$preferences[1]} con preferencia registrada":'Sin base',
            'Presupuestos'=>isset($evidence['median'])?'Mediana del tope · '.AdvisorAmounts::number($evidence['median']):'Falta confirmar el tope de canon',
            'Motivos de pérdida'=>$reason?mb_substr($reason,0,46).' ('.$declared[$reason].')':'Sin causa declarada verificable',
            'Demanda insatisfecha'=>"$lost búsquedas sin negocio. Validar causa antes de captar."
        ];
        return $report;
    }

    private const ACTIVITIES=[3=>'Precaptaciones',5=>'Captaciones',14=>'Estudios',9=>'Entregas','studyCop'=>'Estudios ($)','entryCop'=>'Canon sin admón. ($)'];

    private static function sum(array $series,int|string $key,int $end):?float
    {
        $total=0;
        for($i=1;$i<=$end;$i++){
            if(!is_numeric($series[$i][$key]??null))return null;
            $total+=$series[$i][$key];
        }
        return round($total,2);
    }

    public static function progress(array $data,int $year,array $prior,?array $preferences):array
    {
        $m=$data['month'];
        $actual=$data['results'];
        $goals=$data['goals'];
        $fmt=static fn($v)=>isset($v)?number_format($v,0,',','.'):'—';
        $pct=static fn($v,$g)=>isset($v)&&$g>0?AdvisorReview::pct($v,$g):'—';
        $rows=[];
        foreach(self::ACTIVITIES as $k=>$label){
            $n=self::sum($actual,$k===14?'total':$k,$m);
            $plan=self::sum($goals,$k,$m);
            $annual=self::sum($goals,$k,12);
            $left=isset($n,$annual)?max(0,$annual-$n):null;
            $rows[]=[$label,$fmt($n),$fmt($plan),$pct($n,$plan),$fmt($annual),$pct($n,$annual),$fmt($left)];
        }
        $done=self::sum($actual,9,$m);
        $expected=self::sum($goals,9,$m);
        $target=self::sum($goals,9,12);
        $last=self::sum($prior,9,$m);
        $name=explode(' ',trim($data['name']))[0];
        $month=mb_strtolower(AdvisorReview::MONTHS[$m]);
        $letter=[];
        $intro=preg_match('/^(nuevo|nueva|asesor|consultor)\b/iu',$name)?'En tu evaluación, ':"$name, ";
        if(isset($done,$expected)&&$expected>0){
            $intro.="al cierre de $month llevas $done entregas frente a $expected previstas. ";
            $delta=$done-$expected;
            $intro.=match(true){
                $delta>0=>"Vas por delante del plan por $delta. Conserva esa ventaja acompañando cada aprobación hasta la entrega.",
                $delta<0=>"Tenemos una brecha de ".abs($delta).". Revisemos juntos qué casos necesitan apoyo para avanzar.",
                ($actual[$m][9]??0)<($goals[$m][9]??0)=>"Aunque este mes quedaste por debajo de la meta, lo que adelantaste antes compensó la diferencia. Sigues al día.",
                default=>"Cumpliste el plan acumulado. Gracias por sostener el ritmo."
            };
        }else $intro.='revisemos los meses sin registro antes de evaluar tu avance anual.';
        $letter[]=$intro;
        $study=$actual[$m]['total']??null;
        $studyGoal=$goals[$m][14]??null;
        if($studyGoal>0&&$study>$studyGoal)$letter[]="Quiero reconocer tu trabajo en estudios. Lograste $study frente a $studyGoal previstos. Aprovechemos ese esfuerzo acompañando a cada cliente hasta la firma.";
        $previous=$year-1;
        if(isset($done,$last)){
            $diff=(int)abs($done-$last);
            $change=$diff===1?'una entrega':"$diff entregas";
            $letter[]="Al mismo corte de $previous llevabas $last entregas. ".($done===$last?'Igualaste ese resultado.':"Este año llevas $change ".($done>$last?'más.':'menos.'))." En $month de $previous hiciste ".$prior[$m][9]." y este mes hiciste ".$actual[$m][9].".";
        }else $letter[]="La comparación con $previous queda pendiente hasta contar con períodos completos.";
        if(isset($done)&&$target>0){
            $need=$target-$done;
            $remaining=0;
            for($i=$m+1;$i<=12;$i++)if($goals[$i][9]>0)$remaining++;
            if($need<=0)$letter[]="¡Ya alcanzaste la meta de $target entregas del año! Comparte con el equipo qué te ha funcionado para cerrar.";
            elseif(!$remaining)$letter[]="Al terminar los meses con meta te faltaron $need entregas para llegar a $target. Elijamos dos casos para revisar qué podemos hacer distinto en el próximo ciclo.";
            else{
                $pace=(int)ceil($need/$remaining);
                $hits=0;
                for($i=1;$i<=$m;$i++)if($actual[$i][9]>=$pace)$hits++;
                $text=$m===11?"Para llegar a $target necesitas $need entregas en diciembre.":"Para llegar a $target faltan $need entregas. Meses con meta por delante · $remaining. Apunta a $pace por mes.";
                $letter[]=$text.($hits?" Ya lograste $pace o más en $hits de los $m meses. Tu propio historial muestra que puedes hacerlo.":" Es un ritmo nuevo para ti este año. Acordemos qué apoyo necesitas de coordinación desde la primera semana.");
            }
        }
        $canon=self::sum($actual,'entryCop',$m);
        $annualCanon=self::sum($goals,'entryCop',12);
        if(isset($canon,$annualCanon,$target,$done)&&$annualCanon>$canon&&$target>$done&&$m<12&&$remaining>0){
            $gap=$fmt($annualCanon-$canon);
            $avg=$fmt(ceil(($annualCanon-$canon)/($target-$done)));
            $letter[]="Para completar la meta de cánones faltan \$$gap. Si cierras justo los negocios restantes, necesitarás un promedio de \$$avg por contrato. Revisemos juntos qué solicitudes encajan en ese rango.";
        }
        $fall=$actual[$m]['aprobados_caidos']??null;
        $letter[]=$fall?"Esta semana revisemos las $fall aprobaciones caídas. Identifica qué frenó cada firma y acuerda el próximo paso con quienes aún estén buscando.":"Esta semana revisemos cada aprobación pendiente y acordemos con el cliente la fecha del siguiente paso.";
        if(($preferences[1]??0)>0){
            $record=$preferences[0]?"En {$preferences[0]} de {$preferences[1]} búsquedas consta el barrio pedido.":"Ninguna de las {$preferences[1]} búsquedas tiene un barrio pedido registrado.";
            $letter[]="$record Pregunta qué zonas le sirven al cliente y confirma las alternativas antes de anotarlas como preferencia.";
        }
        return compact('rows','letter');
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
        foreach(self::ACTIVITIES as $k=>$label){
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
        }
        if($zones)$plan['Consultor · próxima revisión']='Confirmar preferencias en '.$zones[0][0].'. Registrar barrio, tipo y canon máximo antes de pedir una captación.';
        if(isset($a[9],$t[9])&&$a[9]<$t[9])$plan['Consultor · cada viernes']='Revisar las aprobaciones sin firma y acordar una fecha de entrega. Brecha del mes frente a la meta · '.($t[9]-$a[9]).'.';
        return compact('activity','rates','service','zones','findings','plan')+['coverage'=>$districts!==null,'tickets'=>$total];
    }
}
