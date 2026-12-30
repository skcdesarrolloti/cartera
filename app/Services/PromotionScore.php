<?php
declare(strict_types=1);
namespace App\Services;

/** Simulación de gestión. No guarda resultados ni modifica Compensación. */
final class PromotionScore
{
    private const PILOT_RATE=70;
    // Propuesta de planeación por vigencia, independiente de Compensación.
    private const OWNER_PLAN=[2027=>['qualified'=>577,'captures'=>400]];

    /** Subconjunto de la propuesta anual de Arriendos. No alimenta el puntaje. */
    public static function demandPilot(int $year):array
    {
        $annual=self::OWNER_PLAN[$year]??null;
        if(!$annual)return [];
        $lines=[
            ['Canon promedio','Propietarios de apartamentos en Manga y Crespo',8],
            ['Volumen','Apartamentos en Blas de Lezo',6],
            ['Estratos altos','Zona norte, Bocagrande y Castillogrande',6],
            ['Diversificación','Locales, oficinas y bodegas',5],
        ];
        $monthly=array_sum(array_column($lines,2));
        $captures=(int)ceil($monthly*self::PILOT_RATE/100);
        $cycles=3;
        $kpis=[
            ['Eficacia','Oportunidades calificadas del piloto ÷ meta mensual de '.$monthly,'100 %'],
            ['Eficiencia','Oportunidades calificadas ÷ contactos únicos de propietarios del piloto','≥ 70 %'],
            ['Efectividad','Oportunidades que lograron captación ÷ oportunidades calificadas de la misma cohorte','≥ '.self::PILOT_RATE.' %'],
            ['Productividad','Captaciones únicas originadas por el piloto en el mes',$captures.' captaciones'],
        ];
        return compact('year','annual','lines','monthly','captures','cycles','kpis')+['quality'=>95];
    }

    public static function ownerPlan(int $year,array $goals,int $month,int $end=12):array
    {
        $annual=self::OWNER_PLAN[$year]??null;
        if(!$annual)return [];
        $weights=[];
        for($n=1;$n<=12;$n++){
            $v=$goals[$n][5]??null;
            if(!is_numeric($v)||$v<0)return [];
            $weights[]=(int)$v;
        }
        if(array_sum($weights)<$annual['captures'])return [];
        $out=[];
        foreach($annual as $key=>$amount){
            $series=AdvisorReview::spread($amount,$weights);
            $out[$key]=$month?$series[$month-1]:array_sum(array_slice($series,0,$end));
        }
        return $out+['annual'=>$annual];
    }

    public static function load(int $year,int $month,int $cut,bool $scoreOnly=false):array
    {
        $end=$month?:$cut;
        $queries=[
            'slots'=>['route'=>'reportes/portales/cupos','rol'=>'gerencia'],
            'profile'=>['route'=>'compensacion/variables','perfil'=>'promocion'],
            'assigned'=>['route'=>'ejecucion/mensual','year'=>$year,'area'=>'Arrendamientos','categoria'=>'Arriendo','tipo'=>'Tareas Asignadas en Arriendo','tipo_valor'=>'cantidad'],
            'value'=>['route'=>'ejecucion/mensual','year'=>$year,'area'=>'Arrendamientos','categoria'=>'Arriendo','tipo'=>'Numero de negocios','tipo_valor'=>'valor']
        ];
        if($scoreOnly)unset($queries['slots']);
        if(!$scoreOnly&&$year>=2027)$queries['priorCaptures']=['route'=>'ejecucion/mensual','year'=>$year-1,'area'=>'Arrendamientos','categoria'=>'Arriendo','tipo'=>'Captaciones','tipo_valor'=>'cantidad'];
        if($year>=2027)$queries['priorAssigned']=['year'=>$year-1]+$queries['assigned'];
        if(!$scoreOnly&&$end&&$end<=$cut){
            $date=sprintf('%04d-%02d-01',$year,$end);
            $queries['staff']=['route'=>'funcionarios/list'];
            $queries['groups']=['route'=>'funcionarios/globales'];
            foreach(['avisos','tickets'] as $type){
                $queries[$type]=['route'=>'historial','tipo'=>$type,'fecha_inicio'=>$date,
                    'fecha_fin'=>date('Y-m-t',strtotime($date)),'fecha_ref'=>date('Y-m-t',strtotime($date)),'fallback_forward'=>0];
            }
            $queries['tickets']['temas']='Arriendo,Venta';
        }
        return AdvisorReview::readSeries($queries);
    }

