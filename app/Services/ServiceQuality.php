<?php
declare(strict_types=1);
namespace App\Services;

final class ServiceQuality
{
    public const COUNTS=['events','sent','answered','match','diff','unknown','timely','timelyN','fit','fitN','follow','followN','negative','negativeN','denied','deniedN','direct','other','todo','reviewed','closed','paused','omitted','expired'];
    public static function read(string $topic,int $year,int $month,int $cut,int $id,bool $manager):array
    {
        $people=$context=[];
        $report=null;
        $notice='Integración pendiente. Reportes todavía no entrega resultados de encuestas verificables.';
        if(!$manager&&$id<1)return ['people'=>[],'notice'=>'Se necesita un perfil de consultor o supervisor.'];
        $scope=['tema'=>$topic,'year'=>$year]+($id?['id_empleado'=>$id]:[]);
        $roster=['route'=>'reportes/tickets','tema'=>$topic,'year'=>$cut?$year:$year-1]+(!$manager?['id_empleado'=>$id]:[]);
        $queries=['people'=>$roster];
        if($cut&&$month<=$cut){
            foreach($month?[$month]:range(1,$cut) as $m)$queries[$m]=['route'=>'reportes/tickets','month'=>$m]+$scope;
            $queries['quality']=['route'=>'reportes/tickets/calidad','month_from'=>$month?:1,'month_to'=>$month?:$cut,'rol'=>$manager?'gerencia':'consultor']+$scope;
        }else $notice='El período todavía no tiene cierre. Los resultados quedan pendientes.';
        foreach(array_chunk($queries,4,true) as $batch){
            try{$responses=ReportesApi::many($batch,4,14);}catch(\Throwable){continue;}
            foreach($responses as $k=>[$body,$http]){
                $d=json_decode((string)$body,true);
                if($http!==200||!ReportesApi::valid($d))continue;
                if($k==='quality'){
                    try{
                        $report=self::aggregate($d,$topic,$year,$month?:1,$month?:$cut,$id,$manager);
                        $notice='';
                    }catch(\Throwable){$notice='Encuestas pendientes de conciliación. Revisa período, duplicados y campos de la API.';}
                    continue;
                }
                if(($d['filters']['tema']??'')!==$topic)continue;
                if($k==='people'){
                    foreach(array_merge($d['por_funcionario']??[],$d['por_funcionario_estado']??[]) as $r){
                        $key=(int)($r['id_empleado']??0);
                        if($key>0&&($manager||$key===$id))$people[$key]??=$r['funcionario'];
                    }
                    continue;
                }
                if((int)($d['filters']['id_empleado']??0)!==$id||!is_array($d['por_funcionario_estado']??null))continue;
                $row=['Cerrado'=>0,'Postergado'=>0];
                foreach($d['por_funcionario_estado'] as $item){
                    if($id&&(int)$item['id_empleado']!==$id)continue 2;
                    if(isset($row[$item['estado']]))$row[$item['estado']]+=(int)$item['total'];
                }
                $context[$k]=$row;
            }
        }
        $people+=($report['names']??[]);
        if($report&&!$manager)unset($report['team']);
        if($id)$people[$id]??="Consultor #$id";
        return compact('people','context','report','notice');
    }

