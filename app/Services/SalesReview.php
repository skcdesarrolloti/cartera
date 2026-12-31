<?php
declare(strict_types=1);
namespace App\Services;

final class SalesReview
{
    // Consultores externos de Ventas que participan incluso sin tickets del período.
    public const EXTERNAL=[1223=>'Ciro Castillo Cabarcas',1225=>'Nancy Pizarro Escobar'];
    private const METRICS=[
        19=>'Precaptaciones',21=>'Captaciones',29=>'Oferta inmobiliaria',20=>'Club PPH',
        32=>'Tareas asignadas en colocacion',25=>'Numero de negocios',26=>'Valores de negocios'
    ];

    private const EXTRA=[
        57=>'Efectividad de precaptación',22=>'Actualizaciones',27=>'Avisos nuevos',
        23=>'Recaptaciones',31=>'Tareas de captación'
    ];

    public static function servicePilot():string
    {
        $steps=[];
        foreach(DemandRecovery::SALES as $name=>[, $limit])if($limit)$steps[]=mb_strtolower($name).' '.($limit/60).' h';
        return 'Piloto en horas hábiles · '.implode(' · ',$steps).'.';
    }

    public static function portalAccess(array $auth):bool
    {
        $id=(int)($auth['id_empleado']??0);
        if($id<=0)return false;
        $supervisors=array_map('trim',explode(',',(string)getenv('CARTERA_DEMANDA_SUPERVISORES')));
        if(in_array((string)$id,$supervisors,true))return true;
        $role=trim($auth['cargo']??'');
        return preg_match('/^(?:supervisor(?:a)?(?: (?:comercial|de ventas?|de arriendos?))?|(?:(?:asistente|analista|coordinador(?:a)?|director(?:a)?|auxiliar|jefe|profesional|responsable) de )?(?:mercadeo|marketing|promoci[oó]n y colocaci[oó]n))$/iu',$role)===1;
    }

    public static function marketing(array $auth):bool
    {
        return DemandJourney::manager($auth)||self::portalAccess($auth)||in_array(mb_strtolower(trim($auth['cargo']??'')),['mercadeo','marketing'],true);
    }

    public static function personalLine(array $auth):?string
    {
        if(self::marketing($auth))return null;
        return isset(self::EXTERNAL[(int)($auth['id_empleado']??0)])||preg_match('/\bventas?\b/iu',$auth['cargo']??'')?'venta':'arriendo';
    }

    public static function load(int $year,int $month,int $id):array
    {
        $cut=StrategicObjectivesService::closedMonth($year);
        $queries=['staff'=>['route'=>'funcionarios/list'],'plans'=>['route'=>'presupuestos/list','year'=>$year,'sin_cache'=>1]];
        if($id)foreach(['sale'=>'Venta','mixed'=>'Arriendo/Venta'] as $key=>$category)
            $queries[$key]=['route'=>'reportes/oferta','year'=>$year,'id_empleado'=>$id,'categoria'=>$category];
        if($cut){
            $queries+=PrecaptureFlow::queries($year);
            $queries['tickets']=['route'=>'reportes/tickets','year'=>$year,'tema'=>'Venta','month_from'=>1,'month_to'=>$cut];
            if($month<=$cut)foreach(self::METRICS as $code=>$label){
                // Las consultas por funcionario pueden contener movimientos de otros asesores.
                if(in_array($code,[20,29,32],true))continue;
                $queries[$code]=['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>$label,'tipo_valor'=>$code===26?'valor':'cantidad',
                    'area'=>'Ventas','categoria'=>'Venta','incluir_detalle'=>1];
            }
        }
        if($cut&&$month&&$month<=$cut)$queries['monthTickets']=['route'=>'reportes/tickets','year'=>$year,'tema'=>'Venta','month'=>$month];
        $sources=[];
        foreach(ReportesApi::many($queries) as $key=>[$body,$http]){
            $response=json_decode((string)$body,true);
            if($http===200&&(ReportesApi::valid($response)||($key==='conversion'&&isset($response['filas_registro']))))$sources[$key]=$response;
        }
        return self::build($sources,$year,$month,$cut,$id);
    }

    public static function planned(array $rows,string $area):array
    {
        $ids=[];
        foreach($rows as $row){
            $id=(int)($row['id_empleado']??0);
            $value=$row['value']??$row[($row['tipo_valor']??'')==='valor'?'amount':'cantidad']??null;
            if($id<=0||$id===2998||($row['area']??'')!==$area||(int)($row['year']??0)!==2027
                ||(int)($row['month']??0)<1||(int)$row['month']>12||!is_numeric($value)||$value<=0)continue;
            if($area==='Arrendamientos'&&!isset(AdvisorGrowth::TASKS[$id]))continue;
            $ids[$id]=true;
        }
        return $ids;
    }