    public static function history15(int $year,int $cut,array $retry=[]):array
    {
        if(!$cut)return [];
        $queries=['staff'=>['route'=>'funcionarios/list'],'groups'=>['route'=>'funcionarios/globales']];
        for($i=1;$i<=$cut;$i++){
            $start=sprintf('%04d-%02d-01',$year,$i);
            $end=date('Y-m-t',strtotime($start));
            foreach(['avisos','tickets'] as $type){
                $queries[$type.$i]=['route'=>'historial','tipo'=>$type,'fecha_inicio'=>$start,
                    'fecha_fin'=>$end,'fecha_ref'=>$end,'fallback_forward'=>0];
            }
            $queries['tickets'.$i]['temas']='Arriendo,Venta';
        }
        foreach(['arriendo','venta'] as $line)$queries[$line]=['route'=>'reportes/mercadeo/oportunidades',
            'linea'=>$line,'fecha_base'=>'creada_en','desde'=>"$year-01-01",'hasta'=>$end,
            'limite'=>1,'rol'=>'gerencia','incluir_resumen'=>1];
        $queries=['arriendo'=>$queries['arriendo'],'venta'=>$queries['venta']]+$queries;
        if($retry)$queries=array_intersect_key($queries,array_fill_keys(array_merge(['staff','groups'],$retry),true));
        $raw=$status=[];
        foreach(array_chunk($queries,4,true) as $batch){
            foreach(ReportesApi::many($batch,4,20) as $key=>[$body,$http]){
                $status[$key]=$http;
                if($http!==200)continue;
                $item=json_decode($body,true);
                if(($item['success']??false)===true)$raw[$key]=$item;
            }
        }
        $missing=array_keys(array_diff_key($queries,$raw));
        $ids=self::team($raw);
        $retryKeys=array_values(array_diff($missing,['staff','groups']));
        if(!$ids&&array_intersect($missing,['staff','groups']))$retryKeys=array_keys($queries);
        $photos=$owners=$notes=$issues=[];
        for($i=1;$i<=$cut;$i++){
            $day=date('Y-m-t',strtotime(sprintf('%04d-%02d-01',$year,$i)));
            foreach(['avisos_retoque','avisos','tickets'] as $type){
                $issue='';
                $photos[$i][]=self::photo($raw[($type==='tickets'?'tickets':'avisos').$i]??[],$ids,$day,$type,$issue);
                $k=($type==='tickets'?'tickets':'avisos').$i;
                if(!isset($raw[$k])&&isset($status[$k]))$issue=$status[$k]===200?'Respuesta inválida':'Reportes HTTP '.$status[$k];
                $issues[$i][]=$issue;
            }
        }
        foreach(['arriendo','venta'] as $line){
            $report=$raw[$line]??[];
            $owners[$line]=self::cohorts15($report,$year,$cut,$line);
            if(!$owners[$line]){
                $notes[$line]=match(true){
                    in_array($status[$line]??0,[401,403],true)=>'Reportes requiere acceso autorizado a oportunidades (HTTP '.$status[$line].').',
                    !$report=>'Sin informe válido de oportunidades'.(isset($status[$line])?' (HTTP '.$status[$line].').':'.'),
                    empty($report['resumen']['cohorte'])=>'La fuente no entregó el desglose mensual de oportunidades.',
                    ($report['filters']['linea']??null)!==$line=>'La fuente no confirmó la operación solicitada.',
                    default=>'Revisar meses y conteos de oportunidades. La base no pudo conciliarse con el total informado.'
                };
            }
        }
        return compact('photos','owners','notes','issues','retryKeys');
    }

