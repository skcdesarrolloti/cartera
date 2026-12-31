<?php
declare(strict_types=1);
namespace App\Services;

final class InventoryAvailability
{
    public const RULES=[
        'restore'=>['Recuperar vencidos','Revisar primero las fichas vencidas con demanda. Confirmar con el propietario, documentar en Comercial y comprobar que vuelvan a cotizarse. Separar retiros y ocupados.','Vencidos observados en el mes que volvieron a estar cotizables en un corte posterior del mismo mes ÷ vencidos observados.'],
        'prevent'=>['Renovar antes del vencimiento','Usar las alertas de Revisión diaria y el informe al propietario. Confirmar disponibilidad antes del plazo y escalar silencios al consultor. Registrar una sola gestión por mixto.','Alertas con nueva validación y cotización confirmadas antes del vencimiento ÷ alertas cuyo plazo ya llegó en el mes.'],
        'ready'=>['Controlar la oferta cotizable','Conciliar con Comercial contratos, bloqueos y casos sin confirmar. Revisar la disponibilidad antes de pautar y al cierre mensual.','Referencias cotizables ÷ referencias públicas del último corte registrado del mes, incluidas las pendientes en la base.']
    ];
    public const OWNER_RULES=[
        'reports'=>['Informes periódicos a propietarios','','Propietarios elegibles con todos sus informes programados enviados por Comercial ÷ propietarios autorizados con informe previsto en el mes.'],
        'valid'=>['Validación vigente','','Fichas al día o en alerta sin vencer ÷ fichas públicas del último corte mensual. Incluye en la base las pendientes de verificar.'],
        'diagnosis'=>['Diagnóstico de más de 180 días','','Fichas de más de 180 días con diagnóstico revisado en el mes ÷ fichas de más de 180 días al corte.'],
        'reply'=>['Respuesta de propietarios','','Propietarios únicos que respondieron al informe antes del cierre ÷ propietarios con informe entregado en el mes.']
    ];
    public const QUALITY_RULES=[
        'quality'=>['Calidad comercial compartida','', 'Captaciones evaluadas con 85 puntos o más al ingreso ÷ nuevas captaciones válidas del mes.'],
        'intakeCheck'=>['Captación · Verificación inicial','', 'Fichas con disponibilidad, precio y datos del inmueble evaluados al ingreso ÷ nuevas captaciones válidas.'],
        'marketingCheck'=>['Mercadeo · Verificación inicial','', 'Fichas con demanda o estrategia y material promocional evaluados al ingreso ÷ nuevas captaciones válidas.'],
        'fullCheck'=>['Evaluación completa conjunta','', 'Fichas con los cinco criterios evaluados al ingreso ÷ nuevas captaciones válidas.']
    ];

    public static function period(string $line,int $year,int $month):array
    {
        $goals=self::goals($line);
        if($line==='venta'&&$year===2027&&$month>=1&&$month<=12)$goals['ready']=65+5*intdiv($month-1,3);
        return $goals;
    }
    public static function goals(string $line,?array $input=null):array
    {
        if(!in_array($line,['arriendo','venta'],true))throw new \InvalidArgumentException();
        $values=['quality'=>$line==='venta'?80:85,'intakeCheck'=>100,'marketingCheck'=>100,'fullCheck'=>100,'restore'=>70,'prevent'=>95,'reports'=>100,'valid'=>95,'diagnosis'=>100,'reply'=>85,'ready'=>$line==='venta'?80:97];
        foreach(PromotionWatch::PREVENTION as $key=>[, $target])$values[$key]=$target;
        if($input===null)return $values;
        foreach($values as $key=>$value){
            $n=$input[$key]??null;
            if(!is_scalar($n)||!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',(string)$n)||(float)$n>100)throw new \InvalidArgumentException();
            $values[$key]=(float)$n;
        }
        return $values;
    }

    public static function coverage(array $r,string $line):string
    {
        if(!empty($r['conflict'])||($r['stock']??null)!=='disponible'
            ||!in_array($r['mode']??null,[$line,'mixta'],true)
            ||($line==='arriendo'&&!empty($r['leased'])))return 'check';
        if(($r['ok']??null)===true&&in_array($r['state']??null,['alerta','al_dia'],true))return 'ready';
        return ($r['ok']??null)===false&&($r['why']??null)==='actualizacion_vencida'?'renew':'check';
    }

    // Solo se guardan los identificadores de las cohortes y el último total mensual.
    public static function track(array $ledger,array $rows,string $day):array
    {
        $month=substr($day,0,7);
        foreach(['arriendo','venta'] as $line){
            $n=$ready=$valid=0;
            foreach($rows as $ref=>$r){
                if($r['mode']!==$line&&$r['mode']!=='mixta')continue;
                $n++;
                if(!empty($r['conflict']))continue;
                if(in_array($r['state'],['alerta','al_dia'],true)&&(!isset($r['due'])||$r['due']===''||substr($r['due'],0,10)>=$day))$valid++;
                $ok=self::coverage($r,$line)==='ready';
                $ready+=(int)$ok;
                if($r['state']==='vencido')$ledger[$month][$line]['restore'][$ref]??=false;
                if($ok&&isset($ledger[$month][$line]['restore'][$ref]))$ledger[$month][$line]['restore'][$ref]=true;
                $due=substr((string)$r['due'],0,10);
                if($r['state']==='alerta'&&$due>=$day&&strlen($due)===10){
                    $ledger[substr($due,0,7)][$line]['prevent'][$ref.'|'.$due]??=[$ref,$due,false,$day];
                }
            }
            if(!$n)continue;
            $ledger[$month][$line]['valid']=[$valid,$n];
            $ledger[$month][$line]['ready']=[$ready,$n,$day];
            foreach(array_keys($ledger) as $period){
                if($period<$month)continue;
                foreach($ledger[$period][$line]['prevent']??[] as $id=>[$ref,$due,$done,$opened]){
                    $r=$rows[$ref]??null;
                    if($done||!$r||$day>=$due||!empty($r['conflict'])||!in_array($r['mode'],[$line,'mixta'],true))continue;
                    if($line==='arriendo'&&$r['leased'])continue;
                    if($r['ok']===true&&$r['stock']==='disponible'&&in_array($r['state'],['alerta','al_dia'],true)
                        &&$r['due']>$due&&($r['validated']??'')>=$opened
                        &&$r['validated']<=$day)$ledger[$period][$line]['prevent'][$id][2]=true;
                }
            }
        }
        return $ledger;
    }

    public static function results(array $data):array
    {
        [$ready,$n,$date]=$data['ready']??[0,0,''];
        $back=$data['restore']??[];
        $due=array_filter($data['prevent']??[],static fn($r)=>$r[1]<=$date);
        return ['restore'=>[count(array_filter($back)),count($back)],'prevent'=>[count(array_filter(array_column($due,2))),count($due)],'ready'=>[$ready,$n]];
    }
}
