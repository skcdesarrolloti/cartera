<?php
$diagnosticTexts=[
 'first_cut'=>['Primer corte de recaudo','Importe que se espera recaudar en la primera fecha de corte registrada en SIMI. En modalidad histórica: recaudo presupuestado del mes × participación histórica de la primera fecha. Se suma por meses para el año y ya forma parte del recaudo total; no es una cuota o comisión de un negocio nuevo.'],
 'mae'=>['MAE · error absoluto medio','Promedio de |recaudo real − recaudo estimado| en los meses de prueba. Se expresa en COP por mes. Menor es mejor. Ejemplo: errores +$10 y −$20 millones dan MAE $15 millones.'],
 'rmse'=>['RMSE · raíz del error cuadrático medio','Raíz del promedio de (recaudo real − estimado)². Se expresa en COP por mes y penaliza más los errores grandes. Con errores +$10 y −$20 millones, RMSE es $15,81 millones. Menor es mejor; no es un intervalo ni una probabilidad.'],
 'bias'=>['Sesgo · error medio con signo','Promedio de recaudo real − estimado, en COP por mes. Positivo: el modelo estima menos recaudo del que ocurrió. Negativo: estima más. Cercano a cero indica poco sesgo, pero errores positivos y negativos pueden cancelarse; revisa también MAE y RMSE.'],
 'wape'=>['WAPE · error absoluto porcentual agregado','100 × suma de errores absolutos ÷ suma de recaudos reales de los mismos meses de prueba. Menor es mejor. No es el promedio simple de errores porcentuales. Un WAPE de 15 % no significa 85 % de probabilidad de cumplir. Si la suma real es cero queda pendiente.'],
 'n'=>['Meses de prueba','Cantidad de meses evaluados usando únicamente años anteriores para estimar el porcentaje. Los seis candidatos usan los mismos meses. Se requieren al menos seis pruebas para informar métricas y recomendar. La facturación de cada mes evaluado se considera conocida.'],
 'method'=>['Medida estadística','Cociente de sumas: suma de recaudos / suma de facturación; da mayor peso a meses grandes. Promedio: cada porcentaje mensual pesa igual. Mediana: porcentaje central, menos sensible a extremos. Se usan pares del mismo período.'],
 'scope'=>['Referencia mensual','Todos los meses: una referencia común con más observaciones. Mismo mes: compara enero con eneros anteriores, etc.; reconoce estacionalidad con menos datos por referencia.'],
];
$helpSequence=0;
$diagnosticHelp=static function(string $key)use($diagnosticTexts,$h,&$helpSequence):string{
    [$label,$text]=$diagnosticTexts[$key];$id='collection-help-'.$key.'-'.(++$helpSequence);
    return '<button type="button" class="stat-help-button" aria-label="'.$h('Ayuda: '.$label).'" title="'.$h($text).'" popovertarget="'.$id.'">?</button><span id="'.$id.'" popover class="stat-help"><strong>'.$h($label).'</strong><br>'.$h($text).'</span>';
};
?>
<style>.stat-help-button{display:inline-flex;align-items:center;justify-content:center;width:25px;height:25px;padding:0;margin-left:5px;border:1px solid #426888;border-radius:50%;background:#fff;color:#16476d;font-size:15px;font-weight:700;vertical-align:middle}.stat-help{max-width:min(460px,90vw);padding:20px;border:1px solid #a4b9cb;border-radius:10px;background:#fff;color:#143454;box-shadow:0 8px 28px #173b5a33;line-height:1.6;font-weight:400}.stat-help::backdrop{background:#122d451c}.comparison-selected{background:#e4f1ff}.comparison-marker{display:block;color:#16476d;font-weight:600}</style>
