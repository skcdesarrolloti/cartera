<?php
declare(strict_types=1);
namespace App\Services;

final class DiscardGoals
{
    public const FIRST=['arriendo'=>[70,60,85],'venta'=>[70,72,85]];
    public const FINAL_RATE=['arriendo'=>[65,55,70],'venta'=>[65,65,75]];
    public const RULES=[
        'rate'=>['Descarte bruto','Máximo','%','Descartes ÷ solicitudes recibidas × 100. Revisar las causas junto con las visitas y los cierres.','Coordinación comercial'],
        'evidence'=>['Descartes con motivo y soporte','Mínimo','%','Descartes nuevos con causa, evidencia y aprobación exigible ÷ descartes nuevos × 100. Excluir históricos sin clasificar.','Coordinación comercial'],
        'unassigned'=>['Solicitudes sin responsable','Máximo','casos','Solicitudes únicas que permanecen abiertas sin responsable al final de su día hábil de recepción.','Coordinación comercial'],
        'visits'=>['Visitas solicitadas sin gestión','Máximo','casos','Solicitudes explícitas de visita sin tarea ni excepción aprobada al cierre del día hábil.','Supervisión comercial'],
        'actions'=>['Correcciones a tiempo','Mínimo','%','Acciones cumplidas a tiempo ÷ acciones cuyo plazo venció en el período × 100. Incluir en la base las que siguen abiertas.','Mercadeo y jefe del área responsable']
    ];

    public static function get(array $record,string $line,int $year=0,int $portal=-1):array
    {
        $rate=$record['rate']??($year===2027?(self::FINAL_RATE[$line][$portal]??null):null)??($line==='venta'?75:70);
        return ['rate'=>$rate,'values'=>['rate'=>$rate]+($record['controls']??[])+[
            'evidence'=>100,'unassigned'=>0,'visits'=>0,'actions'=>95,'green'=>80,'amber'=>60
        ],'version'=>$record['version']??0,'complete'=>isset($record['controls'])];
    }

    public static function update(array $record,float $rate,?array $extra,int $actor,int $version):array
    {
        if(($record['version']??0)!==$version)throw new \RuntimeException();
        if(!is_finite($rate)||$rate<0||$rate>100)throw new \InvalidArgumentException();
        $next=['rate'=>round($rate,2),'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
        if(isset($record['controls']))$next['controls']=$record['controls'];
        if($extra!==null){
            if(array_key_exists('green',$extra)||array_key_exists('amber',$extra)){
                foreach(['green','amber'] as $key){
                    $v=$extra[$key]??null;
                    if(!is_numeric($v)||!is_finite((float)$v)||$v<0||$v>100)throw new \InvalidArgumentException();
                    $next['controls'][$key]=round((float)$v,2);
                }
                if($next['controls']['green']<=$next['controls']['amber'])throw new \InvalidArgumentException();
            }
            foreach(self::RULES as $key=>$rule){
                if($key==='rate')continue;
                $value=$extra[$key]??null;
                $cases=$rule[2]==='casos';
                if(!is_numeric($value)||!is_finite((float)$value)||$value<0||
                    ($cases?($value>PHP_INT_MAX||floor((float)$value)!==(float)$value):$value>100))throw new \InvalidArgumentException();
                $next['controls'][$key]=$cases?(int)$value:round((float)$value,2);
            }
        }
        return $next;
    }
}
