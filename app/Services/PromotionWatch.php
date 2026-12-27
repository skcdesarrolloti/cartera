<?php
declare(strict_types=1);
namespace App\Services;

final class PromotionWatch
{
    public const RULES=[
        'quick'=>['Arriendo rápido · menos de estos días',30],
        'many'=>['Búsquedas sin estudio u oferta registrados',5],
        'window'=>['Días para esas búsquedas',15],
        'high'=>['Búsquedas sin cierre conocido',10],
        'period'=>['Días del informe y de búsquedas sin cierre',90],
        'review'=>['Días en vitrina para revisar estrategia',60],
        'agree'=>['Días en vitrina para acordar un plan',90],
        'quiet'=>['Días sin consultas vinculadas',15],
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
            if(!$actions)continue;
            foreach(['leads'=>'Interesados únicos','toques'=>'Contactos de seguimiento','cotizaciones'=>'Cotizaciones','visitas'=>'Visitas','estudios'=>'Estudios','ofertas'=>'Ofertas','retoques'=>'Retoques'] as $key=>$title)
                if(isset($metrics[$key])&&is_numeric($metrics[$key]))$signals[]=$title.' '.(int)$metrics[$key];
            $portals=array_unique(array_filter($metrics['portales']??[],'is_string'));
            $portalText=isset($metrics['portales'])?count($portals).(count($portals)===1?' portal confirmado ':' portales confirmados ').implode(', ',$portals):'Portales por verificar';
            $price=[];
            foreach(['canon'=>'Canon','precio_venta'=>'Venta'] as $k=>$title)if(($r[$k]??0)>0)$price[]=$title.' $'.number_format((float)$r[$k],0,',','.');
            $draft="Hola. Queremos revisar contigo la promoción de tu inmueble ($name). ".implode(' · ',$price)."\nDel $since al $until registramos ".implode(' y ',$counts).". $portalText.\n".implode(' · ',$signals).
                "\n".($age!==null?"Lleva $age días en vitrina. ":'').(isset($actions['plan'])||isset($actions['price'])?'Proponemos contrastar el precio con inmuebles similares y renovar el anuncio.':(isset($actions['higharriendo'])||isset($actions['highventa'])||isset($actions['manyarriendo'])||isset($actions['manyventa'])?'Hay interés. Proponemos revisar juntos las condiciones y facilitar las visitas.':'Proponemos revisar las fotos y la visibilidad del anuncio.')).
                "\n¿Sigue disponible? ¿Se mantienen el precio y las condiciones? ¿Cómo valoras la promoción y qué cambio te gustaría acordar con nosotros? Equipo SKC.";
            if(!$active)$draft='';
            $cases[$ref]=compact('pending','ref','code','mode','name','start','deadline','dueText','priority','actions','draft','counts','signals','portalText','since','until');
        }
        return compact('duplicates','conflicts','cases','missing','estimated','official','unlinked');
    }
}
