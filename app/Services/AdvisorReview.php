<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorReview
{
    public const MONTHS=[1=>'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    public const CHANNELS=['Finca Raíz','Sitio web','Ciencuadras','Proppit','Otros digitales'];
    public const EVENTS=[
        0=>['Propietarios por barrio','Mercadeo y captación','Seleccionar dos barrios con demanda sin oferta. Publicar dos anuncios por barrio, uno de valoración y otro de acompañamiento. Etiquetar cada enlace y depurar inmuebles repetidos.','4 anuncios y 75 precaptaciones del equipo'],
        ['Entrenamiento en portales','Coordinación y tutoras','Revisar con cada nueva consultora sus seis primeras solicitudes. Comparar portada con plano y portada con foto en diez fichas equivalentes.','12 expedientes revisados y 10 fichas probadas'],
        ['Visitas a inmuebles de alta demanda','Asesoras y Mercadeo','Organizar dos jornadas por zona. Confirmar asistencia el día anterior y registrar visita, motivo de pérdida o próximo paso al cierre.','2 jornadas y registro del 100 % de asistentes'],
        ['Continuidad de oportunidades','Coordinación comercial','Asignar suplencia a cada caso abierto de Kellys con fecha y responsable. Contactar en 24 horas a cada interesado con aprobación vigente.','100 % de casos abiertos con responsable'],
        ['Inmuebles de baja rotación','Portales y captación','Elegir diez fichas con más de 30 días sin visita. Verificar disponibilidad, cambiar portada y contrastar precio con tres comparables.','10 fichas revisadas y 30 comparables'],
        ['Requisitos antes de radicar','Asesoras y diseño','Crear una guía de codeudor, documentos y biometría. Entregarla antes de cada radicación y revisar aplazamientos los miércoles.','100 % de solicitudes con lista revisada'],
        ['Alternativas por rango de precio','Mercadeo y coordinación','Crear tres listados de inmuebles por rango de canon. Si una opción pierde disponibilidad, enviar dos alternativas compatibles en 24 horas.','3 listados y seguimiento de sustituciones'],
        ['Reactivación autorizada','CRM y asesoras','Separar interesados sin respuesta de quienes perdieron su opción. Probar dos mensajes con consentimiento y medir solicitudes a 30 días.','2 grupos y 2 mensajes con origen marcado'],
        ['Refuerzo de cierre','Coordinación comercial','Revisar lunes y jueves propuestas aprobadas sin fecha. Confirmar precio y disponibilidad con el propietario y documentar la razón de cada desistimiento.','2 revisiones semanales y 100 % de pérdidas clasificadas'],
        ['Referidos de propietarios','Mercadeo y captación','Lanzar dos invitaciones a propietarios con autorización de contacto. Identificar referidos por código y descontar duplicados por inmueble.','2 piezas y 100 % de referidos identificados'],
        ['Rendimiento por portal','Mercadeo y Finanzas','Comparar el gasto real y las tareas de cada portal a 60 días. Presentar continuidad, renegociación o cambio de pauta por proveedor.','3 evaluaciones de proveedores'],
        ['Cierre y continuidad','Dirección comercial','Conciliar estudios, aprobaciones y entregas por contrato. Programar próximos pasos de casos abiertos sin volver a contarlos en enero.','100 % de pendientes con fecha y responsable']
    ];
    public static function pct($n,$d):string
    {
        return is_numeric($n)&&is_numeric($d)&&$d>0?number_format(100*$n/$d,2,',','.').' %':'Pendiente';
    }
    public static function spread(int $n,array $weights):array
    {
        $total=array_sum($weights);
        if(!$total)return array_fill(0,count($weights),0);
        $v=$rem=[];
        foreach($weights as $j=>$w){$v[$j]=intdiv($n*$w,$total);$rem[$j]=$n*$w%$total;}
        arsort($rem);
        foreach(array_slice(array_keys($rem),0,$n-array_sum($v)) as $j)$v[$j]++;
        return $v;
    }
    // Allocate each monthly quota once while preserving the five annual column totals.
    public static function channels(array $months):array
    {
        $weights=[590,107,73,70,43];
        $left=self::spread(array_sum($months),$weights);$out=[];
        foreach($months as $m=>$q){
            $out[$m]=self::spread($q,$left);
            foreach($out[$m] as $j=>$v)$left[$j]-=$v;
        }
        return $out;
    }
    public static function adChannel(string $name):int
    {
        return match(mb_strtolower(trim($name))){
            'finca raíz','finca raiz'=>0,'ciencuadras','cien cuadras'=>2,'proppit'=>3,default=>5
        };
    }
    public static function ads(array $record):array
    {
        $p=$record['plan']??[];
        if(empty($p['currency_expense'])||!empty($p['no_budget']))return [];
        $r=CurrencyExpenseBudgetService::calculate($p['currency_expense']);
        $b=[];
        foreach($r['lines'] as $line){
            $key=self::adChannel($line['name']);
            foreach($line['months_values'] as $m=>$v){
                $b[$key]??=array_fill(1,12,0.);
                $b[$key][$m]=$v===null||$b[$key][$m]===null?null:round($b[$key][$m]+$v,2);
            }
        }
        return ['id'=>$record['id'],'by'=>$b]+$r;
    }
    /** One request per source, regardless of the number of months displayed. */
    public static function readSeries(array $queries):array
    {
        $result=[];
        foreach(ReportesApi::many($queries,4,20) as $key=>[$raw,$status]){
            if($status!==200)continue;
            $r=json_decode($raw,true);
            // colocaciones/indicadores respondía sin success: se acepta hasta que todo reportes lo envíe.
            if(is_array($r)&&(($r['success']??false)===true||$queries[$key]['route']==='reportes/colocaciones/indicadores'))$result[$key]=$r;
        }
        return $result;
    }
    /** La ejecución por funcionario puede incluir actividad de apoyo de otros responsables. */
    public static function ownActivity(array $item,int $id):?int
    {
        $events=$item['detalle']??null;
        if(!is_array($events)||!is_numeric($item['ejecutado']??null)||count($events)!=(int)$item['ejecutado'])return null;
        $seen=[];$total=0;
        foreach($events as $row){
            $key=$row['_ID']??'';
            if(!$key||isset($seen[$key])||!isset($row['id_empleado'],$row['categoria']))return null;
            $seen[$key]=true;
            if((int)$row['id_empleado']!==$id)continue;
            if(in_array(mb_strtolower(trim($row['categoria'])),['arriendo','arriendo o venta','arriendo/venta','arriendo y venta'],true))$total++;
        }
        return $total;
    }

    public static function yearActual(int $year,int $id,int $month=0,?array &$sources=null):array
    {
        $cut=StrategicObjectivesService::closedMonth($year);
        if(!$cut)return array_fill(1,12,[]);
        $scope=['year'=>$year];if($id!==0)$scope['id_empleado']=$id;
        $q=[
            'exits'=>['route'=>'reportes/contratos/desocupaciones']+$scope,
            'exitDetail'=>['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>'Desocupaciones del Mes en Valores',
                'tipo_valor'=>'valor','area'=>'Arrendamientos','incluir_detalle'=>1],
            'captures'=>['route'=>'reportes/captaciones','categoria'=>'Arriendo']+$scope,
            14=>['route'=>'reportes/estudios-aseguradoras']+$scope,
            'tasks'=>['route'=>'reportes/tickets/conversion','tipo'=>'arriendo']+$scope,
            9=>['route'=>'reportes/colocaciones/indicadores','year'=>$year]
        ];
        foreach([3=>'Precaptaciones',5=>'Captaciones'] as $k=>$label){
            $q[$k]=['route'=>'ejecucion/mensual','tipo'=>$label,'tipo_valor'=>'cantidad',
                'area'=>'Arrendamientos','categoria'=>'Arriendo','incluir_detalle'=>1,'year'=>$year];
        }
        if($id&&$sources!==null){
            foreach([4=>'Club PPH',13=>'Oferta inmobiliaria'] as $k=>$label)$q[$k]=['route'=>'ejecucion/mensual','tipo'=>$label,'tipo_valor'=>'cantidad','area'=>'Arrendamientos','categoria'=>'Arriendo']+$scope;
        }
        if($id===0&&$sources!==null){
            if($month&&$month<=$cut)$q['selected']=$q[14]+['month'=>$month];
            elseif(!$month&&$cut<12)$q['open']=$q[14]+['month'=>$cut+1];
        }
        $reports=self::readSeries($q);
        if($id){
            foreach($reports['captures']['por_funcionario']??[] as $person){
                if((int)($person['func_id']??0)!==$id){unset($reports['captures']);break;}
            }
        }
        if($id)foreach([3,5] as $code){
            foreach($reports[$code]['items']??[] as $i=>$item){
                $reports[$code]['items'][$i]=['month'=>$item['month'],'ejecutado'=>self::ownActivity($item,$id),'individual'=>true];
            }
        }
        if($sources!==null)$sources=$reports;
        return self::monthlyRows($reports,$year,$id,$cut);
    }
    public static function monthlyRows(array $reports,int $year,int $id,int $cut):array
    {
        $a=array_fill(1,12,[]);
        foreach([14,'tasks',3,5] as $k){
            $d=$reports[$k]??[];
            $filtered=$k===14||$k==='tasks';
            if($filtered&&(int)($d['filters']['id_empleado']??0)!==$id)continue;
            $seen=[];
            foreach($d[$filtered?'serie_mensual':'items']??[] as $r){
                $m=(int)($r['month']??0);
                if($m<1||$m>$cut||$m>12)continue;
                if(isset($seen[$m]))throw new \RuntimeException('Mes repetido en el informe comercial.');
                $seen[$m]=true;
                if($k===14){
                    if(is_numeric($r['valor_total']??null))$a[$m]['studyCop']=(float)$r['valor_total'];
                    foreach(['total','aprobados','entregados','aprobados_caidos','rechazados','aplazados','esperando','desistidos'] as $field)
                        if(is_numeric($r[$field]??null))$a[$m][$field]=(int)$r[$field];
                }elseif($k==='tasks'){
                    foreach(['tasks'=>'total_tickets','linked'=>'tickets_con_estudio'] as $field=>$source)
                        if(is_numeric($r[$source]??null))$a[$m][$field]=(int)$r[$source];
                }elseif(($r['ejecutado']??0)>0||(!empty($r['individual'])&&$r['ejecutado']===0)){
                    $a[$m][$k]=(int)$r['ejecutado'];
                }
            }
        }
        foreach($reports[9]['colocaciones']??[] as $r){
            $m=(int)($r['month']??0);
            if($m>=1&&$m<=$cut&&$m<=12&&(int)($r['year']??0)===$year&&($id===0||(int)($r['funcionario_id']??0)===$id)&&is_numeric($r['total']??null)){
                $a[$m][9]=($a[$m][9]??0)+(int)$r['total'];
                foreach(['canon'=>'entryCop','admin'=>'entryFee'] as $field=>$key){
                    if(!is_numeric($r[$field]??null))$a[$m][$key]=null;
                    elseif(!array_key_exists($key,$a[$m])||$a[$m][$key]!==null)
                        $a[$m][$key]=($a[$m][$key]??0)+(float)$r[$field];
                }
            }
        }
        return AdvisorAmounts::complete($a,$reports,$id,$cut);
    }
    public static function actual(int $year,int $month,int $id):array
    {
        return self::yearActual($year,$id)[$month]??[];
    }
    /** Zero identifies the entire rental area. Only add individual budget lines once. */
    public static function yearGoals(array $rows,int $id):array
    {
        $out=array_fill(1,12,[]);$seen=[];
        foreach($rows as $r){
            $m=(int)$r['month'];$k=(int)$r['id_tipo'];$person=(int)$r['id_empleado'];
            if((int)$r['id_area']!==1||$person<1||($id!==0&&$person!==$id)||$m<1||$m>12)continue;
            if($r['tipo_valor']==='valor'){
                $k=match($k){9,10=>'entryCop',14=>'studyCop',49=>$id===0?49:null,default=>null};
                $value=$r['amount']??$r['value']??null;
            }else{
                if($r['tipo_valor']!=='cantidad'||!in_array($k,[3,5,9,14,50,16],true)||($k===50&&$id!==0))continue;
                if($k===16)$k='tasks';
                $value=$r['cantidad']??null;
            }
            if($k===null||!is_numeric($value))continue;
            if(isset($seen[$m][$k][$person]))throw new \RuntimeException('Meta mensual duplicada.');
            $seen[$m][$k][$person]=true;
            $out[$m][$k]=round(($out[$m][$k]??0)+(float)$value,2);
            if($r['tipo_valor']==='cantidad')$out[$m][$k]=(int)$out[$m][$k];
            if($k===9&&$r['cantidad']>0)$out[$m]['staff']=($out[$m]['staff']??0)+1;
        }
        return $out;
    }
    public const PERFORMANCE=['Eficacia','Eficiencia','Efectividad','Productividad','Volumen','Aprobación','Cierre','Ejecución'];
    public const FORMULAS=[
        'Negocios entregados ÷ meta de negocios','Tareas con estudio ÷ tareas de arriendo',
        'Entregas de estudios aprobados ÷ estudios','Negocios por asesor con meta y mes',
        'Captaciones ÷ precaptaciones del mes (puede superar 100 %)','Aprobados ÷ estudios',
        'Entregas de aprobados ÷ aprobados','Estudios realizados ÷ meta de estudios'
    ];
    public static function values(array $a,array $t):array
    {
        $rate=static fn($n,$d)=>is_numeric($n)&&is_numeric($d)&&$d>0?100*$n/$d:null;
        $p=static fn($n,$d)=>$rate($a[$n]??null,$a[$d]??null);
        $staff=$t['staff']??(isset($t[9])&&$t[9]>0?1:0);
        return [
            $rate($a[9]??null,$t[9]??null),$p('linked','tasks'),$p('entregados','total'),
            isset($a[9])&&$staff>0?$a[9]/$staff:null,
            $p(5,3),$p('aprobados','total'),$p('entregados','aprobados'),$rate($a['total']??null,$t[14]??null)
        ];
    }
    public static function format(int $key,?float $v):string
    {
        if($v===null)return 'Pendiente';
        return $key===3&&floor($v)===$v?(string)(int)$v:number_format($v,2,',','.').($key===3?'':' %');
    }
    public static function indicators(array $a,array $t):array
    {
        $rows=[];
        foreach(self::values($a,$t) as $i=>$num)
            $rows[]=[self::PERFORMANCE[$i],self::FORMULAS[$i],self::format($i,$num)];
        return $rows;
    }
    public static function summary(array $results,array $goals,int $cut):array
    {
        $a=$t=$annual=$series=$missing=[];
        foreach(self::MONTHS as $m=>$label){
            $g=$goals[$m]??[];$row=$m<=$cut?($results[$m]??[]):[];
            foreach($g as $k=>$v)$annual[$k]=($annual[$k]??0)+$v;
            $series[$m]=self::values($row,$g);
            foreach($row as $k=>$v){
                if(!is_numeric($v))continue;
                $a[$k]=($a[$k]??0)+$v;
                $code=$k==='total'?14:$k;
                if(isset($g[$code]))$t[$code]=($t[$code]??0)+$g[$code];
                else $missing[$code]=true;
                if($k===9)$t['staff']=($t['staff']??0)+($g['staff']??0);
            }
        }
        foreach([3,5,9,14] as $k){
            if(count(array_column($goals,$k))<12)unset($annual[$k]);
            if(isset($missing[$k]))unset($t[$k]);
        }
        if(isset($missing[9]))$t['staff']=0;
        if(!$cut)$t=$annual;
        return [$a,$t,$annual,$series];
    }
}
