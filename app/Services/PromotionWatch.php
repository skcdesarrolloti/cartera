<?php
declare(strict_types=1);
namespace App\Services;

final class PromotionWatch
{
    public const PREVENTION=[
        'exposure'=>['Verificación de promoción',100,'Mercadeo verifica presencia real, errores, fotos y aviso. Documentar el portal o la incidencia y escalar a Promoción.','Alertas de exposición con comprobación o incidencia sustentada en plazo ÷ alertas de exposición.'],
        'silent'=>['Revisión de fichas sin actividad',95,'Mercadeo revisa visibilidad, comparables y condiciones. Acordar un ajuste con el propietario.','Alertas de inactividad con diagnóstico y próximo paso en plazo ÷ alertas de inactividad.'],
        'interest'=>['Interés sin cotización',95,'Con interés y sin cotizaciones ni visitas, Comercial verifica necesidad, disponibilidad y motivo. Registrar respuesta, alternativa o próximo contacto.','Alertas de interés con gestión sustentada en plazo ÷ alertas de interés sin cotización.'],
        'quotes'=>['Cotizaciones sin visita',95,'Comercial comprueba entregas, respuesta, objeciones y agenda. Mercadeo revisa segmentación y propone al propietario facilitar visitas.','Alertas de cotizaciones sin visita con seguimiento documentado en plazo ÷ alertas de cotizaciones sin visita.']
    ];

    public static function preventive(array $metrics,int $age,array $p,string $mode):array
    {
        $result=[];
        if($age>=$p['quiet']&&empty($metrics['portales']))$result['exposure']=true;
        if($mode==='mixta')return $result;
        $value=static function($key)use($metrics){
            $n=$metrics[$key]??null;
            return is_numeric($n)&&$n>=0&&($metrics['calidad'][$key]['estado']??'')==='completo'?(int)$n:null;
        };
        $quotes=$value('cotizaciones');$visits=$value('visitas');$leads=$value('leads');
        if($visits!==0)return $result;
        if($quotes>=($p['quoteLimit']??1))$result['quotes']=true;
        elseif($quotes===0&&$leads>0)$result['interest']=true;
        elseif($age>=$p['quiet']&&$quotes===0&&$leads===0)$result['silent']=true;
        return $result;
    }
    public static function results322(array $cases,int $year,int $month,string $line,string $today):array
    {
        $totals=array_fill_keys(array_keys(self::PREVENTION),[0,0,0]);
        $period=$month?sprintf('%04d-%02d',$year,$month):(string)$year;
        foreach($cases as $case){
            foreach($case['checks322']??[] as $k=>$check){
                if(!str_starts_with($check['opened'],$period)||!in_array($check['mode'],[$line,'mixta'],true))continue;
                if(empty($check['done'])&&$today<=$check['due'])$totals[$k][2]++;
                else{
                    $totals[$k][1]++;
                    if(($check['done']??'9999-12-31')<=$check['due'])$totals[$k][0]++;
                }
            }
        }
        return $totals;
    }

