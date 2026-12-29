<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorQualityGoals
{
    public const RULES=[
        'first'=>['Fichas correctas al primer intento','Primeras solicitudes sin errores de datos ÷ primeras solicitudes evaluadas × 100. Cada inmueble y ciclo cuenta una vez por línea.','Mínimo','%',90],
        'field'=>['Inconsistencias por campo','Fichas con error confirmado en el campo ÷ fichas donde ese campo aplica y se evaluó × 100. El límite se exige por separado para área, precio, barrio y cada campo restante.','Máximo','%',5],
        'repeat'=>['Reincidencia de errores','Primeras solicitudes con un error ya confirmado al mismo editor en el mismo campo y regla en otro inmueble o ciclo durante los 90 días previos ÷ primeras solicitudes evaluadas con historial suficiente × 100.','Máximo','%',5],
        'hours'=>['Tiempo de corrección','Mediana de horas calendario desde la primera devolución hasta la corrección validada de cada incidencia. Las abiertas se muestran aparte con su antigüedad.','Máximo','h',24],
        'budget'=>['Registro de presupuesto · 4.7','Búsquedas con respuesta válida ÷ búsquedas evaluables × 100. Cada búsqueda cuenta una vez por operación y período.','Mínimo','%',95],
    ];

    public static function revise(array $data,string $line,array $input,int $version,int $actor):array
    {
        if(!in_array($line,['arriendo','venta'],true)||$actor<=0)throw new \InvalidArgumentException();
        $prior=$data['advisorQuality'][2027][$line]??[];
        if(($prior['version']??0)!==$version)throw new \RuntimeException('Versión desactualizada');
        $values=[];
        foreach(self::RULES as $key=>$rule){
            // Un formulario anterior no debe borrar la meta de presupuesto.
            if($key==='budget'&&!array_key_exists($key,$input)){
                if(isset($prior['values'][$key]))$values[$key]=$prior['values'][$key];
                continue;
            }
            $value=$input[$key]??null;
            if(!is_scalar($value)||is_bool($value)||!preg_match('/^\d{1,4}(?:[.,]\d{1,2})?$/D',(string)$value))throw new \InvalidArgumentException();
            $n=(float)str_replace(',','.',(string)$value);
            if($rule[3]==='%'?$n>100:($n<=0||$n>8760))throw new \InvalidArgumentException();
            $values[$key]=$n;
        }
        $data['advisorQuality'][2027][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
        return $data;
    }
}
