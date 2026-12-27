<?php
declare(strict_types=1);
namespace App\Services;

final class InventoryPriorities
{
    // Número de cotizables, mediana COP/m², mediana de días activos. Corte 27/12/26.
    public const BASE=[
        'arriendo'=>['e5'=>[12,33149,160],'local'=>[21,94503,392],'e6'=>[9,39634,106],
            'furnished'=>[64,45912,301.5],'office'=>[83,58333,557],'warehouse'=>[16,18000,493.5]],
        'venta'=>['e5'=>[15,6132075,429],'local'=>[4,7272727,235],'e6'=>[4,7568325,341.5],
            'furnished'=>[27,7307692,410],'office'=>[13,8000000,635],'warehouse'=>[9,3500000,729.5]]
    ];
    public const ACTIONS=[
        'e5'=>['Alta','Apartamentos de estrato 5','Priorizar captación en Manga, Crespo y El Cabrero. Contrastar solicitudes vigentes con la oferta sin amoblar de 80 a menos de 120 m² antes de ampliar.','Cotizables y mediana de días activos'],
        'local'=>['Alta','Locales de menos de 50 m²','Probar captación por barrio. Validar área, frente, uso permitido y precio con locales similares antes de pautar.','Mediana por m² y días activos'],
        'restore'=>['Alta','Recuperación de vencidos','','Porcentaje de vencidos recuperados'],
        'e6'=>['Selectiva','Apartamentos de estrato 6','Validar el interés en Bocagrande, Castillogrande, Manga y Crespo por apartamentos sin amoblar de 80 a menos de 120 m². Contrastar el precio por m² con la antigüedad del inventario.','Mediana por m² y días activos'],
        'furnished'=>['Selectiva','Apartamentos amoblados','Separar la campaña residencial por amoblamiento. Verificar dotación, administración y condiciones antes de comparar con apartamentos sin amoblar.','Mediana por m² y días activos'],
        'office'=>['Revisión','Oficinas y bodegas','Usar la revisión de inventario envejecido. Priorizar las fichas de 180 días o más, revisar precio, exposición y uso con cada propietario. Medir oficinas y bodegas por separado.','Mediana de días activos por tipo']
    ];

    public static function goals(string $line,?array $input=null):array
    {
        if(!isset(self::BASE[$line]))throw new \InvalidArgumentException();
        $values=[];
        foreach(self::BASE[$line] as $key=>[$n,$rate,$age]){
            $values[$key.'_days']=(int)round($age*0.9);
            if($key==='e5')$values['e5_count']=$n+1;
            if(in_array($key,['local','e6','furnished'],true)){
                $values[$key.'_rate']=$n<5?$rate:(int)round($rate*($line==='venta'?1.03:1.05));
            }
        }
        if($input===null)return $values;
        if(array_diff_key($input,$values))throw new \InvalidArgumentException();
        foreach($values as $key=>$v){
            $raw=$input[$key]??null;
            if(!is_scalar($raw)||!preg_match('/^[1-9][0-9]{0,11}$/D',(string)$raw)||
                (!str_ends_with($key,'_rate')&&(int)$raw>10000))throw new \InvalidArgumentException();
            $values[$key]=(int)$raw;
        }
        return $values;
    }

    private static function median(array $values):?float
    {
        if(!$values)return null;
        sort($values,SORT_NUMERIC);
        $i=count($values);
        return ($values[intdiv($i,2)]+$values[intdiv($i-1,2)])/2;
    }

    public static function measure(array $units,array $live,string $day):array
    {
        $buckets=$seen=$out=[];
        foreach($units as $u){
            $ref=$u['ref']??'';
            $s=$live[$ref]??null;
            if(!$s||isset($seen[$ref])||!empty($s['conflict'])||$s['ok']!==true||$s['stock']!=='disponible'||!in_array($s['state'],['al_dia','alerta'],true))continue;
            $seen[$ref]=true;
            $area=InventoryValue::reviewArea($u)?0:(float)($u['area_m2']??0);
            $use=trim((string)($u['destinacion']??''));
            $type=trim((string)($u['tipo']??''));
            $fur=InventoryStrategy::furnishing($u['amoblado']??null);
            $level=(string)($u['estrato']??'');
            $key=match(true){
                $use==='Vivienda'&&$type==='Apartamento'&&$fur==='Amoblado'=>'furnished',
                $use==='Vivienda'&&$type==='Apartamento'&&$fur==='Sin amoblar'&&$area>=80&&$area<120&&in_array($level,['5','6'],true)=>'e'.$level,
                $use==='Comercio'&&$type==='Local'&&$area>0&&$area<50=>'local',
                $use==='Comercio'&&$type==='Oficina'=>'office',
                $use==='Comercio'&&$type==='Bodega'=>'warehouse',
                default=>null
            };
            if(!$key)continue;
            $age=InventoryStrategy::age($u,$day);
            foreach(['arriendo'=>'canon','venta'=>'precio_venta'] as $line=>$field){
                if(($s['mode']!==$line&&$s['mode']!=='mixta')||($line==='arriendo'&&$s['leased']))continue;
                $buckets[$line][$key]['refs'][]=$ref;
                if($age!==null)$buckets[$line][$key]['days'][]=$age;
                $price=(float)($u[$field]??0);
                if($price>0&&$area>0&&$fur!=='Sin confirmar')$buckets[$line][$key]['rate'][]=$price/$area;
            }
        }
        foreach(self::BASE as $line=>$keys){
            foreach($keys as $key=>$_){
                $b=$buckets[$line][$key]??[];
                $n=count($b['refs']??[]);
                $out[$line][$key.'_count']=[$n,$n];
                foreach(['rate','days'] as $metric){
                    $series=$b[$metric]??[];
                    $out[$line][$key.'_'.$metric]=[self::median($series),count($series)];
                }
            }
        }
        return $out;
    }
}