    public static function aggregate(array $d,string $topic,int $year,int $from,int $to,int $id,bool $manager):array
    {
        $check=static function(bool $valid):void{if(!$valid)throw new \UnexpectedValueException('Datos de calidad incompatibles');};
        $check(($d['completo']??false)===true&&($d['tema']??'')===$topic&&($d['year']??0)===$year
            &&($d['month_from']??0)===$from&&($d['month_to']??0)===$to&&is_array($d['filas']??null)
            &&count($d['filas'])===($d['total']??-1)&&is_array($d['meses_con_datos']??null));
        $blank=array_fill_keys(self::COUNTS,0);
        $monthly=$team=$names=$seen=$cases=[];
        $total=$blank;
        foreach($d['meses_con_datos'] as $m){
            $check(is_int($m)&&$m>=$from&&$m<=$to);
            $monthly[$m]=$blank;
        }
        foreach($d['filas'] as $r){
            $check(isset($r['mes'],$r['id_empleado'],$r['evento'],$r['accion'],$r['id_tarea'])&&is_int($r['id_tarea'])&&$r['id_tarea']>0);
            $m=$r['mes'];$person=$r['id_empleado'];$event=$r['evento'];
            $check(is_int($m)&&isset($monthly[$m])&&is_string($event)&&$event!==''&&!isset($seen[$event])&&
                is_int($person)&&$person>=0&&(!$id||$person===$id)&&in_array($r['accion'],['cierre','postergacion'],true));
            $seen[$event]=true;
            if($person)$names[$person]=$r['funcionario']??"Consultor #$person";
            $team[$person]??=$blank;
            $n=$blank;
            $n['events']=1;
            $n[$r['accion']==='cierre'?'closed':'paused']=1;
            $state=$r['estado']??'';
            $check(in_array($state,['pendiente','procesando','omitida','encolada','respondida','vencida','revisar_envio'],true)&&is_bool($r['acuse']??null));
            $n['sent']=(int)$r['acuse'];
            $n['omitted']=(int)($state==='omitida');
            $n['expired']=(int)($state==='vencida');
            if($state==='respondida'){
                $n['answered']=1;
                $check($r['acuse']&&is_array($r['cliente']??null)&&is_array($r['interno']??null));
                $a=$r['cliente'];$b=$r['interno'];
                $flags=[];
                foreach([$a,$b] as $answers){
                    $check(in_array($answers['resultado']??'desconocido',['skc','directo','otra','externo','busca','pausa','desiste','desconocido'],true));
                    $check(in_array($answers['motivo']??'desconocido',['inventario','precio','requisitos','servicio','personal','propietario','otro','desconocido'],true));
                    $check(in_array($answers['pausa']??'na',['si','no','na','desconocido'],true));
                }
                foreach(['resultado','motivo',...($r['accion']==='postergacion'?['pausa']:[])] as $field){
                    $x=$a[$field]??null;$y=$b[$field]??null;
                    $flags[$field]=in_array($x,[null,'','desconocido','na'],true)||in_array($y,[null,'','desconocido','na'],true)?'unknown':($x===$y?'match':'diff');
                }
                $n[in_array('diff',$flags,true)?'diff':(in_array('unknown',$flags,true)?'unknown':'match')]=1;
                foreach(['respuesta'=>'timely','opciones'=>'fit','seguimiento'=>'follow','pausa'=>'denied','influencia'=>'negative'] as $field=>$key){
                    if($field==='pausa'&&$r['accion']!=='postergacion')continue;
                    $value=$a[$field]??'na';
                    $check(in_array($value,$field==='influencia'?['positiva','neutral','negativa','na']:['si','no','na'],true));
                    if($value==='na')continue;
                    $n[$key.'N']=1;
                    $n[$key]=(int)($value===match($field){'pausa'=>'no','influencia'=>'negativa',default=>'si'});
                }
                $n['direct']=(int)(($a['resultado']??'')==='directo');
                $n['other']=(int)(($a['resultado']??'')==='otra');
                $n['reviewed']=(int)(($r['revisada']??false)===true);
                $n['todo']=(int)(!$n['reviewed']&&($n['diff']||$n['negative']||$n['denied']||!empty($r['revisar'])
                    ||($a['motivo']??'')==='servicio'||($r['accion']==='cierre'&&($a['resultado']??'')==='busca')
                    ||in_array('no',[$a['respuesta']??null,$a['opciones']??null,$a['seguimiento']??null],true)));
                if($manager)$cases[]=['ticket'=>(int)$r['id_tarea'],'person'=>$person,'month'=>$m,'action'=>$r['accion'],
                    'internal'=>$b,'client'=>$a,'flags'=>$flags,'counts'=>$n];
            }
            foreach($n as $key=>$v){
                $monthly[$m][$key]+=$v;
                $team[$person][$key]+=$v;
                $total[$key]+=$v;
            }
        }
        return compact('monthly','team','total','names','cases');
    }
}
