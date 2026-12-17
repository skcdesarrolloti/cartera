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
    public static function ads(array $record):array
    {
        $p=$record['plan']??[];
        if(empty($p['currency_expense'])||!empty($p['no_budget']))return [];
        $r=CurrencyExpenseBudgetService::calculate($p['currency_expense']);
        $b=[];
        foreach($r['lines'] as $line){
            $key=match(mb_strtolower(trim($line['name']))){
                'finca raíz','finca raiz'=>0,'ciencuadras','cien cuadras'=>2,'proppit'=>3,default=>5
            };
            foreach($line['months_values'] as $m=>$v){
                $b[$key]??=array_fill(1,12,0.);
                $b[$key][$m]=$v===null||$b[$key][$m]===null?null:round($b[$key][$m]+$v,2);
            }
        }
        return ['id'=>$record['id'],'by'=>$b]+$r;
    }
    private static function read(array $q):array
    {
        $c=curl_init(DashboardBudgetApi::URL.'?'.http_build_query($q));
        $headers=['Accept: application/json'];$token=getenv('CARTERA_REPORTES_TOKEN');
        if($token)$headers[]='Authorization: Bearer '.$token;
        curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>$headers]);
        $raw=curl_exec($c);$ok=curl_getinfo($c,CURLINFO_HTTP_CODE)===200;
        $r=$ok&&is_string($raw)?json_decode($raw,true):null;
        if($q['route']==='reportes/colocaciones/indicadores'&&is_array($r['colocaciones']??null))return $r;
        return ($r['success']??false)===true?$r:[];
    }
    public static function actual(int $year,int $month,int $id):array
    {
        if($month>StrategicObjectivesService::closedMonth($year))return [];
        $scope=['year'=>$year,'id_empleado'=>$id];
        $a=[];
        $d=self::read(['route'=>'reportes/estudios-aseguradoras','month'=>$month]+$scope);
        foreach($d['por_funcionario']??[] as $r)if((int)$r['id_empleado']===$id){
            foreach(['total','aprobados','entregados','aprobados_caidos','rechazados','aplazados','esperando','desistidos'] as $k)
                if(is_numeric($r[$k]??null))$a[$k]=(int)$r[$k];
        }
        $d=self::read(['route'=>'reportes/tickets/conversion','tipo'=>'arriendo','month'=>$month]+$scope);
        if((int)($d['filters']['month']??0)===$month)
            foreach($d['por_funcionario']??[] as $r)if((int)$r['id_empleado']===$id){
                $a['tasks']=(int)$r['total_tickets'];$a['linked']=(int)$r['tickets_con_estudio'];
            }
        foreach([3=>'Precaptaciones',5=>'Captaciones'] as $k=>$label){
            $d=self::read(['route'=>'ejecucion/mensual','tipo'=>$label,'tipo_valor'=>'cantidad','area'=>'Arrendamientos','categoria'=>'Arriendo']+$scope);
            foreach($d['items']??[] as $r)if((int)$r['month']===$month&&($r['ejecutado']??0)>0)$a[$k]=(int)$r['ejecutado'];
        }
        $d=self::read(['route'=>'reportes/colocaciones/indicadores','year'=>$year,'month'=>$month]);
        foreach($d['colocaciones']??[] as $r)
            if((int)$r['year']===$year&&(int)$r['month']===$month&&(int)$r['funcionario_id']===$id)
                $a[9]=($a[9]??0)+(int)$r['total'];
        return $a;
    }
    public static function indicators(array $a,array $t):array
    {
        $p=static fn($n,$d)=>self::pct($a[$n]??null,$a[$d]??null);
        return [
            ['Eficacia','Negocios entregados ÷ meta de negocios',self::pct($a[9]??null,$t[9]??null)],
            ['Eficiencia','Tareas con estudio ÷ tareas de arriendo',$p('linked','tasks')],
            ['Efectividad','Entregas de estudios aprobados ÷ estudios',$p('entregados','total')],
            ['Productividad','Negocios por asesora en el mes',isset($a[9])?(string)$a[9]:'Pendiente'],
            ['Volumen','Captaciones ÷ precaptaciones del mes (puede superar 100 %)',$p(5,3)],
            ['Aprobación','Aprobados ÷ estudios',$p('aprobados','total')],
            ['Cierre','Entregas de aprobados ÷ aprobados',$p('entregados','aprobados')],
            ['Ejecución','Estudios realizados ÷ meta de estudios',self::pct($a['total']??null,$t[14]??null)]
        ];
    }
}
