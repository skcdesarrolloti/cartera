<?php
declare(strict_types=1);
namespace App\Services;

final class DiscardAudit17
{
    public const RESULTS=[
        'recover'=>'Cliente sigue interesado · Recuperar',
        'conflict'=>'Cliente contradice el descarte · Investigar',
        'investigated'=>'Contradicción investigada · Adjuntar referencia',
        'overturned'=>'Investigación concluye descarte desvirtuado · Adjuntar evidencia',
        'confirmed'=>'Cliente confirma la causa registrada',
        'resolved'=>'Cliente ya resolvió su necesidad',
        'retry'=>'Sin respuesta · Reintentar',
        'blocked'=>'Sin autorización o solicita no recibir contacto',
        'incorrect'=>'Número incorrecto · Revisar datos',
        'assigned'=>'Recuperación asignada en Comercial'
    ];

    public static function summary(string $month,string $line):array
    {
        $out=[];
        foreach(self::cases($month,$line,[])['rows'] as $c){
            $name=$c['owner'];
            $out[$name]??=['name'=>$name,'discard'=>0,'visits'=>[]];
            $out[$name]['discard']++;
            if($c['priority']===1)$out[$name]['visits'][]=$c['id'].' · Inmueble '.$c['code'];
        }
        return array_values($out);
    }

    public static function cases(string $month,string $line,array $data):array
    {
        $backup=json_decode(file_get_contents(__DIR__.'/../Data/casos_descartes17.json'),true,512,JSON_THROW_ON_ERROR)[$month][$line]??[];
        $control=$data['control_descartes']??[];
        $total=$control['total']??[];
        $n=isset($total['descartes_validados'],$total['historicos_sin_causa'])?
            (int)$total['descartes_validados']+(int)$total['historicos_sin_causa']:null;
        $items=[];
        foreach($backup as [$id,$date,$name,$code,$signal]){
            $items[$id]=['id'=>$id,'owner'=>$name,'employee'=>0,'code'=>$code,'date'=>$date,'signal'=>$signal,
                'cause'=>'Sin causa explícita visible','priority'=>$signal==='Solicitud de visita'?1:2,'allowed'=>null];
        }
        $live=[];
        foreach($control['detalle']??[] as $r){
            $id=filter_var($r['id_llamada']??0,FILTER_VALIDATE_INT);
            if(!$id||$id<1||isset($live[$id])||($r['descartada']??null)!==true||
                ($r['motivo']??'')!==ucfirst($line)||substr($r['fecha']??'',0,7)!==$month)continue;
            $cause=trim((string)($r['causa']??''));
            $visit=($r['solicita_visita']??null)===true;
            $live[$id]=['id'=>$id,'date'=>substr($r['fecha'],0,10),'owner'=>$r['nombre_funcionario']??'Sin asignar',
                'author'=>filter_var($r['id_autor_descarte']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0,'employee'=>(int)($r['id_empleado']??0),'code'=>$r['codigo_inmueble']??'',
                'signal'=>$visit?'Solicitud de visita':'Descarte','cause'=>$cause?:'Sin causa registrada',
                'unsupported'=>!$cause||empty($r['con_soporte']),
                'classified'=>is_bool($r['solicita_visita']??null)&&is_bool($r['con_soporte']??null)&&
                    ($visit||!$cause||!$r['con_soporte']||($r['justificado']??false)===true),
                'eligible'=>!$visit&&$cause&&!empty($r['con_soporte'])&&($r['justificado']??false)===true,
                'deals'=>($r['cierres_completos']??false)===true&&is_array($r['cierres_recuperados']??null)?$r['cierres_recuperados']:null,
                'discardedAt'=>$r['fecha_descarte']??null,
                'priority'=>$visit?1:(!$cause||empty($r['con_soporte'])?2:3),
                'allowed'=>is_bool($r['contacto_autorizado']??null)?$r['contacto_autorizado']:null];
        }
        $complete=$n!==null&&count($live)===$n&&($control['detalle_completo']??false)===true;
        $pending=[];
        foreach($control['por_funcionario']??[] as $person){
            $count=(int)($person['descartes_validados']??0)+(int)($person['historicos_sin_causa']??0);
            if($count>0)$pending[]=['name'=>$person['nombre']??'Sin asignar','count'=>$count];
        }
        return ['pending'=>$pending,'rows'=>$complete?$live:($live+$items),'total'=>$n,'archive'=>!$complete&&!!$backup,'complete'=>$complete];
    }

    public static function validate(array $case,array $input,int $actor,string $name,?string $prior,string $today):array
    {
        $result=$input['result']??'';
        $ref=trim($input['ref']??'');
        $next=$input['next']??'';
        $normalize=static fn($v)=>preg_replace('/[^a-z]/','',strtolower(iconv('UTF-8','ASCII//TRANSLIT',$v)));
        if($actor<=0||$case['employee']===$actor||($case['author']??0)===$actor||($name!==''&&$normalize($case['owner'])===$normalize($name)))
            throw new \DomainException('Requiere otro supervisor.');
        if(!isset(self::RESULTS[$result])||($input['independent']??'')!=='1')throw new \InvalidArgumentException('Confirme la revisión independiente.');
        if(!preg_match('/^[\p{L}\d#_.\/ -]{3,60}$/uD',$ref)||preg_match('/\d{10,}/',$ref))
            throw new \InvalidArgumentException('Indique una referencia interna de soporte, sin datos de contacto.');
        if(in_array($result,['investigated','overturned'],true)){
            if($prior!=='conflict')throw new \InvalidArgumentException('Registre primero la contradicción.');
        }elseif($result==='assigned'){
            if(!in_array($prior,['recover'],true)||!preg_match('/^[1-9]\d{0,8}$/D',$ref))
                throw new \InvalidArgumentException('Indique el número de tarea de recuperación.');
        }elseif($result!=='blocked'&&($case['allowed']===false||$prior==='blocked'||($input['authorized']??'')!=='1'))
            throw new \InvalidArgumentException('Verifique primero la autorización de contacto.');
        if($result==='confirmed'&&str_starts_with($case['cause'],'Sin causa'))
            throw new \InvalidArgumentException('No hay causa registrada para ratificar.');
        if(in_array($result,['retry','recover','conflict','incorrect'],true)){
            $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$next);
            if(!$date||$date->format('Y-m-d')!==$next||$next<$today)throw new \InvalidArgumentException('Indique la fecha de la próxima acción.');
        }else $next=null;
        return [$result,$ref,$next];
    }
}
