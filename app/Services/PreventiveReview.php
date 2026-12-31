<?php
declare(strict_types=1);
namespace App\Services;

final class PreventiveReview
{
    // Reportes devuelve el estado actual de la cohorte, no una foto del cierre.
    public static function read(int $year,int $month,string $line,int $id=0):array
    {
        $topic=$line==='venta'?'Venta':'Arriendo';
        $query=['year'=>$year,'month'=>$month,'tema'=>$topic,'include_cumplimiento'=>1,'cumplimiento_limit'=>500];
        if($id)$query['id_empleado']=$id;
        [$body,$status]=ReportesApi::send('reportes/tickets',$query,false,4,14);
        $raw=json_decode((string)$body,true);
        if($status!==200||!ReportesApi::valid($raw)||($raw['filters']['tema']??null)!==$topic||
            (int)($raw['year']??0)!==$year||!is_array($raw['cumplimiento_detalle']??null))throw new \RuntimeException();
        return self::screen($raw,$topic,$id,sprintf('%04d-%02d',$year,$month));
    }

    public static function screen(array $raw,string $topic,int $id,string $period):array
    {
        $rows=[];
        $counts=['check'=>0,'pause'=>0,'reconcile'=>0,'ok'=>0,'unknown'=>0];
        foreach($raw['cumplimiento_detalle'] as $r){
            $key=(int)($r['_ID']??0);
            $owner=(int)($r['funcionario_id']??0);
            if($key<1||isset($rows[$key])||($r['tema_ayuda']??'')!==$topic||($id&&$id!==$owner))continue;
            $state=trim((string)($r['estado_comercial']??''));
            $level=$r['nivel_seguimiento']??null;
            if(!is_int($level)||$level<0||$level>3)$level=null;
            $status=match(true){
                ($r['estado_ticket']??'')!=='En proceso',preg_match('/desist|cerrad|entregad|vendid|cancelad|aprobado/iu',$state)===1=>'reconcile',
                preg_match('/posterg|aplaz/iu',$state)===1=>'pause',
                $state==='' =>'unknown',
                ($r['seguimiento_pausado']??false)===true=>'pause',
                $level!==null=>$level>=2?'check':'ok',
                ($r['sla_status']??'')==='atrasado'=>'check',
                ($r['sla_status']??'')==='al_dia'=>'ok',
                default=>'unknown'
            };
            $counts[$status]++;
            $rows[$key]=['ticket'=>$key,'owner'=>$owner,'name'=>$r['funcionario']??'Sin asignar','stage'=>$state,
                'days'=>$r['dias']??null,'limit'=>$r['sla_due_days']??null,'status'=>$status,'level'=>$level];
        }
        $audit=null;
        // Extensión opcional de Reportes. Exigir cobertura explícita antes de mostrar ceros.
        foreach($raw['seguimiento_preventivo']??[] as $a){
            if(!$id||($a['completo']??false)!==true||($a['mes']??'')!==$period||($a['tema']??'')!==$topic||
                (int)($a['id_empleado']??0)!==$id)continue;
            $fields=['auditados','con_respuesta','requieren_apoyo','intervenidos','con_avance','negocios'];
            foreach($fields as $f)if(!is_int($a[$f]??null)||$a[$f]<0)continue 2;
            if(max($a['con_respuesta'],$a['requieren_apoyo'],$a['intervenidos'])>$a['auditados']||
                $a['con_avance']>$a['intervenidos']||$a['negocios']>$a['con_avance'])continue;
            $audit=array_intersect_key($a,array_flip($fields));
            break;
        }
        usort($rows,static fn($a,$b)=>[($b['status']==='check'),$b['level']??-1,$b['days']??0]<=>[($a['status']==='check'),$a['level']??-1,$a['days']??0]);
        return ['counts'=>$counts,'rows'=>array_values($rows),'partial'=>count($raw['cumplimiento_detalle'])>=500,'audit'=>$audit];
    }

    public static function monthly(\mysqli $db,int $area,int $year,int $m,string $line,int $id):array
    {
        $snapshot=$decisions=null;
        try{$snapshot=self::read($year,$m,$line,$id);}catch(\Throwable){}
        try{
            $records=(new \App\Repositories\AuditReplies($db,$area))->read($year,$m,$line,$id);
            $decisions=\App\Repositories\AuditReplies::score($records,$m,0);
        }catch(\Throwable){}
        return self::diagnosis($snapshot,$decisions);
    }

    public static function diagnosis(?array $snapshot,?array $d):array
    {
        $c=$snapshot['counts']??null;
        $a=$snapshot['audit']??null;
        $lines=['Tickets del mes a tu cargo hoy'=>$c?
            ($snapshot['partial']?'Muestra parcial. ':'')."Revisar {$c['check']} · Postergados {$c['pause']} · Conciliar {$c['reconcile']} · Al día {$c['ok']} · Sin dato {$c['unknown']}. Corte al consultar. Si falta la alerta horaria se usa el control en días. Verifica en Comercial.":
            'Corte no disponible. Revisa tus alertas en Comercial antes de la reunión.',
            'Auditoría preventiva automática'=>$a?
            "Tickets auditados {$a['auditados']} · Con respuesta {$a['con_respuesta']} · Requieren apoyo {$a['requieren_apoyo']} · Intervenidos {$a['intervenidos']} · Con avance {$a['con_avance']} · Negocios {$a['negocios']}.":
            'Pendiente de integración con Comercial. Sin resultados verificables de auditoría automática para este mes.',
            'Auditorías de descartes asignadas · mes de recepción'=>$d?
            "Favorables {$d['clear']} · Fallas confirmadas {$d['fault']} · En trámite {$d['pending']} · Sin conclusión {$d['unknown']}. Consulta Mis auditorías para responder o revisar la decisión.":
            'Resultados de descartes pendientes de consulta.'];
        $actions=[];
        if(($a['requieren_apoyo']??0)>0)$actions[]='Pide a Supervisión apoyo para los casos identificados por el cliente.';
        if(!empty($c['check']))$actions[]='Verifica primero las tareas vencidas. Confirma la necesidad y acuerda una visita o un próximo paso con fecha.';
        if(!empty($c['reconcile']))$actions[]='Concilia cierres y estudios aprobados con Comercial.';
        if(!empty($c['pause']))$actions[]='Respeta la fecha acordada para retomar.';
        if(!empty($d['fault'])||!empty($d['pending']))$actions[]='Revisa las decisiones y explica los pendientes con evidencia.';
        $lines['Tu siguiente paso']=implode(' ',$actions)?:'Revisa la próxima acción de cada oportunidad y acuerda con tu supervisor qué apoyo necesitas.';
        $lines['Apoyo del equipo']='Supervisión valida bloqueos. La analista de Inteligencia de Mercados puede llamar por encargo para precisar la necesidad y buscar alternativas. Registra el resultado en la misma tarea. Sin efecto en Compensaciones.';
        return $lines;
    }
}
