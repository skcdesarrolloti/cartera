<?php
declare(strict_types=1);
namespace App\Services;

final class BillingForecastAcademy
{
    public static function decisionBasis(array $plan):string
    {
        if(isset($plan['commercial_budget'])||($plan['no_budget']??false))return IncomeOpportunityBudgetService::basis($plan);
        $base=(int)$plan['base_year'];$label=self::methods($plan['basis']??'billing')[$plan['selected']]['base'];
        $distribution=($plan['allocation_mode']??'model')==='seasonal'
            ?'Promedio de las participaciones mensuales de los cuatro años más recientes, con igual peso por año.'
            :'Distribución mensual del modelo seleccionado.';
        $provisional=($plan['seasonality_basis']??'real_only')==='recent_four_provisional'
            ?'Se admite diciembre estimado del año base; el promedio es provisional hasta contar con los doce reales.'
            :'Se utilizan años completos reales para la participación histórica.';
        return (isset($plan['account_code'])?'Metodología de ingresos · '.$plan['account_code'].' · '.$plan['account_name'].' · ':'Metodología de facturación ').($base+1).'. Referencia histórica: '.($base-4).'–'.$base.'. Método: '.BillingForecastService::METHODS[$plan['selected']].'. Base: '.$label.' Meta nominal del analista: '.$plan['growth_pct'].' %. '.$distribution.' '.$provisional.' Los estimados se excluyen de la evaluación del error. Fuente de datos reales: Gestión Financiera.'.(!empty($plan['budget_adjustments'])?' Ajustes exclusivos de presupuesto: '.implode(' ',array_map(static fn($r)=>$r['date'].': real '.$r['actual'].'; base presupuestal '.$r['budget_value'].'. '.$r['reason'],BillingBudgetAdjustmentService::summary($plan))).' Los meses ajustados no se usan como objetivos de prueba; los históricos reales se conservan.':'');
    }
    public static function methods(string $basis='billing'): array
    {
        $methods=[
            'naive'=>['base'=>'Último mes disponible de la muestra continua.','formula'=>'Pronóstico a cualquier horizonte = último valor.','example'=>'Último mes $100 millones: cada mes futuro $100 millones.','scope'=>'Mínimo un mes. Referencia sencilla; no proyecta tendencia ni estacionalidad. En la proyección puede usar el cierre estimado de diciembre, identificado como tal.'],
            'mean'=>['base'=>'Todos los meses consecutivos disponibles hasta el corte.','formula'=>'Pronóstico = suma de valores / cantidad de meses.','example'=>'$90, $100 y $110 millones: pronóstico mensual $100 millones.','scope'=>'Mínimo un mes. Un hueco interrumpe la muestra; no se juntan meses separados como si fueran consecutivos. Puede suavizar demasiado cambios recientes.'],
            'moving3'=>['base'=>'Los tres últimos meses consecutivos.','formula'=>'Pronóstico = (valor n + valor n−1 + valor n−2) / 3.','example'=>'$90, $100 y $110 millones: $100 millones por mes futuro.','scope'=>'Requiere tres meses. El nivel calculado permanece fijo durante el horizonte; no se realimenta con pronósticos nuevos. No identifica temporadas.'],
            'drift'=>['base'=>'Primer y último valor de la muestra continua.','formula'=>'Pendiente mensual = (último − primero) / (n − 1). Pronóstico a h meses = último + h × pendiente.','example'=>'Tres meses de $100 a $120 millones: pendiente $10 millones; siguientes meses $130 y $140 millones.','scope'=>'Requiere dos meses. Sensible a extremos y cambios atípicos. Las predicciones negativas se limitan a $0; revisar si esa caída tiene sentido.'],
            'trend'=>['base'=>'Todos los valores de la muestra continua y su posición mensual 1…n.','formula'=>'Recta por mínimos cuadrados: b = Σ[(t−promedio t)(valor−promedio valor)] / Σ(t−promedio t)². Pronóstico = promedio valor + b × (n+h−promedio t).','example'=>'$100, $110 y $120 millones en tres meses: siguientes $130, $140…','scope'=>'Requiere dos meses. Supone continuidad de la tendencia; no incluye estacionalidad, nuevos contratos ni cambios de operación. Predicciones negativas se limitan a cero.'],
            'ses'=>['base'=>'Primer valor como nivel inicial y observaciones posteriores en orden.','formula'=>'Nivel nuevo = alfa × valor observado + (1−alfa) × nivel anterior. Todos los meses futuros usan el último nivel.','example'=>'Con alfa 0,30, nivel $100 y observación $120 millones: nuevo nivel $106 millones.','scope'=>'Alfa entre 0,01 y 1: mayor alfa da más peso a lo reciente. Es un parámetro declarado, sin optimización automática. No modela tendencia ni temporadas.'],
            'analyst'=>['base'=>'Total del año base completo, incluyendo diciembre estimado si aún no es real.','formula'=>'Presupuesto anual = total del año base × (1 + crecimiento % / 100). El pronóstico original se distribuye en doce partes iguales; diciembre ajusta los centavos. El presupuesto puede redistribuir este mismo total por participación histórica, si se elige esa opción.','example'=>'Año base $1.200 millones, crecimiento 10 %: presupuesto $1.320 millones; $110 millones por mes.','scope'=>'Requiere los doce meses del año base. Los pesos históricos del paso 4, «Estacionalidad y guardado» se aplican solo a la distribución presupuestal; el error mostrado corresponde al pronóstico original. Su error mostrado es una simulación usando ese porcentaje actual sobre el promedio de los doce meses reales anteriores a cada prueba; no demuestra que el analista hubiera elegido ese porcentaje en el pasado. Se excluye de la recomendación automática por RMSE.'],
        ];
        if($basis==='balance')$methods['analyst']=['base'=>'Saldo de diciembre del año base, real o estimado.','formula'=>'Saldo proyectado = saldo de diciembre × (1 + crecimiento % / 100). Cada mes futuro conserva ese saldo; no se divide entre doce ni se suman saldos como ingreso anual.','example'=>'Cierre de $100 millones y 10 %: saldo proyectado de $110 millones por mes; cierre siguiente de $110 millones.','scope'=>'Escenario de cartera, no de facturación. Su error retrospectivo aplica el porcentaje al último saldo real anterior a cada prueba y se excluye de la recomendación automática. Requiere saldo de diciembre disponible o calculable.'];
        $english=['naive'=>'Naive Forecast','mean'=>'Historical Mean Forecast','moving3'=>'3-Month Moving Average','drift'=>'Random Walk with Drift','trend'=>'Linear Trend · Ordinary Least Squares (OLS)','ses'=>'Simple Exponential Smoothing (SES)','analyst'=>'Analyst Growth Scenario'];
        foreach($methods as$key=>&$lesson)$lesson['english']=$english[$key];unset($lesson);
        return $methods;
    }
}