    public const RULES=[
        'quick'=>['Arriendo rápido · menos de estos días',30],
        'many'=>['Búsquedas sin estudio u oferta registrados',5],
        'window'=>['Días para esas búsquedas',15],
        'high'=>['Búsquedas sin cierre conocido',10],
        'period'=>['Días del informe y de búsquedas sin cierre',90],
        'review'=>['Días en vitrina para revisar estrategia',60],
        'agree'=>['Días en vitrina para acordar un plan',90],
        'quiet'=>['Días sin consultas vinculadas',15],
        'quoteLimit'=>['Cotizaciones enviadas sin visita registrada',1],
        'notice'=>['Días de preaviso',10],
        'arriendo'=>['Vigencia estimada de arriendo · días',90],
        'mixta'=>['Vigencia estimada de mixtos · días',110],
        'venta'=>['Vigencia estimada de venta · días',120],
        'sla'=>['Días calendario para gestionar la alerta',1]
    ];
    public static function rules(array $input=[]):array
    {
        $p=[];
        foreach(self::RULES as $key=>[$label,$default]){
            $n=filter_var($input[$key]??$default,FILTER_VALIDATE_INT);
            if(!$n||$n<1||$n>($key==='period'?180:730))throw new \InvalidArgumentException('Revisa los límites de los parámetros.');
            $p[$key]=$n;
        }
        if($p['review']>=$p['agree']||max($p['quiet'],$p['window'])>$p['period']||$p['many']>$p['high'])
            throw new \InvalidArgumentException('Revisa el orden de los umbrales y la duración del informe.');
        return $p;
    }
    public static function shift(string $day,int $delta):string
    {
        return (new \DateTimeImmutable($day))->modify("$delta days")->format('Y-m-d');
    }
    public static function scan(string $date,array $p):array
    {
        $from=self::shift($date,1-$p['period']);
        $s=AdvisorReview::readSeries(['stock'=>['route'=>'reportes/oferta/cobertura','desde'=>$from,'fecha_corte'=>$date,'incluir_inmuebles'=>1]])['stock']??[];
        if(substr($s['corte']['fecha']??'',0,10)!==$date||substr($s['corte']['ventana_desde']??'',0,10)!==$from||empty($s['inmuebles']))
            throw new \RuntimeException('Corte pendiente');
        $tickets=[];
        foreach(['arriendo'=>'Arriendo','venta'=>'Venta'] as $line=>$topic){
            $tickets[$line]=MarketReconciliation::pages('reportes/tickets/conversion/detalle',
                ['tema'=>$topic,'compradores'=>1,'rol'=>'gerencia','desde'=>$from,'hasta'=>$date],'filas','id');
        }
        $live=MarketInventory::operational($s);
        return self::build($date,$p,$s['inmuebles'],$tickets)+['availability'=>$live,
            'priorities314'=>InventoryPriorities::measure($s['inmuebles'],$live,$date)];
    }
    public static function build(string $date,array $p,array $units,array $tickets):array
    {
        $from=self::shift($date,1-$p['period']);
        $hits=$cases=$seen=[];
        $missing=$estimated=$official=$unlinked=0;
        foreach($tickets as $line=>$rows)foreach($rows as $r){
            if(($r['estado']['grupo']??'')==='excluida')continue;
            $day=substr($r['creada']??'',0,10);
            if($day<$from||$day>$date)throw new \RuntimeException('Período incorrecto');
            $id=$r['id_busqueda']??null;
            $linked=false;
            foreach($r['demanda']['anuncios_relacionados']??[] as $ad){
                if(!$id||empty($ad['ref'])||($ad['relacion']??'')!=='consultado')continue;
                $linked=true;
                $hits[$ad['ref']][$line][$day][$id]=true;
            }
            if(!$linked)$unlinked++;
        }
        $unique=$conflicts=[];
        $duplicates=0;
        foreach($units as $r){
            $ref=trim((string)($r['ref']??''));
            $mode=$r['modalidad']??'';
            if(!$ref||!in_array($mode,['mixta','arriendo','venta'],true))continue;
            $signature=array_intersect_key($r,array_flip(['modalidad','barrio','tipo','canon','precio_venta','situacion_al_corte','estado_actual','fecha_validacion','promocion','intervalos','contrato_al_corte']));
            if(isset($seen[$ref])){
                $duplicates++;
                if($seen[$ref]!=$signature)$conflicts[$ref]=true;
                continue;
            }
            $seen[$ref]=$signature;
            $unique[$ref]=$r;
        }
        foreach(array_diff_key($unique,$conflicts) as $r){
            $ref=trim((string)$r['ref']);
            $mode=$r['modalidad'];
            $info=$r['promocion']??[];
            $code=trim((string)($info['codigo']??$r['codigo_inmueble']??''));
            $pending=$code===''||$code===$ref&&str_starts_with($ref,'i_');
            if(!$code)$code=$ref;
            $name=implode(' · ',[$r['tipo']??'Inmueble',$r['barrio']??'Sin barrio',$mode]);
            $age=InventoryStrategy::age($r,$date);
            $active=($r['situacion_al_corte']??'')==='disponible'||DistrictCoverage::key($r['estado_actual']??'')==='publico';
            $start=$age===null?null:self::shift($date,-$age);
            $actions=$counts=$signals=[];
            $hasSearch=false;
            $lastEnd=null;
            $priority=0;
            $deadline=null;
            $dueText='Sin fecha de revisión';
            if(!$active){
                if($mode==='venta')continue;
                foreach($r['intervalos']??[] as $span){
                    $end=substr($span['fin']??'',0,10);
                    if(!$end||$end<$from||$end>$date||!empty($span['fin_desconocido'])||DistrictCoverage::key($span['motivo_fin']??'')!=='arrendado')continue;
                    $days=InventoryStrategy::elapsed($span['inicio']??null,$end);
                    if($days!==null&&$days<$p['quick']&&$end>($lastEnd??'')){
                        $lastEnd=$end;
                        $start=substr($span['inicio'],0,10);
                        $actions=['fast'=>"Arrendado en $days días. Buscar inmuebles similares en la zona."];
                    }
                }

                if(!$actions)continue;
            }else{
                $valid=substr($r['fecha_validacion']??'',0,10);
                $deadline=substr($info['vence_revision']??'',0,10);
                $estimate=false;
                if(InventoryStrategy::elapsed($date,$deadline)!==null||InventoryStrategy::elapsed($deadline,$date)!==null)$official++;
                elseif($valid&&InventoryStrategy::elapsed($valid,$date)!==null){
                    $deadline=self::shift($valid,$p[$mode]);
                    $estimated++;
                    $estimate=true;
                }else{$deadline=null;$missing++;}
                if($deadline){
                    $dueText='Revisión '.($estimate?'estimada ':'oficial ').$deadline;
                    if($deadline<=self::shift($date,$p['notice'])){
                        $priority=$deadline<=$date?5:3;
                        $actions[$priority===5?'due':'soon']=$dueText.'. Verificar en el Dashboard y consultar al propietario antes de validar.';
                    }
                }
                if($age!==null&&$age>=$p['agree']){
                    $actions['plan']="$age días en vitrina. Acordar con el propietario un ajuste, nueva promoción o retiro autorizado.";
                    $priority=max(4,$priority);
                }elseif($age!==null&&$age>=$p['review']){
                    $actions['price']="$age días en vitrina. Revisar precio frente a comparables, publicación y estrategia.";
                    $priority=max(2,$priority);
                }
            }
            $since=max($start??$from,$from);
            $until=$active?$date:$lastEnd;
            $metrics=($info['desde']??null)===$since&&($info['hasta']??null)===$until?$info:[];
            foreach(['arriendo','venta'] as $line){
                if($mode!=='mixta'&&$mode!==$line||$line==='arriendo'&&$active&&!empty($r['contrato_al_corte']))continue;
                $all=$recent=$quiet=[];
                foreach($hits[$ref][$line]??[] as $day=>$ids){
                    if($day<$since||$day>$until)continue;
                    $all+=$ids;
                    if($day>=self::shift($date,1-$p['window']))$recent+=$ids;
                    if($day>=self::shift($date,1-$p['quiet']))$quiet+=$ids;
                }
                $hasSearch=$hasSearch||!empty($all)||!empty($metrics['consultas_recientes_'.$line]);
                $counts[]=$line.' · '.count($all).' búsquedas vinculadas';
                if(!$active||$age===null)continue;
                $step=$line==='venta'?'ofertas':'estudios';
                $steps=$metrics[$step.'_ventana']??((($metrics[$step]??null)===0||$since>=self::shift($date,1-$p['window']))?($metrics[$step]??null):null);
                if(count($recent)>=$p['many']&&($steps===null||(int)$steps===0)){
                    $actions['many'.$line]=ucfirst($line).' · '.count($recent).' búsquedas en '.$p['window'].' días. '.($steps===null?"Confirmar si hubo $step":"Sin $step registrados").' y revisar atención, precio y condiciones.';
                    $priority=max(2,$priority);
                }
                if(count($all)>=$p['high']&&empty($metrics['cierres_'.$line])){
                    $actions['high'.$line]=ucfirst($line).' · '.count($all).' búsquedas con anuncio activo. Confirmar cierre y analizar causas de pérdida.';
                    $priority=max(3,$priority);
                }
                if(!$quiet&&$age>=$p['quiet']&&empty($metrics['consultas_recientes_'.$line])){
                    $actions['quiet'.$line]=ucfirst($line).' · Sin búsquedas vinculadas en '.$p['quiet'].' días. Verificar atribución, fotos y visibilidad en portales.';
                    $priority=max(1,$priority);
                }
            }
            $controls=[];
            $ownerNote='';
            if($active&&$age!==null){
                $controls=self::preventive($metrics,$age,$p,$mode);
                if($hasSearch)unset($controls['silent']);
                foreach($controls as $k=>$unused){
                    [$label,,$task]=self::PREVENTION[$k];
                    $actions[$k]=$label.' · '.$task;
                    $priority=max($priority,$k==='quotes'?4:2);
                }
                if(isset($controls['silent']))unset($actions['quiet'.$mode]);
                if(!empty($actions['quiet'.$mode])&&isset($controls['quotes']))unset($actions['quiet'.$mode]);
                if($age>=150)unset($actions['plan'],$actions['price']);
                if($age>=180)$actions['milestone180']='180 días · Documentar continuidad, ajuste o retiro autorizado y próxima revisión.';
                elseif($age>=150)$actions['milestone150']='150 días · Presentar el plan de recuperación y fijar fecha de revisión.';
                elseif($age>=30&&$age<$p['review'])$actions['milestone30']='30 días · Preparar el primer informe de promoción y confirmar condiciones.';
                if(isset($controls['quotes']))$ownerNote='Queremos revisar contigo los horarios de visita y las condiciones que podrían facilitar una cita.';
                elseif(isset($controls['silent']))$ownerNote='Queremos revisar contigo la presentación del inmueble y acordar cómo mejorar su visibilidad.';
                elseif(isset($controls['interest']))$ownerNote='Estamos revisando las consultas. ¿Qué condiciones podríamos flexibilizar para atenderlas?';
            }
            if(!$actions)continue;
            foreach(['leads'=>'Interesados únicos','toques'=>'Contactos de seguimiento','cotizaciones'=>'Cotizaciones','visitas'=>'Visitas','estudios'=>'Estudios','ofertas'=>'Ofertas','retoques'=>'Retoques'] as $key=>$title)
                if(isset($metrics[$key])&&is_numeric($metrics[$key])&&($metrics['calidad'][$key]['estado']??'completo')==='completo')$signals[]=$title.' '.(int)$metrics[$key];
            $portals=array_unique(array_filter($metrics['portales']??[],'is_string'));
            $portalText=isset($metrics['portales'])?count($portals).(count($portals)===1?' portal confirmado ':' portales confirmados ').implode(', ',$portals):'Portales por verificar';
            $price=[];
            foreach(['canon'=>'Canon','precio_venta'=>'Venta'] as $k=>$title)if(($r[$k]??0)>0)$price[]=$title.' $'.number_format((float)$r[$k],0,',','.');
            $draft="Hola. Queremos revisar contigo la promoción de tu inmueble ($name). ".implode(' · ',$price)."\nDel $since al $until registramos ".implode(' y ',$counts).". $portalText.\n".implode(' · ',$signals).
                "\n".($age!==null?"Lleva $age días en vitrina. ":'').($ownerNote?: (isset($actions['plan'])||isset($actions['price'])?'Proponemos contrastar el precio con inmuebles similares y renovar el anuncio.':(isset($actions['higharriendo'])||isset($actions['highventa'])||isset($actions['manyarriendo'])||isset($actions['manyventa'])?'Hay interés. Proponemos revisar juntos las condiciones y facilitar las visitas.':'Proponemos revisar las fotos y la visibilidad del anuncio.'))).
                "\n¿Sigue disponible? ¿Se mantienen el precio y las condiciones? ¿Cómo valoras la promoción y qué cambio te gustaría acordar con nosotros? Equipo SKC.";
            if(!$active)$draft='';
            $cases[$ref]=compact('controls','pending','ref','code','mode','name','start','deadline','dueText','priority','actions','draft','counts','signals','portalText','since','until');
        }
        return compact('duplicates','conflicts','cases','missing','estimated','official','unlinked');
    }
}
