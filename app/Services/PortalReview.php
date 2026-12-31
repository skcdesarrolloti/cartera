<?php
declare(strict_types=1);
namespace App\Services;

final class PortalReview
{
    public const MEDIA=['Finca Raíz','Cien Cuadras','Proppit'];

    public static function valid(string $from,string $to,string $today):bool
    {
        foreach([$from,$to] as $d)if(!preg_match('/^20\d\d-(0[1-9]|1[012])$/D',$d))return false;
        return $from>='2024-01' && $from<=$to && $to<=$today && substr($from,0,4)===substr($to,0,4);
    }

    private static function key(string $v):string
    {
        return str_replace([' ','_','-','í'],['','','','i'],mb_strtolower(trim($v)));
    }

    public static function calls(array $raw,string $name,string $topic):array
    {
        $d=$raw['data']??[];
        $n=$d['total_llamadas']??null;
        $t=$d['tickets_creados']??null;
        if(!is_numeric($n)||$n<0||!is_numeric($t)||$t<0||$t>$n)return [];
        if($n>0){
            foreach(['por_medio'=>$name,'por_motivo'=>$topic] as $field=>$expected){
                $rows=$d[$field]??[];
                if($field==='por_medio'&&$name==='')continue;
                if(count($rows)!==1||self::key($rows[0]['categoria']??$rows[0]['medio']??'')!==self::key($expected)
                    ||(int)($rows[0]['total']??-1)!==(int)$n)return [];
            }
        }
        $control=self::control($d,(int)$n,(int)$t);
        if($control)return ['calls'=>(int)$n,'tasks'=>(int)$t]+$control;
        $merit=$d['tickets_merecian']??null;
        $discard=is_numeric($merit)&&$merit>=$t&&$merit<=$n?(int)($n-$merit):null;
        return ['calls'=>(int)$n,'tasks'=>(int)$t,'discard'=>$discard,'pending'=>$discard===null?null:$n-$t-$discard];
    }

    /** Visitas por portal ya contadas en Reportes. Vacío si la ruta no está o no tiene calendario. */
    public static function visits(array $raw):array
    {
        if(($raw['estado']??'')!=='disponible'||!is_array($raw['canales']??null))return [];
        $out=array_fill(0,count(self::MEDIA),null);
        foreach($raw['canales'] as $c){
            foreach(self::MEDIA as $i=>$name){
                if(self::key((string)($c['canal']??''))!==self::key($name))continue;
                // null = el calendario no cubre el período; no es cero.
                if(!is_int($c['realizadas']??null))continue;
                $out[$i]=['searches'=>(int)$c['busquedas'],'visited'=>(int)$c['busquedas_con_realizada'],'events'=>$c['realizadas'],
                    'fallback'=>(int)$c['busquedas']-(int)$c['canal_confirmado'],'canceled'=>(int)$c['canceladas'],'open'=>(int)$c['sin_cerrar'],'closed'=>(int)$c['cerraron']];
            }
        }
        return $out;
    }

