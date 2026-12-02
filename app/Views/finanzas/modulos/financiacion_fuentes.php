<?php
declare(strict_types=1);

// Ayuda de consulta: no obtiene cotizaciones, no guarda fuentes ni cambia supuestos.
$sourceMetadata=$financeData['sourceMetadata']??[];
$sourceBalanceUrl=$url('finanzas/estados-financieros').'?'.http_build_query($context+['modulo'=>'balance']);
$sourceResultUrl=$url('finanzas/estados-financieros').'?'.http_build_query($context+['modulo'=>'resultado']);
$nyu='https://pages.stern.nyu.edu/~adamodar/New_Home_Page/';
$taxUrl='https://normograma.dian.gov.co/dian/compilacion/docs/estatuto_tributario.htm';
$inputOrigin=static function(string $field)use($inputs,$selectedYear):string{
  return 'El cálculo lee el campo '.$field.' de los supuestos guardados para '.$selectedYear
    .'. Última actualización del registro: '.($inputs['updated_at']??'sin fecha documentada')
    .'. Esa fecha no acredita la fecha de observación del mercado. No hay un soporte externo individual acreditado para este campo.';
};
$financeSourceGuide=[
  'D'=>[
    'origin'=>'Suma de auxiliares de grupo 21 del Balance de '.$cutLabel.' · '.strtoupper($selectedIncomeProfile).'. Se conservan sus signos y se excluyen cuentas padre duplicadas. No se toma el pasivo total.',
    'consult'=>'Abrir el Balance del mismo corte y el detalle de auxiliares de «Deuda y pagos». Pedir al analista los extractos y contratos para asociar cada cuenta con su obligación y comprobar si faltan otras deudas financieras.',
    'evidence'=>'Auxiliar, entidad, contrato, saldo de capital y extracto al cierre. Esta base identificada es contable; todavía no acredita el valor de mercado de toda la deuda.',
    'links'=>[['Abrir Balance del corte',$sourceBalanceUrl]],
  ],
  'E'=>[
    'origin'=>'Suma de las cuentas de clase 3 del Balance de '.$cutLabel.' · '.strtoupper($selectedIncomeProfile).'. El detalle se puede desplegar debajo de esta tabla.',
    'consult'=>'Consultar el Balance y sus auxiliares de patrimonio. Para una valoración financiera, documentar por separado el valor de mercado del capital; el aplicativo usa aquí el patrimonio contable como aproximación.',
    'evidence'=>'Cuentas, saldos y corte del Balance. No se suma una diferencia de cuadre ni se reemplaza por un dato de mercado.',
    'links'=>[['Abrir Balance del corte',$sourceBalanceUrl]],
  ],
  'Rf'=>[
    'origin'=>$inputOrigin('rf_pct'),
    'consult'=>'Banco de la República → Tasas Cero Cupón TES → pesos → plazo y fecha del análisis. Es un insumo para construir una referencia en COP: un TES incluye riesgo soberano y no es automáticamente una tasa libre de riesgo. Documentar el tratamiento de ese riesgo. IBR es una referencia interbancaria de corto plazo; no equivale sin más a una tasa libre de riesgo de largo plazo.',
    'evidence'=>'Serie o instrumento, moneda, plazo, fecha de observación, convención de tasa y ajuste soberano, si corresponde. Guardar la descarga usada, no solo el enlace de hoy.',
    'links'=>[['Buscar el dato · BanRep TES (enlace principal)','https://suameca.banrep.gov.co/estadisticas-economicas/informacionSerie/220002/tasas_interes_cero_cupon_tes'],['Academia · por qué IBR no es esta Rf','https://www.banrep.gov.co/es/glosario/indicador-bancario-referencia-ibr'],['Academia · cómo construir la tasa libre de riesgo',$nyu.'eqUGemailSpr25.html']],
  ],
  'Rm'=>[
    'origin'=>$inputOrigin('rm_pct'),
    'consult'=>'NYU / Damodaran → Equity Risk Premiums. Consultar la prima de mercado y su metodología. La prima no es Rm: si se elige ese método, Rm se construye como Rf + prima compatible. El retorno esperado requiere una estimación; no es la rentabilidad de un mes ni una cifra universal publicada.',
    'evidence'=>'Mercado, prima seleccionada, fecha, moneda y método para obtener Rm. No trasladar un retorno en USD directamente a flujos en COP. Revisar que el riesgo país no quede incluido dos veces.',
    'links'=>[['NYU · datos y primas de mercado',$nyu.'datacurrent.html'],['NYU · histórico de primas implícitas',$nyu.'datafile/implpr.html']],
  ],
  'Kd'=>[
    'origin'=>$inputOrigin('kd_manual_pct').' Se usa la tasa manual; la tasa ponderada del inventario anual no la sustituye automáticamente.',
    'consult'=>'Solicitar al acreedor el contrato, extracto del corte y tabla de amortización. Identificar tasa fija o índice + margen, periodicidad, comisiones y seguros. Si es indexada a IBR, consultar también el IBR del plazo y fecha pactados.',
    'evidence'=>'Costo efectivo anual antes de impuestos por contrato, costos incluidos y ponderación por deuda comparable. No existe un enlace público que certifique la tasa privada de cada préstamo.',
    'links'=>[['BanRep · referencia IBR','https://www.banrep.gov.co/es/glosario/indicador-bancario-referencia-ibr']],
  ],
  'T'=>[
    'origin'=>$inputOrigin('impuesto_pct').' Es el efecto fiscal supuesto del modelo, no un impuesto pagado ni una deducción certificada.',
    'consult'=>'DIAN → Estatuto Tributario. Revisar artículo 240 y régimen aplicable; para intereses, revisar requisitos y límites, entre ellos los artículos 107, 117 y 118-1 según el caso. El contador debe confirmar cuánto beneficio fiscal puede aprovecharse realmente.',
    'evidence'=>'Régimen, año gravable, conciliación fiscal, intereses deducibles y posibilidad de aprovechar el beneficio. La tarifa nominal por sí sola no acredita todo el escudo fiscal.',
    'links'=>[['DIAN · Estatuto Tributario',$taxUrl]],
  ],
  'Beta U'=>[
    'origin'=>$inputOrigin('beta_u').' Etiqueta de beta guardada: '.(trim((string)($inputs['beta_fuente_nombre']??''))?:'sin documentar').'. Fecha declarada de beta: '.(trim((string)($inputs['beta_fuente_fecha']??''))?:'sin documentar').'. Una etiqueta «API interna» identifica al intermediario, no prueba el sector ni la fuente primaria.',
    'consult'=>'NYU / Damodaran → Betas by Sector. La tabla enlazada es de Estados Unidos; para otra región, usar sus conjuntos globales. Elegir el sector por la actividad real de la empresa y la columna «Unlevered beta», dejando constancia de si se ajusta por caja. Servicios inmobiliarios y construcción no se eligen indistintamente.',
    'evidence'=>'Sector, región, fecha del conjunto, número de empresas, columna utilizada y archivo conservado. El enlace de consulta no certifica que la beta guardada haya salido de esa fila.',
    'links'=>[['NYU · betas por sector (EE. UU.)',$nyu.'datafile/Betas.html'],['NYU · conjuntos por región y archivos',$nyu.'datacurrent.html']],
  ],
  'Beta L'=>[
    'origin'=>'Resultado calculado en el aplicativo: Beta U × [1 + (1 − T) × D/E]. T se expresa como fracción en la operación.',
    'consult'=>'Revisar los soportes de Beta U, T, D y E de este mismo modelo. No se descarga esta beta apalancada de otra empresa ni se promedian betas de distinta naturaleza.',
    'evidence'=>'Los cuatro factores y sus fechas. La cifra deriva de los supuestos guardados y del Balance consultado.',
    'links'=>[],
  ],
  'Prima país'=>[
    'origin'=>$inputOrigin('prima_pais_pct'),
    'consult'=>'NYU / Damodaran → Country Default Spreads and Risk Premiums → Colombia. Distinguir «Country Risk Premium», «Equity Risk Premium» total y «Adjusted Default Spread»: no son la misma cifra. Un spread soberano o una aproximación CDS no se convierte automáticamente en prima de acciones.',
    'evidence'=>'País, fecha, columna exacta, método y riesgo ya incluido en Rf/Rm. La tabla es una referencia de consulta, no el soporte verificado del porcentaje guardado.',
    'links'=>[['NYU · riesgo país y primas',$nyu.'datafile/ctryprem.html']],
  ],
  'Prima tamaño'=>[
    'origin'=>$inputOrigin('prima_tamano_pct'),
    'consult'=>'Documento de valoración del analista: universo comparable, medida de tamaño y metodología. Los datos de riesgo por capitalización de NYU sirven de referencia; no proporcionan una prima universal para una empresa privada colombiana.',
    'evidence'=>'Estudio, comparables, fecha y justificación del porcentaje, incluido cero. No se suma una prima solo por ser una empresa pequeña.',
    'links'=>[['NYU · datos por capitalización',$nyu.'datacurrent.html']],
  ],
  'Prima específica'=>[
    'origin'=>$inputOrigin('prima_especifica_pct'),
    'consult'=>'Documento interno de riesgos y valoración: concentración de clientes, dependencia de personas, contratos y escenarios. No hay una página oficial que publique la prima específica de esta empresa.',
    'evidence'=>'Riesgo concreto, cuantificación y aprobación del supuesto. Evitar repetir riesgos ya reflejados en beta, otras primas o flujos del proyecto.',
    'links'=>[],
  ],
  'Wd / We'=>[
    'origin'=>'Cálculo interno con D y E del corte: Wd = D/(D+E); We = E/(D+E). No se consulta una ponderación externa.',
    'consult'=>'Revisar los auxiliares de D y E y comprobar que los pesos suman 100 %. Aquí son pesos contables; una estructura objetivo o de mercado necesitaría un soporte separado.',
    'evidence'=>'Deuda y patrimonio del mismo corte y perfil; no mezclar el inventario de otro período.',
    'links'=>[['Abrir Balance del corte',$sourceBalanceUrl]],
  ],
  'Ke'=>[
    'origin'=>'Cálculo interno: Rf + Beta L × (Rm − Rf) + prima país + prima tamaño + prima específica. No es una tasa publicada por un banco.',
    'consult'=>'Desplegar las fuentes de cada factor anterior. El exceso de retorno de mercado usado es exactamente Rm − Rf; la confiabilidad de Ke depende de esos soportes.',
    'evidence'=>'Coherencia de moneda, plazo, fecha y riesgos incluidos en los factores. La fecha de actualización del registro no convierte el resultado en una observación histórica.',
    'links'=>[],
  ],
  'WACC'=>[
    'origin'=>'Cálculo interno: We × Ke + Wd × Kd × (1 − T). La referencia sin efecto fiscal sobre intereses usa We × Ke + Wd × Kd, manteniendo el mismo Ke.',
    'consult'=>'Revisar las fuentes de D, E, Ke, Kd y T. No hay un WACC oficial único para esta empresa que pueda descargarse de internet.',
    'evidence'=>'Bases comparables, tasas anuales y efecto fiscal sustentado. El resultado no certifica liquidez ni capacidad de dividendos.',
    'links'=>[],
  ],
  'NOPAT'=>[
    'origin'=>$inputOrigin('nopat_anual').' Se utiliza como supuesto anual; no se extrae automáticamente de la utilidad neta.',
    'consult'=>'PYG y conciliación fiscal operativa: partir del resultado operativo y sustentar su impuesto asociado. Separar financiación y partidas ajenas a la operación según la metodología elegida.',
    'evidence'=>'Puente desde cuentas del PYG hasta NOPAT, ajustes y período completo. Un PYG parcial requiere una comparación de igual duración.',
    'links'=>[['Abrir PYG del corte',$sourceResultUrl]],
  ],
  'Capital invertido'=>[
    'origin'=>$inputOrigin('capital_invertido').' Se usa como supuesto anual y no equivale automáticamente al total de activos.',
    'consult'=>'Balance y documento del analista: delimitar activos operativos y financiación operativa sin costo; conciliar las exclusiones y la base promedio o de cierre utilizada.',
    'evidence'=>'Cuentas incluidas, exclusiones, período y método de promedio coherente con NOPAT.',
    'links'=>[['Abrir Balance del corte',$sourceBalanceUrl]],
  ],
  'ROIC / EVA'=>[
    'origin'=>'Cálculo interno sobre los supuestos anuales: ROIC = NOPAT / capital invertido × 100; EVA = NOPAT − capital invertido × WACC/100.',
    'consult'=>'Verificar NOPAT, capital invertido y WACC. Si el capital no es positivo no se calcula. Los resultados no son una conciliación del flujo de caja.',
    'evidence'=>'Mismo horizonte anual, moneda y alcance de operación; soportar cada insumo.',
    'links'=>[],
  ],
  'VPN / TIR / EA'=>[
    'origin'=>'Resultados del simulador a partir de los importes y tasas que ingresa el usuario. Los ejemplos ficticios no son cifras contables ni cotizaciones de mercado.',
    'consult'=>'Presupuesto de inversión y caja por año para VPN/TIR; contrato, tasa EA, plazo y cargos para el préstamo. Usar una tasa de descuento coherente con el riesgo y la moneda de los flujos.',
    'evidence'=>'Supuestos y calendario de cobros/pagos. Una conversión EA a mensual se calcula como (1 + EA/100)^(1/12) − 1.',
    'links'=>[],
  ],
];