    public const SUPPORT='Alianza comercial · acordar oportunidades, apoyo en visitas y próximo contacto. Revisar avances frente a lo pactado, sin aplicar cuotas ni plazos del personal.';

    public static function roster(array $staff,array $history=[]):array
    {
        $team=[];
        foreach($staff as $person){
            $key=(int)$person['id_empleado'];
            $role=$person['nombre_cargo']??'';
            $external=isset(self::EXTERNAL[$key])||(isset($history[$key])&&preg_match('/consultor[ií]a comercial/iu',$role));
            if($key&&($external||preg_match('/consultor[a]? de ventas?\b/iu',$role)))
                $team[$key]=['name'=>$person['nombre'].(isset(self::EXTERNAL[$key])?' · alianza':($external?' · externo':''))];
        }
        return $team;
    }

    public static function build(array $sources,int $year,int $month,int $cut,int $id):array
    {
        $team=$history=$rows=[];
        foreach($sources['tickets']['por_funcionario']??[] as $person){
            $history[(int)($person['id_empleado']??0)]=true;
        }
        $team=self::roster($sources['staff']['funcionarios']??[],$history);
        $scope=null;
        if($year===2027){
            $scope=self::planned($sources['plans']['presupuestos']??[],'Ventas');
            $team=array_intersect_key($team,$scope);
            $scope=array_fill_keys(array_keys($team),true);
        }
        $end=$month?:($cut?:12);
        $period=$month?[$month]:range(1,$end);
        $available=is_array($sources['plans']['presupuestos']??null);
        $monthly=$assigned=$missing=$schedule=[];
        $labels=[25=>'Negocios',26=>'Valor de ventas (COP)',32=>'Tareas de colocación']+self::METRICS+self::EXTRA;
        foreach($sources['plans']['presupuestos']??[] as $p){
            $key=(int)$p['id_empleado'];
            $n=(int)$p['month'];
            $code=(int)$p['id_tipo'];
            if($scope!==null&&!isset($scope[$key]))continue;
            if($p['area']!=='Ventas'||(int)$p['year']!==$year||($id&&$key!==$id)||$n<1||$n>12||!isset($labels[$code]))continue;
            $value=$p[$p['tipo_valor']==='valor'?'amount':'cantidad']??null;
            if(is_numeric($value))$monthly[$code][$n][$key]=(float)$value;
        }
        $people=array_map(static fn($person)=>$person['name'],$team);
        if($id)$people=array_intersect_key($people,[$id=>true]);
        $references=[];
        foreach($monthly[57]??[] as $n=>$amounts){
            if(count(array_unique($amounts))===1)$references[$n]=reset($amounts);
        }
        $flow=PrecaptureFlow::build($sources,$year,$end,$cut,$people,$references)+['company'=>!$id];
        foreach(self::METRICS+self::EXTRA as $code=>$label){
            $format=static fn($v)=>$v===null?'Pendiente':($code===26?'$ ':'').number_format($v,$code===57?2:0,',','.').($code===57?' %':'');
            $goals=[];
            foreach($monthly[$code]??[] as $n=>$amounts){
                $goals[$n]=$code===57?(count(array_unique($amounts))===1?reset($amounts):null):array_sum($amounts);
                $schedule[$code][$n]=$goals[$n]===null?'Ver por consultor':$format($goals[$n]);
            }
            $selected=array_intersect_key($goals,array_flip($period));
            $goal=$code===57?($goals[$end]??null):($selected?array_sum($selected):null);
            if($selected)$assigned[$code]=$labels[$code];
            else $missing[$code]=$labels[$code];
            $actual=$code===57?$flow['series'][$end][0]:self::result($sources,$code,$period,$cut,$id,$month,$scope);
            $rows[$code]=[$labels[$code],$selected?($code===57&&array_key_exists($end,$selected)&&$goal===null?'Ver por consultor':$format($goal)):($available?'Sin asignar':'Sin conexión'),
                $format($actual),$goal&&$actual!==null?number_format(100*$actual/$goal,1,',','.').' %':'—',
                $goal&&$actual!==null?$format(max(0,$goal-$actual)):'—'];
        }
        $byCode=$rows;
        $rows=array_values($rows);
        $caption=($month?AdvisorReview::MONTHS[$month]:($cut?'Enero a '.mb_strtolower(AdvisorReview::MONTHS[$cut]):'Plan anual')).' '.$year;
        $portfolio=[];
        if($id){
            foreach($sources['sale']['inventario_actual']??[] as $stock){
                if((int)$stock['id_funcionario']!==$id)continue;
                $portfolio['rentalCount']=(int)$stock['arriendo'];
                $portfolio['sale']=(int)$stock['venta'];
                $portfolio['missing']=max(0,$portfolio['sale']-(int)$stock['venta_n']);
            }
            foreach(['sale','mixed'] as $key){
                $totals=$sources[$key]['por_tipo_negocio_historico']??[];
                if(count($totals)!==1||($key==='sale'&&(int)$totals[0]['total']!==($portfolio['sale']??null)))continue;
                if($key==='mixed'&&(int)$totals[0]['total']>($portfolio['rentalCount']??0))continue;
                $zones=$sources[$key]['por_barrio_historico']??[];
                if(array_sum(array_column($zones,'total'))!==(int)$totals[0]['total'])continue;
                $portfolio[$key.'Zones']=array_slice($zones,0,4);
            }
        }
        $advisor=$id;
        return compact('flow','month','advisor','portfolio','team','rows','caption','available','assigned','missing','schedule','byCode','labels','end','cut');
    }

