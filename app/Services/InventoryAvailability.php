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
    public static function goals(string $line,?array $input=null):array
    {
        if(!in_array($line,['arriendo','venta'],true))throw new \InvalidArgumentException();
        $values=['restore'=>50,'prevent'=>95,'ready'=>$line==='venta'?80:97];
        if($input===null)return $values;
        foreach($values as $key=>$value){
            $n=$input[$key]??null;
            if(!is_scalar($n)||!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',(string)$n)||(float)$n>100)throw new \InvalidArgumentException();
            $values[$key]=(float)$n;
        }
        return $values;
    }

    // Solo se guardan los identificadores de las cohortes y el último total mensual.
    public static function track(array $ledger,array $rows,string $day):array
    {
        $month=substr($day,0,7);
        foreach(['arriendo','venta'] as $line){
            $n=$ready=0;
            foreach($rows as $ref=>$r){
                if($r['mode']!==$line&&$r['mode']!=='mixta')continue;
                $n++;
                if(!empty($r['conflict']))continue;
                $ok=$r['ok']===true&&$r['stock']==='disponible'&&in_array($r['state'],['alerta','al_dia'],true)
                    &&!($line==='arriendo'&&$r['leased']);
                $ready+=(int)$ok;
                if($r['state']==='vencido')$ledger[$month][$line]['restore'][$ref]??=false;
                if($ok&&isset($ledger[$month][$line]['restore'][$ref]))$ledger[$month][$line]['restore'][$ref]=true;
                $due=substr((string)$r['due'],0,10);
                if($r['state']==='alerta'&&$due>=$day&&strlen($due)===10){
                    $ledger[substr($due,0,7)][$line]['prevent'][$ref.'|'.$due]??=[$ref,$due,false,$day];
                }
            }
            if(!$n)continue;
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