// La última fila de API no constituye un historial ni prueba qué versión se aplicó.
foreach(['Rf'=>'rf_pct','Rm'=>'rm_pct','Beta U'=>'beta_u','T'=>'impuesto_pct']as$symbol=>$field){
  if(!$sourceMetadata||!isset($sourceMetadata[$field],$inputs[$field]))continue;
  $matches=abs((float)$sourceMetadata[$field]-(float)$inputs[$field])<0.0000005;
  $financeSourceGuide[$symbol]['origin'].=' Última etiqueta de fuente API conservada: '
    .(trim((string)($sourceMetadata['fuente']??''))?:'sin descripción')
    .'; actualización de esa fila: '.($sourceMetadata['updated_at']??'sin fecha').'. '
    .($matches?'El valor coincide numéricamente con esa fila; esto no prueba su procedencia ni la fecha de observación.'
      :'El valor de esa fila no coincide con el supuesto utilizado; no se atribuye a esa fuente.');
}

// Un enlace almacenado es una referencia declarada, no una fuente primaria validada.
$betaUrl=trim((string)($inputs['beta_fuente_url']??''));
if(filter_var($betaUrl,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($betaUrl,PHP_URL_SCHEME)),['https','http'],true)
  &&parse_url($betaUrl,PHP_URL_USER)===null&&parse_url($betaUrl,PHP_URL_PASS)===null){
  array_unshift($financeSourceGuide['Beta U']['links'],['Referencia declarada en el registro · sin validar',$betaUrl]);
}
$financeSource=static function(string $symbol)use($financeSourceGuide,$h):string{
  if(!isset($financeSourceGuide[$symbol]))return '';
  $g=$financeSourceGuide[$symbol];
  $html='<details class="finance-source mt-2"><summary>Fuente y dónde consultar · '.$h($symbol).'</summary><div class="small mt-2">';
  foreach(['origin'=>'Origen del valor utilizado','consult'=>'Dónde se consigue y qué buscar','evidence'=>'Soporte que debe conservar el analista']as$key=>$label)
    $html.='<p class="mb-2"><strong>'.$label.':</strong> '.$h($g[$key]).'</p>';
  if($g['links']){
    $html.='<ul class="mb-2">';foreach($g['links']as[$label,$href])$html.='<li><a href="'.$h($href).'" target="_blank" rel="noopener noreferrer">'.$h($label).'</a></li>';
    $html.='</ul><p class="text-muted mb-0">Los enlaces de consulta no actualizan el cálculo ni acreditan por sí solos el origen del valor guardado.</p>';
  }
  return $html.'</div></details>';
};