    /**
     * Estados que calcula Reportes desde la API 1.53.0 (control_descartes). Una solicitud pendiente no es un descarte.
     * Vacío si no viene o no cuadra con las llamadas: se usa el cálculo anterior.
     */
    public static function control(array $d,int $calls,int $tasks):array
    {
        $c=$d['control_descartes']??null;
        $n=$c['total']??null;
        if(!is_array($n))return [];
        foreach(['recibidas','con_tarea','pendientes','descartes_validados','historicos_sin_causa'] as $k)if(!is_int($n[$k]??null)||$n[$k]<0)return [];
        if($n['recibidas']!==$calls||$n['con_tarea']!==$tasks||$n['con_tarea']+$n['pendientes']+$n['descartes_validados']+$n['historicos_sin_causa']!==$calls)return [];
        // Sin ningún descarte registrado con la regla nueva los controles quedan sin base, nunca en cero.
        $registered=($c['cobertura']['con_registro']??0)>0;
        $rate=fn(string $k)=>is_numeric($n['tasas'][$k]??null)?(float)$n['tasas'][$k]:null;
        return ['discard'=>$n['descartes_validados']+$n['historicos_sin_causa'],'pending'=>$n['pendientes'],
            'validated'=>$n['descartes_validados'],'historic'=>$n['historicos_sin_causa'],
            'controls'=>['evidence'=>$rate('causa_documentada'),'actions'=>$rate('correcciones_a_tiempo'),
                'unassigned'=>$registered?($n['pendientes_sin_responsable']??null):null,'visits'=>$registered?($n['visitas_sin_gestion']??null):null,
                'registered'=>(int)($c['cobertura']['con_registro']??0)],
            'causes'=>array_values(array_map(fn($x)=>['code'=>$x['causa'],'name'=>$x['nombre']??$x['causa'],'closes'=>!empty($x['cierra']),
                'validated'=>(int)($x['validados']??0),'pending'=>(int)($x['pendientes']??0)],$c['por_causa']??[])),
            'cut'=>$c['corte']??null];
    }

    public static function review17(array $row):array
    {
        $base=$row['descartes_validados']??null;
        $rate=$row['tasas']['causa_documentada']??null;
        $just=$row['descartes_justificados']??null;
        $visits=$row['visitas_descartadas']??null;
        $missing=$row['visitas_descartadas_sin_revision']??null;
        $valid=static fn($n,$max)=>is_int($n)&&is_int($max)&&$n>=0&&$n<=$max;
        $pct=null;
        if(is_int($base)&&$base>0){
            if($valid($just,$base))$pct=100*$just/$base;
            elseif($just===null&&is_numeric($rate)&&$rate>=0&&$rate<=100)$pct=(float)$rate;
        }
        if(!$valid($visits,$base))$visits=null;
        if(!$valid($missing,$visits))$missing=null;
        return ['percent'=>$pct,'visits'=>$visits,'missing'=>$missing];
    }

    public static function monthly(int $year,int $m,bool $sales,?int $portal):array
    {
        $topic=$sales?'Venta':'Arriendo';
        $name=$portal===null?'':self::MEDIA[$portal];
        $q=['route'=>'llamadas/estadisticas','motivo'=>$topic,'medio'=>$name,'ligero'=>1,'include_advanced'=>0,
            'year'=>$year,'month_from'=>$m,'month_to'=>$m];
        if($portal===null)unset($q['medio']);
        $raw=AdvisorReview::readSeries(['all'=>$q,'excluded'=>['merece_ticket'=>0]+$q]);
        $summary=self::calls($raw['all']??[],$name,$topic);
        if(!$summary)return [];
        if(isset($summary['controls'])){
            $people=array_map(fn($p)=>['name'=>(string)$p['nombre'],'calls'=>(int)$p['recibidas'],'tasks'=>(int)$p['con_tarea'],
                'discard'=>$p['descartes_validados']+$p['historicos_sin_causa'],'pending'=>(int)$p['pendientes'],'validated'=>(int)$p['descartes_validados']]+($portal===null?self::review17($p):[]),
                $raw['all']['data']['control_descartes']['por_funcionario']??[]);
            $ok=array_sum(array_column($people,'calls'))===$summary['calls'];
            if($portal===null){
                foreach(['tasks','discard','validated','pending'] as $key)if(array_sum(array_column($people,$key))!==$summary[$key])$ok=false;
            }
            return $summary+['people'=>$ok?$people:[]];
        }
        $excluded=self::calls($raw['excluded']??[],$name,$topic);
        $split=isset($summary['discard'])&&($excluded['calls']??null)===$summary['discard']&&$excluded['tasks']===0;
        $people=[];
        foreach(['all','excluded'] as $part){
            if($part==='excluded'&&!$split)continue;
            foreach($raw[$part]['data']['por_funcionario']??[] as $r){
                $id=(string)($r['funcionario']??'');
                $label=$r['nombre']??$r['nombre_funcionario']??$id;
                if(!is_string($label)||!trim($label)||is_numeric($label))$label=(int)$id?'Consultor #'.$id:'Sin asignar';
                $key=$id?:$label;
                $people[$key]??=['name'=>$label,'calls'=>0,'tasks'=>0,'discard'=>$split?0:null];
                if($part==='excluded')$people[$key]['discard']+=(int)$r['total'];
                else{
                    $people[$key]['calls']+=(int)$r['total'];
                    $people[$key]['tasks']+=(int)($r['tareas']??0);
                }
            }
        }
        if(!$split&&$summary['pending']===0){
            foreach($people as &$p)$p['discard']=$p['calls']-$p['tasks'];
            unset($p);
        }
        $ok=true;
        foreach($people as $p)if($p['calls']<$p['tasks']+($p['discard']??0)||$p['discard']<0)$ok=false;
        foreach(['calls','tasks','discard'] as $key)if(isset($summary[$key])&&array_sum(array_column($people,$key))!==$summary[$key])$ok=false;
        return $summary+['people'=>$ok?array_values($people):[]];
    }

