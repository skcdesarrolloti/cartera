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
        $end=$month?:$data['cut'];
        $period=$month?['month'=>$month]:['month_from'=>1,'month_to'=>$end];
        $bins=$districts=$preferences=$evidence=$alerts=$quality=$portfolio=$coverage=null;
        try{
            $batch=RentalSilence::fetch(['year'=>$year,'tema'=>'Arriendo','rol'=>'consultor','id_empleado'=>$id]+$period,$id);
            $bins=RentalSilence::fromBatch($batch)['conversion']['all']??null;
            if($bins){
                $evidence=DemandEvidence::summarize($batch['rows']);
                $profiles=$evidence['profiles'];
                $preferences=[count(array_filter($profiles,static fn($p)=>!empty($p['asked']))),count($profiles)];
                $until=(new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$end),new \DateTimeZone('America/Bogota')))->modify('+1 month')->getTimestamp();
                $alerts=RentalAlertSimulation::run($batch['rows'],$batch['events'],$until)['groups']['all']??null;
                $supply=DistrictCoverage::load($year,$end,'',$month?:1);
                if($supply)$coverage=RentalOffer::coverage($profiles,$supply);
                if($supply)$districts=DistrictCoverage::cross($supply,$profiles,'');
            }
        }catch(\Throwable){error_log('Consulta parcial del informe de desarrollo comercial');}
        try{
            $scope=['route'=>'reportes/oferta','year'=>$year,'id_empleado'=>$id];
            $info=AdvisorReview::readSeries([
                'rent'=>$scope+['categoria'=>'Arriendo'],'mixed'=>$scope+['categoria'=>'Arriendo/Venta'],
                'quality'=>['route'=>'reportes/tickets/calidad','tema'=>'Arriendo','year'=>$year,'id_empleado'=>$id,
                    'month_from'=>$month?:1,'month_to'=>$end,'rol'=>'consultor']
            ]);
            $portfolio=RentalOffer::portfolio($info,$id);
            if(isset($info['quality']))$quality=ServiceQuality::aggregate($info['quality'],'Arriendo',$year,$month?:1,$end,$id,false)['total'];
        }catch(\Throwable){error_log('Oferta o calidad sin conciliar en desarrollo');}
        $report=self::summary($data,$bins,$districts);
        $prior=$data['priorDeliveries']??AdvisorReview::monthlyRows([9=>$placements],$year-1,$id,$end);
        $report['progress']=self::progress(['month'=>$end]+$data,$year,$prior,$preferences);
        $report['review']=self::review($data,$portfolio,$evidence,$alerts,$quality,$coverage,$bins);
        $report['annual']=!$month;
        if(!empty($portfolio['mix']))$report['ownMix']=array_intersect_key($portfolio['mix'],array_flip(['tipo','barrio']));
        if($evidence)$report['profileStats']=array_intersect_key($evidence['stats'],array_flip(['total','zones','limit']));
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
        if($evidence){
            unset($types['Sin tipo']);
            $main=array_key_first($types);
            $report['review']['Tipos solicitados']=$main?$main.' · '.$types[$main].' de '.$evidence['stats']['total'].' búsquedas.':'Sin tipo de inmueble confirmado.';
            $report['review']['Presupuesto del cliente']=isset($evidence['median'])?'Mediana de los topes registrados · '.AdvisorAmounts::number($evidence['median']).'. No reemplaza los presupuestos faltantes.':'Falta confirmar el tope de canon.';
        }
        $report['demand']=[
            'Inmuebles'=>$main?"$main · ".$types[$main].' de '.$evidence['stats']['total'].' búsquedas':'Sin base',
            'Barrios'=>$preferences?"{$preferences[0]} de {$preferences[1]} con preferencia registrada":'Sin base',
            'Presupuestos'=>isset($evidence['median'])?'Mediana del tope · '.AdvisorAmounts::number($evidence['median']):'Falta confirmar el tope de canon',
            'Motivos de pérdida'=>$reason?mb_substr($reason,0,46).' ('.$declared[$reason].')':'Sin causa declarada verificable',
            'Búsquedas sin negocio'=>"$lost casos. Validar el motivo antes de solicitar captaciones."
        ];
        return $report;
    }

    public static function review(array $data,?array $portfolio,?array $evidence,?array $alerts,?array $quality,?array $coverage,?array $bins):array
    {
        $a=$data['actual'];
        $summary=[];
        $list=static function(array $items):string{
            arsort($items);
            $top=[];
            foreach(array_slice($items,0,4,true) as $key=>$n)$top[]=mb_strimwidth((string)$key,0,38,'…').' ('.$n.')';
            return implode(', ',$top)?:'Sin detalle confirmado';
        };
        $summary['Evolución y embudo']='Tareas '.($a['tasks']??'—').' · Con estudio '.($a['linked']??'—').' · Estudios '.($a['total']??'—').' · Aprobados '.($a['aprobados']??'—').' · Entregas de aprobados '.($a['entregados']??'—').'. Una tarea puede generar varios estudios.';
        $summary['Estudios y seguimiento']='Rechazados · '.($a['rechazados']??'—').' / aplazados · '.($a['aplazados']??'—').' / aprobaciones caídas · '.($a['aprobados_caidos']??'—').'. Revisa documentos antes de radicar y acuerda la firma al aprobar.';
        if(isset($a['linked'],$a['tasks'])&&$a['tasks']>0){
            $needed=max(0,(int)ceil($a['tasks']*.2)-$a['linked']);
            $summary['Eficiencia y conversión']=$needed?"Para llegar al 20 % de referencia con ese volumen, debían avanzar $needed tareas más a estudio. Confirma requisitos y acuerda la siguiente acción al cotizar.":'Alcanzaste el 20 % de referencia. Documenta cómo calificas al interesado y comparte una práctica replicable.';
        }
        $summary['Oferta inmobiliaria propia · hoy']='Sin inventario individual conciliado. Verifica la asignación de las fichas.';
        if($portfolio){
            $missing=$portfolio['count']-$portfolio['known'];
            $summary['Oferta inmobiliaria propia · hoy']='Publicaciones de arriendo y mixtas a tu cargo · '.$portfolio['count'].'. Sin canon · '.$missing.'. '.($missing?'Completa el canon y confirma disponibilidad antes de cotizar.':'Comprueba vigencia y precio con el propietario antes de ofrecer.');
            $summary['Composición de tu oferta']=$list($portfolio['mix']['tipo']??[]).'. Zonas · '.$list($portfolio['mix']['barrio']??[]).'.';
        }
        $stats=$evidence['stats']??null;
        $summary['Inmuebles, barrios y presupuestos']=$stats?'De '.$stats['total'].' búsquedas, '.$stats['zones'].' registran barrio y '.$stats['limit'].' tienen tope. Confirma el tipo, las zonas aceptadas y el rango antes de ofertar.':'Sin detalle del período. Completa la ficha de cada búsqueda.';
        $summary['Motivos de pérdida · declarados']=$list($evidence['reasons']['declarada']??[]);
        $summary['Motivos inferidos · por comprobar']=$list($evidence['reasons']['inferida']??[]);
        $summary['Demanda insatisfecha']=!empty($coverage['measured'])?$coverage['gap'].' de '.$coverage['measured'].' búsquedas medibles sin publicación de ese tipo y zona en la fecha. Valida el precio antes de solicitar apoyo.':'Sin base para atribuir pérdidas a la oferta. Confirma el barrio solicitado independientemente del anuncio.';
        $summary['Atención · tiempos y conversión']='Sin tiempos comparables.';
        if($bins){
            $rates=[];
            foreach(self::SERVICE as $key=>[$label]){
                [$won,$total]=$bins[$key][0]??[0,0];
                if($total)$rates[]=$label.' · '.$won.'/'.$total.' ('.AdvisorReview::pct($won,$total).')';
            }
            if($rates)$summary['Atención · tiempos y conversión']='Entregas por estado del ticket entre casos dentro del plazo. '.implode('. ',$rates).'. No sumar las etapas.';
        }
        $summary['Sin respuesta, alertas y recuperación']=$alerts?"Posible falta de respuesta en {$alerts['silent']} búsquedas. Simulación al corte · {$alerts['alerted']} con alerta, {$alerts['candidate']} para revisar. Verifica vigencia y deja fecha de retoma antes de postergar.":'Sin historial suficiente para simular alertas.';
        $summary['Calidad del servicio']=!empty($quality['events'])?"Encuestas con acuse · {$quality['sent']}. Respuestas · {$quality['answered']}. Diferencias · {$quality['diff']}. Revisa los motivos con evidencia.":'Sin encuestas conciliadas. La ausencia de respuesta no equivale a una mala evaluación.';
        return $summary;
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
        $letter[]=$fall?"Esta semana revisemos las $fall aprobaciones caídas de $month. Identifica qué frenó cada firma y acuerda el próximo paso con quienes aún estén buscando.":"Esta semana revisemos cada aprobación pendiente y acordemos con el cliente la fecha del siguiente paso.";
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
        $t=$m?$data['goals'][$m]:AdvisorReview::summary($data['results'],$data['goals'],$data['cut'])[1];
        $prev=$m?($data['results'][$m-1]??[]):[];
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
            ['Productividad','Entregas por consultor al mes',isset($kpi[3])?number_format($kpi[3],2,',','.'):'—',isset($t[9])&&($t['staff']??1)>0?number_format($t[9]/($t['staff']??1),2,',','.'):'—']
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
        if(isset($a[3],$a[5],$t[5])&&$a[5]<$t[5]){
            $plan['Consultor · captación semanal']='Faltaron '.($t[5]-$a[5]).' captaciones frente a la meta. Revisa las precaptaciones pendientes de autorización y registra la respuesta del propietario. Verifica el vínculo entre ambas etapas antes de medir conversión.';
        }
        if(isset($a['entregados'],$a['total'],$t[9],$t[14])&&$t[14]>0&&$a['total']>0){
            $gap=(int)ceil($a['total']*$t[9]/$t[14])-$a['entregados'];
            if($gap>0)$plan['Consultor · efectividad']='Para alcanzar la tasa prevista con el volumen real de estudios habrían hecho falta '.$gap.' entregas adicionales de aprobados. Es una referencia de conversión, no una nueva meta contractual. Confirma fecha de firma al aprobar.';
        }
        if($total){
            $plan['Consultor · cada día']='Registrar la gestión humana y agendar el siguiente contacto al cotizar. Revisar antes del cierre los tickets que vencen en la próxima jornada.';
        }
        if($zones)$plan['Consultor · próxima revisión']='Confirmar preferencias en '.$zones[0][0].'. Registrar barrio, tipo y canon máximo antes de pedir una captación.';
        if(isset($a[9],$t[9])&&$a[9]<$t[9])$plan['Consultor · cada viernes']='Revisar las aprobaciones sin firma y acordar una fecha de entrega. Brecha del período frente a la meta · '.($t[9]-$a[9]).'.';
        return compact('activity','rates','service','zones','findings','plan')+['coverage'=>$districts!==null,'tickets'=>$total];
    }
}