    public static function pdf(array $report,int $id,array $requests):string
    {
        if(!$id||!isset($report['team'][$id])||($report['advisor']??null)!==$id)throw new \InvalidArgumentException('Se necesita un informe individual.');
        $pages=[];$page='';$y=0;
        $put=static function(int $x,int $top,string $s,int $size=10,bool $bold=false,string $color='0.08 0.21 0.31')use(&$page){
            $s=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',preg_replace('/[\x00-\x1F]/u',' ',$s));
            $page.="$color rg BT /".($bold?'F2':'F1')." $size Tf $x $top Td (".strtr($s,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).") Tj ET\n";
        };
        $start=static function()use(&$pages,&$page,&$y,$report,$id,$put){
            if($page!=='')$pages[]=$page;
            $page="0.045 0.16 0.26 rg 0 743 595 99 re f\n0 0.58 0.49 rg 34 743 90 5 re f\n";
            $put(34,806,'SKC   /   VENTAS      ·      '.$report['caption'],11,true,'0.58 0.9 0.84');
            $put(34,771,mb_strimwidth($report['team'][$id]['name'],0,48,'…'),17,true,'1 1 1');
            AdvisorVisual::footer($page,$put,isset(self::EXTERNAL[$id]));
            $put(34,36,'Uso individual     /     Ventas     /     Página '.(count($pages)+1),9);
            $y=704;
        };
        $text=static function(string $s,bool $heading=false)use(&$y,$put,$start){
            if($heading&&$y<110)$start();
            foreach(explode("\n",wordwrap(preg_replace('/\s+/u',' ',$s),$heading?60:86,"\n",true)) as $line){
                if($y<56)$start();
                $put(34,$y,$line,$heading?13:10,$heading,$heading?'0 0.4 0.36':'0.08 0.21 0.31');$y-=16;
            }
            $y-=8;
        };
        $start();
        $text('Metas y resultados',true);
        $rows=[['Actividad','Meta','Resultado','Ejecución','Faltan']];
        foreach($report['rows'] as $row)if($row[1]!=='Sin asignar'||$row[2]!=='Pendiente')$rows[]=$row;
        foreach($rows as $i=>$row){
            $page.=($i?'0.94 0.97 0.98':'0.84 0.92 0.96')." rg 34 ".($y-8)." 527 22 re f\n";
            foreach($row as $j=>$v)$put([40,200,302,400,462][$j],$y,$v,9,!$i||!$j);
            if($i&&($pct=AdvisorVisual::value($row[3]))!==null)
                AdvisorVisual::bar($page,400,$y-8,52,$pct/100,1.5,true);
            $y-=24;
        }
        $text('La marca indica la meta. Las barras llegan hasta el 150 %. Repite lo que te ayudó a cerrar y elige una oportunidad pendiente para la próxima llamada.');
        if(!$report['assigned'])$text($report['available']?'Sin metas asignadas en este período.':'Presupuesto pendiente de consulta.');
        $text('Se evalúan meses cerrados. Los datos pendientes no se cuentan como cero.');
        if(isset($report['flow'])){
            $flow=$report['flow'];
            $text('Precaptaciones por origen · todas las modalidades',true);
            $sets=['Acumulado'=>$flow['totals']];
            if($report['month'])$sets['Solo el mes']=$flow['months'][$report['month']];
            foreach($sets as $label=>$counts){
                [$a,$b]=PrecaptureFlow::rates($counts);
                $text($label.' · Registradas '.($counts['total']??'—').' · Con tarea '.($counts['convertidas']??'—').' ('.$a.') · Publicadas '.($counts['publicadas']??'—').' ('.$b.')');
            }
            $text('Con tarea / registradas y publicadas / con tarea. Publicada indica vínculo con un inmueble. La meta de efectividad aplica solo al paso a tarea.');
        }
        $text('Mi oferta actual',true);
        $p=$report['portfolio'];
        if(isset($p['sale'])){
            $text("Solo venta · {$p['sale']} anuncios propios. Sin precio · {$p['missing']}.");
            foreach(['saleZones'=>'Solo venta','mixedZones'=>'Mixtos'] as $key=>$label){
                if(!empty($p[$key]))$text($label.' · '.implode(', ',array_map(static fn($r)=>$r['categoria'].' ('.$r['total'].')',$p[$key])));
            }
        }else $text('Sin oferta individual conciliada.');
        $text(isset(self::EXTERNAL[$id])?self::SUPPORT:self::servicePilot());
        $text('Próximos pasos',true);
        $text(!empty($p['missing'])?'Completa los precios pendientes con cada propietario antes de enviar propuestas.':'Confirma disponibilidad y condiciones con el propietario antes de agendar una visita.');
        $text('Valida presupuesto y forma de pago. Registra la oferta del interesado y acuerda una fecha para el siguiente contacto.');
        foreach($requests as $r){
            if((int)$r['asesor']!==$id||$r['linea']!=='venta')continue;
            $text($r['clase'].' · '.$r['plazo'].' · '.$r['estado'],true);
            $text($r['solicitud']);
            if($r['evidencia']!=='')$text('Avance compartido · '.$r['evidencia']);
        }
        $pages[]=$page;
        if(!empty($report['preventive']))$pages[]=AdvisorMonthlyPdf::supportPage($report['preventive'],'Ventas · '.$report['caption'],$report['team'][$id]['name']);
        if(!empty($report['pairLines']))$pages[]=AdvisorMonthlyPdf::supportPage($report['pairLines'],'Ventas · '.$report['caption'],$report['team'][$id]['name'],'Compromisos y seguimiento');
        return AdvisorMonthlyPdf::encode($pages);
    }

