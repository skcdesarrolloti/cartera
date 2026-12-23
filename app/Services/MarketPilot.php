<?php
declare(strict_types=1);
namespace App\Services;

final class MarketPilot
{
    public const YEAR=2027;
    // Indicador, mínimo, objetivo, superior, límite de validación.
    public const LEASE_TARGETS=[
        'share'=>['Participación de estratos 5 y 6 (%)',20,25,30,100],
        'rate'=>['Canon mediano por m² (COP)',22000,24000,26000,1000000000],
        'rent'=>['Canon mensual mediano (COP)',1500000,1700000,2000000,1000000000],
        'daysAll'=>['Máximo de días en vitrina (mediana)',60,50,40,3650],
        'daysHigh'=>['Máximo de días en vitrina en estratos 5 y 6 (mediana)',80,65,50,3650]
    ];
    public const CAMPAIGNS=[
        'arriendo'=>[
            'terminal'=>['Terminal','Apartamento','Probar rangos de canon y área por separado. Verificar si el interés se mantiene al incluir administración.'],
            'jardin'=>['Ciudad Jardín','Apartamento','Confirmar la primera opción y las alternativas. Comparar área, estrato y canon por m².'],
            'colon'=>['Almirante Colón','Apartamento','Validar presupuesto y plazo de mudanza antes de buscar propietarios.']
        ],
        'venta'=>[
            'victoria'=>['La Victoria','Casa','Confirmar tope de compra, área y forma de pago antes de pedir ofertas.'],
            'canapote'=>['Canapote','Apartamento','Distinguir primera opción de barrio alternativo y confirmar capacidad de compra.']
        ]
    ];
    public const FIELDS=[
        'days'=>['Días',14,365],'impressions'=>['Impresiones',5000,100000000],
        'clients'=>['Clientes calificados',5,100000],'owners'=>['Propietarios calificados',3,100000],
        'efficacy'=>['Eficacia mínima (%)',100,100],'cost'=>['Costo máximo por oportunidad (COP)',null,1000000000],
        'conversion'=>['Efectividad mínima (%)',33.33,100],'captures'=>['Captaciones por campaña',1,100000],
        'uplift'=>['Aumento objetivo del canon contratado por m² (%)',null,1000]
    ];
    public static function goals(string $line,?array $input=null):array
    {
        if(!isset(self::CAMPAIGNS[$line]))throw new \InvalidArgumentException();
        $goals=[];
        foreach(self::FIELDS as $field=>[$label,$default,$max]){
            if($line==='venta'&&$field==='uplift')continue;
            if($input===null){$goals[$field]=$default;continue;}
            $v=$input[$field]??null;
            if($default===null&&$v===''){$goals[$field]=null;continue;}
            $decimal=in_array($field,['efficacy','conversion','uplift'],true);
            if(!is_scalar($v)||!preg_match($decimal?'/^\d+(?:\.\d{1,2})?$/D':'/^\d+$/D',(string)$v)||$v<=0||$v>$max)
                throw new \InvalidArgumentException();
            $goals[$field]=$decimal?(float)$v:(int)$v;
        }
        if($line==='arriendo'){
            foreach(self::LEASE_TARGETS as $id=>[$label,$min,$goal,$high,$limit]){
                $levels=[];
                foreach([1=>$min,2=>$goal,3=>$high] as $n=>$default){
                    $key=$id.'_'.$n;
                    $value=$input===null?$default:($input[$key]??null);
                    if(!is_scalar($value)||!preg_match('/^[1-9][0-9]*$/D',(string)$value)||$value>$limit)
                        throw new \InvalidArgumentException();
                    $goals[$key]=$levels[]=(int)$value;
                }
                if(str_starts_with($id,'days'))$levels=array_reverse($levels);
                if($levels[0]>=$levels[1]||$levels[1]>=$levels[2])throw new \InvalidArgumentException();
            }
        }
        return $goals;
    }
}