    public static function cohorts15(array $report,int $year,int $cut,string $line):array
    {
        if(($report['filters']['linea']??null)!==$line)return [];
        $s=$report['resumen']??[];
        if(($s['fecha_base']??'creada_en')!=='creada_en')return [];
        $out=[];$reported=0;
        foreach($s['cohorte']??[] as $r){
            if(!preg_match('/^(\d{4})-(\d{1,2})(?:-01)?$/D',$r['mes']??'',$parts))return [];
            $month=(int)$parts[2];
            if($month<1||$month>12)return [];
            foreach(['oportunidades','calificadas','captadas','publicadas'] as $key){
                $v=$r[$key]??null;
                if(!is_numeric($v)||$v<0||(int)$v!=$v||$v>$r['oportunidades'])return [];
                if($key==='oportunidades')$reported+=(int)$v;
                if((int)$parts[1]!==$year||$month>$cut)continue;
                $out[$month][$key]=($out[$month][$key]??0)+(int)$v;
            }
        }
        return $reported==($s['total']['oportunidades']??-1)?$out:[];
    }

    private static function team(array $data):array
    {
        $members=[];
        foreach($data['staff']['funcionarios']??[] as $employee){
            $role=str_replace('ó','o',mb_strtolower(trim($employee['nombre_cargo']??'')));
            if(($employee['activo']??'')==='Si'&&$role==='asistente de promocion y colocacion')
                $members[]=(int)$employee['id_empleado'];
        }
        if(count($members)!==1)return [];
        $teams=[];
        foreach($data['groups']['groups']??[] as $group){
            if(($group['activo']??'')==='Si'&&(int)$group['id_empleado_global']===$members[0])
                $teams[]=array_unique(array_map('intval',$group['ids_funcionarios']));
        }
        return count($teams)===1?$teams[0]:[];
    }

    private static function photo(array $photo,array $ids,string $date,string $key,string &$issue=''):?array
    {
        if(!$ids){$issue='Equipo sin validar';return null;}
        if(!$photo){$issue='Sin respuesta de la fuente';return null;}
        if(($photo['fecha_snapshot_ref']??null)!==$date){$issue='Falta el corte exacto';return null;}
        $seen=[];$ok=$total=0;
        foreach($photo['data']??[] as $row){
            $id=(int)$row['id_empleado'];
            if(!in_array($id,$ids,true))continue;
            if(isset($seen[$id])){$issue='Funcionario duplicado';return null;}
            if(($row['fecha_snapshot']??null)!==$date){$issue='Fecha individual distinta';return null;}
            $seen[$id]=true;
            [$a,$b]=match($key){
                'avisos_retoque'=>[$row['retoques']['ok']??null,$row['retoques']['total']??null],
                'avisos'=>[$row['total_colocados']??null,$row['total_deseados']??null],
                'tickets'=>[$row['cumple']??null,$row['total']??null],
            };
            if(!is_numeric($a)||!is_numeric($b)||$a<0||$a>$b||(int)$a!=$a||(int)$b!=$b){$issue='Conteos inconsistentes';return null;}
            $ok+=(int)$a;$total+=(int)$b;
        }
        if(count($seen)!==count($ids)){$issue='Equipo incompleto';return null;}
        if(!$total){$issue='Sin casos';return null;}
        return [$ok,$total];
    }

    public static function pilot(array $goals,array $prior,int $lastClosed,int $month,int $end):array
    {
        $history=[];
        foreach($prior as $item){
            $n=(int)($item['month']??0);
            if($n<1||$n>$lastClosed)continue;
            if(isset($history[$n])||!is_numeric($item['ejecutado']??null)||$item['ejecutado']<0)return [];
            $history[$n]=(int)$item['ejecutado'];
        }
        $qualified=$published=$budget=$reference=0;
        $estimated=false;
        for($n=$month?:1;$n<=($month?:$end);$n++){
            $target=$goals[$n][5]??null;
            if(!is_numeric($target)||$target<=0)return [];
            $base=$history[$n]??null;
            if($base===null){
                if($n!==12||$lastClosed!==11||count($history)!==11)return [];
                $base=(int)round(array_sum($history)/11);
                $estimated=true;
            }
            $budget+=$target;
            $reference+=$base;
            $gap=max(0,$target-$base);
            $published+=$gap;
            $qualified+=(int)ceil(100*$gap/self::PILOT_RATE);
        }
        return compact('qualified','published','budget','reference','estimated')+['rate'=>self::PILOT_RATE];
    }