    private static function result(array $sources,int $code,array $period,int $cut,int $id,int $month,?array $scope):?float
    {
        if(max($period)>$cut)return null;
        if($code===32){
            $report=$sources[$month?'monthTickets':'tickets']??[];
            if(($report['filters']['tema']??'')!=='Venta'||empty($report['por_funcionario']))return null;
            $count=0;
            foreach($report['por_funcionario'] as $person){
                if($scope!==null&&!isset($scope[(int)($person['id_empleado']??0)]))continue;
                if(!$id||(int)($person['id_empleado']??0)===$id)$count+=(int)$person['total'];
            }
            return $count;
        }
        $values=[];
        foreach($sources[$code]['items']??[] as $item){
            $n=(int)$item['month'];
            if(!in_array($n,$period,true)||!is_numeric($item['ejecutado']??null))continue;
            $total=(float)$item['ejecutado'];
            if(array_key_exists('detalle',$item)){
                $sum=$totalForPerson=0;
                $seen=[];
                foreach($item['detalle']??[] as $event){
                    if(!isset($event['_ID'],$event['id_empleado'])||isset($seen[$event['_ID']]))return null;
                    $seen[$event['_ID']]=true;
                    $amount=$code===26?($event['precio_venta']??null):1;
                    if(!is_numeric($amount))return null;
                    $sum+=$amount;
                    if($scope!==null&&!isset($scope[(int)$event['id_empleado']]))continue;
                    if(in_array($code,[19,21],true)&&($event['categoria']??'')!=='Venta')continue;
                    if(!$id||(int)$event['id_empleado']===$id)$totalForPerson+=$amount;
                }
                if(abs($sum-$total)>.005)return null;
                $total=$totalForPerson;
            }elseif($total&&($scope!==null||$id||$code===19))return null;
            $values[$n]=$total;
        }
        return count($values)===count($period)?array_sum($values):null;
    }
}