    public static function load(string $from,string $to,bool $sales,string $part):array
    {
        $year=(int)substr($from,0,4);
        $a=(int)substr($from,5);
        $b=(int)substr($to,5);
        $out=[];
        if($part==='visits'){
            $q=['route'=>'reportes/portales/visitas','rol'=>'gerencia','tema'=>$sales?'Venta':'Arriendo','desde'=>$from,'hasta'=>$to];
            $visits=self::visits(AdvisorReview::readSeries(['v'=>$q])['v']??[]);
            if($visits)return $visits;
            // Reportes anterior a la 1.53.0: se arma con el detalle de tareas.
            $data=MarketDemandProfile::load($year,$a,$b,$sales,true)['search']['behavior']??[];
            foreach(self::MEDIA as $i=>$name){
                $out[$i]=null;
                foreach($data['media']??[] as $source=>$counts){
                    if(self::key($source)!==self::key($name))continue;
                    if(isset($data['socialVisits'][$source]))$out[$i]=[
                        'searches'=>array_sum($counts),'visited'=>$data['visitedSearches'][$source]??0,
                        'events'=>$data['socialVisits'][$source],'fallback'=>$counts['task']];
                }
            }
            return $out;
        }
        $topic=$sales?'Venta':'Arriendo';
        $queries=[];
        foreach(self::MEDIA as $i=>$name)$queries['c'.$i]=['route'=>'llamadas/estadisticas','motivo'=>$topic,
            'medio'=>$name,'ligero'=>1,'include_advanced'=>0,'year'=>$year,'month_from'=>$a,'month_to'=>$b];
        $period=['rol'=>'gerencia','tema'=>$topic,'desde'=>$from,'hasta'=>$to];
        $queries['origen']=['route'=>'reportes/portales/origen']+$period;
        $queries['resultados']=['route'=>'reportes/portales/resultados']+$period;
        $raw=AdvisorReview::readSeries($queries);
        foreach(['origen','resultados'] as $tab)$reports[$tab]=MarketPortals::report($queries[$tab],$raw[$tab]??[])['data']??[];
        foreach(self::MEDIA as $i=>$name){
            $row=self::calls($raw['c'.$i]??[],$name,$topic);
            foreach($reports['origen']['canales']??[] as $c){
                if(self::key($c['canal']??'')!==self::key($name))continue;
                $row['searches']=$c['primero']??null;
                $row['wins']=$sales?($c['vendidas']??$c['entregas']??null):($c['entregas']??null);
            }
            foreach($reports['resultados']['portales']??[] as $c){
                if(self::key($c['nombre']??$c['portal']??'')!==self::key($name))continue;
                if(!empty($c['costo_distribuido'])&&empty($c['carga']['pendientes'])&&is_numeric($c['costo']??null))$row['cost']=$c['costo'];
            }
            $out[]=$row;
        }
        return $out;
    }
}