    public static function build(array $data,int $year,int $month,int $cut,array $goals=[]):array
    {
        $end=$month?:$cut;
        $closed=$end>0&&$end<=$cut;
        $date=$closed?date('Y-m-t',strtotime(sprintf('%04d-%02d-01',$year,$end))):'';
        $ids=self::team($data);
        $threshold=[];
        foreach($data['profile']['variables']??[] as $var){
            if(!empty($var['activa'])&&is_numeric($var['historialThreshold']??null))
                $threshold[$var['historialTipo']??'']=(float)$var['historialThreshold'];
        }
        $rows=[];
        $add=static function($name,$weight,$target,$actual,$unit,$pending='',$base='',$provisional=false)use(&$rows,$closed){
            if(!$closed)$actual=null;
            $status=!$closed?'Por cerrar':($pending?:($target<=0?'Sin meta':($actual===null?'Sin base':'')));
            $points=$status===''?min(1,$actual/$target)*$weight:null;
            $rows[]=compact('name','weight','target','actual','unit','status','points','base','provisional');
        };
        foreach(['avisos_retoque'=>['Retoques al día',25],'avisos'=>['Avisos nuevos',10],'tickets'=>['Tickets al día',10]] as $key=>[$label,$weight]){
            $pair=$closed?self::photo($data[$key==='tickets'?'tickets':'avisos']??[],$ids,$date,$key):null;
            $add($label,$weight,$threshold[$key]??null,$pair?100*$pair[0]/$pair[1]:null,'%',
                '',$pair?implode(' de ',$pair):'');
        }
        $pilot=$year>=2027?self::pilot($goals,$data['priorCaptures']['items']??[],StrategicObjectivesService::closedMonth($year-1),$month,$cut?:12):[];
        $proposal=self::ownerPlan($year,$goals,$month,$cut?:12);
        $add('Propietarios calificados por Mercadeo',15,$proposal['qualified']??null,null,'','Falta atribución','',(bool)$proposal);
        $add('Publicaciones originadas por Mercadeo',15,null,null,'','Sin meta de publicación');
        foreach(['assigned'=>['Tareas asignadas en arriendo',10,''],'value'=>['Valor de colocaciones · compartido',15,'$']] as $key=>[$name,$weight,$unit]){
            $values=[];
            foreach($data[$key]['items']??[] as $item){
                $n=(int)$item['month'];
                if(isset($values[$n])){$values=[];break;}
                $values[$n]=$item;
            }
            $sum=static function(string $field)use($values,$end,$month,$closed){
                $sum=0;
                for($n=$month?:1;$n<=($closed?$end:($month?:12));$n++){
                    if(!is_numeric($values[$n][$field]??null)||($field==='meta'&&$values[$n][$field]<=0))return null;
                    $sum+=$values[$n][$field];
                }
                return $sum;
            };
            $target=$sum('meta');
            $provisional=false;
            if($key==='assigned'&&$year>=2027&&$target===null){
                $previous=[];
                foreach($data['priorAssigned']['items']??[] as $item){
                    $n=(int)$item['month'];
                    if(isset($previous[$n])){$previous=[];break;}
                    if($n<=StrategicObjectivesService::closedMonth($year-1)&&is_numeric($item['ejecutado']??null)&&$item['ejecutado']>=0)
                        $previous[$n]=(int)$item['ejecutado'];
                }
                if(count($previous)===11&&!isset($previous[12]))$previous[12]=(int)round(array_sum($previous)/11);
                $floor=0;
                for($n=$month?:1;$n<=($month?:($cut?:12));$n++){
                    if(!isset($previous[$n])){$floor=0;break;}
                    $floor+=$previous[$n];
                }
                if($floor>0){$target=$floor;$provisional=true;}
            }
            $add($name,$weight,$target,$closed?$sum('ejecutado'):null,$unit,$provisional?'Por aprobar':'','',$provisional);
        }
        $points=$covered=0;
        foreach($rows as $row)if($row['points']!==null){
            $points+=$row['points'];$covered+=$row['weight'];
        }
        return compact('rows','points','covered','date','pilot');
    }
}
