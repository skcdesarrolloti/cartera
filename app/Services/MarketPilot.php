<?php
declare(strict_types=1);
namespace App\Services;

final class MarketPilot
{
    public const YEAR=2027;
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
        return $goals;
    }
}
