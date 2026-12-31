<section id="automatizaciones" hidden>
<style>
#automatizaciones [hidden]{display:none!important}
#automatizaciones .aflow{display:flex;flex-wrap:wrap;align-items:end;gap:10px;margin:12px 0}
#automatizaciones :is(select,input,button){font:inherit;border:1px solid #b6cedc;border-radius:7px;padding:8px;background:white;color:#163c5e;max-width:100%}
#automatizaciones label{font-size:.92em;font-weight:600;display:grid;gap:4px}
#automatizaciones button{cursor:pointer}
#automatizaciones [aria-pressed=true]{background:#006f68;color:white}
#automatizaciones .apane{background:#f0f7f9;padding:14px;border-radius:9px;margin:10px 0}
#automatizaciones .atable{max-height:52vh;overflow:auto}
#automatizaciones table{width:100%;border-collapse:separate;border-spacing:0}
#automatizaciones :is(td,th){padding:9px;text-align:left;vertical-align:top;white-space:normal;border-bottom:1px solid #dbe7ef;line-height:1.4}
#automatizaciones th{background:#e5f1f7;position:sticky;top:0}
#automatizaciones small{display:block;margin-top:4px;color:#445f70}
#automatizaciones input[type=number]{width:6em}
#automatizaciones .urgent{color:#943813;font-weight:bold}
#automatizaciones .cards35{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin:14px 0}
#automatizaciones .cards35 div,#automatizaciones .entry35{background:#eff7f8;border-radius:9px;padding:14px}
#automatizaciones .cards35 strong{display:block;font-size:1.6em;color:#00645c}
#automatizaciones .badge35{display:inline-block;font-weight:600;padding:4px 8px;border-radius:6px;white-space:nowrap}
#automatizaciones .badge35.green{background:#d9f3e6;color:#075742}
#automatizaciones .badge35.red{background:#ffe5e0;color:#932713}
#automatizaciones .badge35.amber{background:#fff1c7;color:#744600}
#automatizaciones .badge35.blue{background:#e1eefb;color:#124878}
#automatizaciones .summary35 progress{display:block;width:90px;accent-color:#007269}
#automatizaciones .summary35 td{overflow-wrap:anywhere}
#automatizaciones .summary35 textarea{font:inherit;max-width:100%;padding:8px}
#automatizaciones .summary35 summary{cursor:pointer;color:#00645c}
#automatizaciones .summary35 table{min-width:880px}
#automatizaciones .summary35 .atable{margin-top:8px}
</style>
<h2>Plan y seguimiento · Automatizaciones</h2>
<p>¿Qué tareas repetitivas podemos delegar al sistema y cuánto trabajo quedaría para cada cargo? Use la matriz para acordar prioridades con Ingeniería. Mida después el tiempo que requieren las excepciones y el trabajo en campo.</p>
<div class="aflow"><button type="button" aria-pressed="true">Matriz de procesos</button><button type="button" aria-pressed="false">Carga por cargo</button></div>
<div class="aflow">
<label>Numeral<select><option value="">Todos los frentes</option></select></label>
<label>Prioridad propuesta<select><option value="">Todas</option><option>Alta</option><option>Media</option></select></label>
<label>Punto de partida<select><option value="">Todos</option></select></label>
<label>Responsable propuesto<select><option value="">Todos</option></select></label>
<label>Buscar proceso<input type="search" placeholder="Ej. retiros, visitas"></label>
<button type="button">Limpiar filtros</button>
</div>
<div data-catalog>
<div class="apane"><b>Cómo leer la matriz</b>
<p>Alta indica riesgo de perder oportunidades, contactar sin permiso o tomar decisiones con datos incompletos. Media identifica mejoras de eficiencia. «Análisis en Financiera» identifica los 13 procesos con integración pendiente. «Automático al abrir» identifica los 8 internos, «En Comercial» identifica un flujo que se debe reutilizar y «Por integrar» requiere validar o conectar fuentes.</p>
Resultados reúne 8 procesos internos y el análisis de 13 mixtos para usuarios con acceso de gestión. Ingeniería muestra los 14 restantes en orden de implementación propuesto. La frecuencia indica cuándo revisar cada resultado. Esta matriz no programa envíos ni certifica que existan tareas automáticas en el servidor. En cada ejecución registre fecha, línea, origen, responsable, resultado y errores. Evite repetir tareas con la misma referencia, período y acción.</div>
</div>
<div data-load hidden class="apane">
<h3>Simulación mensual · Analista de Inteligencia Inmobiliaria y Mercadeo y Auxiliar Inmobiliario Comercial</h3>
<p>Mida un mes representativo. Por proceso y cargo registre casos al mes y minutos por caso antes y después de automatizar. Incluya la revisión de excepciones, desplazamientos y verificaciones. Para una labor compartida use solo la fila Empresa. Si se mide por operación, use Arriendos y Ventas sin duplicar la misma labor.</p>
<div class="aflow"><label>Medición<select><option>Empresa</option><option>Arriendos</option><option>Ventas</option></select></label><label>Horas disponibles del analista al mes<input type="number" min="0" step="any"></label><label>Horas disponibles del auxiliar al mes<input type="number" min="0" step="any"></label></div>
<p>Horas = casos × minutos ÷ 60. El resumen incluye las tres mediciones de los procesos filtrados. Un campo vacío queda pendiente. Use cero para confirmar que no hay trabajo. Los valores permanecen únicamente mientras esta página esté abierta.</p>
<div aria-live="polite" data-result></div>
</div>
<p role="status"></p>
<div class="atable"><table><thead></thead><tbody></tbody></table></div>
<p><b>Decisión de Gerencia.</b> Contraste las horas que quedarían después de automatizar con la capacidad disponible y el margen incremental del simulador 3.3.3.6. No atribuya al auxiliar el tiempo de los consultores ni contabilice dos veces la misma captación.</p>
<?php if(!empty($mayUpdate)&&empty($personalLine)):
$plan35=max(2027,(int)$year);
$closed35=\App\Services\StrategicObjectivesService::closedMonth($plan35);
$month35=$m&&$m<=$closed35?$m:$closed35;
?>
<div hidden id="runSKC35" data-line="<?= $sales?'venta':'arriendo' ?>" data-actual="<?= (int)$year ?>" data-period="<?= (int)$m ?>" data-cut="<?= (int)\App\Services\StrategicObjectivesService::closedMonth($year) ?>" data-plan="<?= $plan35 ?>" data-month="<?= $month35 ?>" data-key="<?= hash('sha256',serialize([$area,$actor??0,$year,$m])) ?>">
<p>8 internos · 13 mixtos con análisis en Financiera e integración pendiente · 14 a cargo de Ingeniería. Cada línea se calcula al abrirla. Actualice después de un nuevo corte. Estos resultados no cambian presupuestos, crean tareas ni envían mensajes.</p>
<div class="aflow"><button type="button" data-line="arriendo">Arriendos</button><button type="button" data-line="venta">Ventas</button><button type="button" data-refresh>Recalcular línea</button></div>
<p data-state aria-live="polite"></p><progress max="21" value="0" style="width:100%"></progress>
<div class="aflow" data-families></div>
<script type="application/json" id="sources35"><?= json_encode([
 'labels'=>\App\Services\CompanyResults14::LABELS,'months'=>$company14[$year]['months']??null,
 'portals'=>\App\Services\PortalReview::MEDIA,
 'date'=>substr((string)($promotionData['slots']['generado']??''),0,10),
 'slots'=>array_map(static fn($v)=>array_intersect_key($v,array_flip(['portal','producto','unidad','contratados','consumidos','asignados'])),$promotionData['slots']['productos']??[])
],JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<div data-picker class="aflow"></div>
<div data-detail></div>
</div>
<script><?php readfile(__DIR__.'/mixtos35.js');readfile(__DIR__.'/automatizaciones35.js') ?></script>
<?php endif ?>
<script>
;(()=>{
const root=document.getElementById('automatizaciones'),q=s=>root.querySelector(s)
const processes=`
01|1.1 · 1.4.1 · 1.5|Control de presupuesto y ejecución|Medir avance mensual y acumulado por línea.|Cierre mensual|Al consultar|Analista|Cruzar Presupuesto y ejecución sin duplicar metas de consultores.|Brecha por indicador y responsable. Distinguir meta ausente de cero.
02|1.2 · 5.3.1|Origen de oportunidades|Identificar quién aporta captaciones y negocios.|Al crear una oportunidad|Por integrar|Analista|Vincular primer contacto, actor, medio y código de negocio.|Casos con origen verificable y lista de registros sin vínculo.
03|1.3 · 1.4.6|Aprovechamiento de portales anuales|Aprovechar el contrato vigente por operación.|Uso mensual y renovación anual|Por integrar|Analista|Revisar ocupación de cupos, ascensos, contactos, visitas y cierres. Contabilidad distingue anticipos, cuotas trimestrales y mensuales.|Reubicar cupos ociosos y mejorar anuncios. Comparar resultados con el costo anual al renovar, sin sumar dos veces los pagos.
04|1.3.4|Avisos de fachada|Mantener visibles solo avisos solicitados por el propietario.|Programación diaria|En Comercial|Auxiliar|Reutilizar órdenes de instalación, retoque y retiro. Exigir solicitud vigente.|Ruta por barrio con evidencia de ejecución y pendientes vencidos.
05|1.3.4 · 1.7|Visita después de cotizar|Evitar cotizaciones sin conversación ni seguimiento.|Cada cotización|Por integrar|Supervisión|Crear o actualizar obligación de visita. Escalar rechazo documentado o vencimiento.|Cotizaciones sin visita realizada. Excluir citas programadas o canceladas.
06|1.4.3 · 4.2|Penetración territorial|Fijar prioridades del mes siguiente.|Tras validar los cortes mensuales|Al consultar|Analista|Recalcular líder, demanda, brecha y reposición. Guardar versión del plan.|Cinco barrios por línea con necesidad mensual. Alertar si falta un corte.
07|1.4.4 · 1.4.3|Recuperar antes de captar|Reducir la búsqueda nueva donde existe oferta recuperable.|Cada revisión territorial|Al consultar|Auxiliar|Cruzar retiros, tipo y presupuesto. Excluir vetos, cierres, ocupados y regresos.|Fichas para validar y faltante simulado. No descontar hasta confirmar el regreso.
08|1.4.5 · 5.3.3|Recaptación comprobada|Reconocer únicamente regresos autorizados y cotizables.|Al volver a publicar|Por integrar|Analista|Validar permiso, ciclo, precio y disponibilidad. Conciliar con el retiro.|Una recaptación por ciclo y línea. Seguimiento a 90 días separado de la cuota mensual.
09|1.6 · 1.7|Descartes y constancia|Detectar pérdidas por consultor, portal y motivo.|Cada descarte y cierre mensual|Al consultar|Supervisión|Exigir motivo y evidencia. Escalar reincidencia y reasignar pendientes de retirados.|Casos sin soporte y cumplimiento mensual por consultor.
10|2.1 · 4.7|Calidad de solicitudes|Evitar demandas incompletas o imposibles de cruzar.|Al registrar una llamada|Por integrar|Supervisión|Validar barrio, tipo, presupuesto y línea en Llamadas. Separar dato directo de inferido.|Solicitudes utilizables y tarea de aclaración para datos faltantes.
11|2.2 · 2.3|Demanda sin atender|Recuperar oportunidades antes de que se enfríen.|Revisión diaria|Por integrar|Supervisión|Cruzar solicitudes, asignación, conversación y siguiente compromiso.|Cola sin tarea o con gestión vencida, con responsable y plazo.
12|2.4.1 · 2.4.2 · 2.4.3|Demanda potencial|Distinguir interés exploratorio de intención comercial.|Semanal|Al consultar|Analista|Agrupar señales sin duplicar solicitudes ya atendidas y contrastar cierres.|Perfiles que requieren comprobar interés antes de financiar una campaña.
13|3.1.6 · 3.1.9|Calidad y vigencia de fichas|Prevenir ofertas incompletas y precios atípicos.|Cada alta o modificación|Por integrar|Auxiliar|Aplicar campos por tipo y comparar precio por m² entre áreas similares.|Excepciones con causa, evidencia y responsable de corrección.
14|3.1.7 · 3.1.8|Desviaciones de inventario|Detectar segmentos rezagados frente a metas.|Mensual|Al consultar|Analista|Comparar oferta cotizable y metas por barrio, tipo y línea.|Brecha con listado de fichas, tamaño de muestra y dispersión.
15|3.2.2 · 3.2.3|Validar oferta recuperable|Resolver fichas vencidas antes de abrir una búsqueda.|Diaria|Al consultar|Analista|Cruzar demanda con oferta y verificar disponibilidad con el propietario autorizado.|Cupos cubiertos, pendientes y faltantes sin trasladar excedentes de otro perfil.
16|3.2.4 · 3.2.7|Reposición y captación neta|Cubrir salidas sin duplicar prioridades.|Cierre mensual|Al consultar|Analista|Deduplicar retiros y salidas comerciales por referencia y línea.|Cupos de reposición separados del crecimiento neto.
17|3.3.2 · 3.3.3|Productividad de canales|Priorizar fuentes con aporte comprobable.|Mensual|Al consultar|Analista|Conciliar captaciones, cierres y costos reales, separando estimaciones.|Margen por fuente y alertas por costos sin conciliar.
18|3.4|Preparación para publicar|Reducir reprocesos antes de promocionar.|Antes de publicar|Por integrar|Auxiliar|Comprobar fotos, condiciones, precio comparable y autorización.|Ficha apta o lista de correcciones para Comercial.
19|4.1 · 4.4|Corte de las 16 inmobiliarias|Medir presencia y rotación visible con meses comparables.|Mensual|Por integrar|Ingeniería|Consultar fuentes autorizadas, validar cobertura y conservar cortes por firma.|Historial de altas, cambios y retiros observados. Desaparición de anuncio no acredita cierre.
20|4.2 · 4.3|Comparables por barrio|Detectar brechas de precio y cobertura.|Después de cada corte|Al consultar|Analista|Agrupar por tipo, área y modalidad. Controlar duplicados y ubicación.|Mediana por m², dispersión y advertencias de muestra insuficiente.
21|4.5.4 · 1.3|Atribución de publicidad digital|Saber qué publicación genera negocio.|Por contacto y cierre|Por integrar|Analista|Conservar campaña y UTM desde enlace, WhatsApp o llamada hasta el negocio.|Contactos, visitas, captaciones y costo por cierre atribuible.
22|4.6 · 4.8|Captación dirigida|Preparar la propuesta para cada oportunidad.|Semanal|Por integrar|Auxiliar|Contrastar servicio, disponibilidad, exclusividad y posibilidad de colaboración.|Opciones verificadas para Comercial con evidencia y fecha.
23|4.7.2 · 3.2|Prioridades semanales|Concentrar esfuerzos en necesidades viables.|Cada semana|Al consultar|Analista|Aplicar cupos y ponderaciones a demanda, SuCasa y competencia.|Lista ordenada por línea con puntaje y presupuestos por validar.
24|5.1.2 · 5.1.3|Permisos y red de actores|Evitar duplicados y contactos no autorizados.|Antes de cada difusión|En Comercial|Analista|Verificar titular, finalidad, canal, bajas y vigencia. Detener casos dudosos.|Personas habilitadas y excluidas por motivo, sin duplicar actores.
25|5.1.4 · 5.3.1|Campañas de referidos|Cubrir el faltante del barrio con aliados.|Tras confirmar la necesidad|Al consultar|Analista|Preparar segmento y cuota. Reutilizar Difusión de campañas con aprobación.|Borrador por barrio y trazabilidad desde referido hasta cierre.
26|5.2.1 · 5.2.2|Beneficios y Club PPH|Reconocer aportes válidos de aliados.|Al validar el aporte|Por integrar|Auxiliar|Aplicar reglas vigentes de beneficios y detectar reconocimientos repetidos.|Propuesta de reconocimiento sujeta a aprobación y costo por resultado.
27|5.2.3 · 5.3.3|Reactivación de propietarios|Consultar si desean volver a ofrecer su inmueble.|Según motivo y ventana de seguimiento|Por integrar|Analista|Agrupar fichas por propietario. Verificar permisos, detener al responder o revocar.|Una gestión por propietario y siguiente paso asignado a Comercial.
28|5.2.4|Informes a propietarios|Informar avances de promoción y proponer correcciones.|Según compromiso vigente|Por integrar|Analista|Cruzar publicación, consultas, cotizaciones y visitas efectivas por ficha.|Informe revisable con acciones y constancia de entrega autorizada.
29|5.3.2 · 5.3.4|Satisfacción y fidelización|Atender inconformidades y medir permanencia.|Al cerrar una etapa de servicio|Por integrar|Analista|Vincular respuesta, caso y responsable. Resolver reclamos antes de invitar a recomendar.|Casos pendientes, tiempo de resolución y recomendaciones verificadas.
30|Plan y seguimiento|Agenda de trabajo|Asignar solo las excepciones que requieren intervención humana.|Inicio de jornada|Por integrar|Supervisión|Unificar pendientes por caso y responsable. Reasignar ausencias y escalar vencimientos.|Agenda por cargo, barrio, fecha, prioridad y evidencia de cierre.
31|Plan y seguimiento|Control de ejecuciones|Detectar fallas antes de usar cifras incompletas.|Al terminar cada proceso|Por integrar|Ingeniería|Registrar duración, cobertura, errores y reintentos sin duplicar acciones.|Bitácora por proceso y alerta al responsable si falta una fuente.
32|1.3 · 4.5|Vallas, impresos y revista Esencia|Saber qué pieza o ubicación origina oportunidades.|Al recibir una consulta|Por integrar|Analista|Identificar la pieza con enlace, QR o código de origen y cruzar su costo.|Contactos y negocios por pieza. Separar los casos sin atribución.
33|3.3.3 · 1.3.4|Conciliación del trabajo en campo|Evitar pagar dos veces por la misma gestión.|Antes del cierre mensual|Por integrar|Contabilidad|Cruzar órdenes, soportes, cuentas de cobro y compensación. Diferenciar empleado y contratista.|Diferencias para revisión sin autorizar pagos automáticos.
34|4.5.4|Observatorio y contenidos|Convertir estudios de mercado en oportunidades.|Al validar el corte mensual|Por integrar|Analista|Preparar comparativos agregados para LinkedIn, redes y Esencia. Someter cifras a revisión.|Borrador con fecha, fuente y muestra, sin divulgar datos personales.
35|5.2.2 · 5.2.3|Novedades y vencimientos|Anticipar renovaciones y solicitudes de actualización.|Según fecha contractual|En Comercial|Analista|Consolidar hitos por contrato y revisar si ya hay una gestión abierta.|Avisos internos y casos de excepción por fecha, sin repetir comunicaciones.
`.trim().split('\n').map(row=>row.split('|'))
processes.sort((a,b)=>a[1].localeCompare(b[1],'es',{numeric:true}))
const [catalog,load,clear]=root.querySelectorAll('button')
const run=document.getElementById('runSKC35')?document.createElement('button'):null
if(run){run.type='button';run.textContent='Resultados · 8 internos y 13 mixtos';catalog.after(run)}
const [area,priority,state,owner,scope]=root.querySelectorAll('select')
const [search,...capacity]=root.querySelectorAll('input')
const head=q('thead'),body=q('tbody'),status=q('[role=status]'),result=q('[data-result]')
const roles=['Analista','Auxiliar'],entries=new Map()
const mixed=new Set('01 02 03 09 13 15 17 18 21 22 25 28 32'.split(' '))
for(const p of processes)if(mixed.has(p[0]))p[5]='Análisis en Financiera · Integración pendiente'
const delivered=new Set(['06','07','12','14','16','20','23','34'])
for(const p of processes)if(delivered.has(p[0]))p[5]='Automático al abrir'
const high=new Set('02 04 05 06 07 08 09 10 11 13 15 16 18 19 23 24 25 27 30 31'.split(' '))
const level=id=>high.has(id)?'Alta':'Media'
const group=p=>p[1].split('.')[0]
for(const [select,values] of [[area,processes.map(group)],[state,processes.map(p=>p[5])],[owner,processes.map(p=>p[6])]]){
 for(const value of [...new Set(values)].sort())select.add(new Option((select===area?({'1':'1. Objetivos','2':'2. Demanda','3':'3. Oferta','4':'4. Competencia','5':'5. Relacionamiento'})[value]:null)||value,value))
}
const norm=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase()
const fmt=n=>n.toLocaleString('es-CO',{maximumFractionDigits:2})
const add=(parent,tag,text)=>{const el=document.createElement(tag);el.textContent=text;parent.append(el);return el}
const stages=["Controles comunes","Atención comercial","Inventario y territorio","Contratos, costos y fidelización"]
const roadmap=[["31",1,[],"Guardar proceso, línea, corte, fuente, inicio, fin, cobertura y error. Reintentar con la misma clave de ejecución y conservar el último corte válido.","Simular una fuente caída y dos reintentos. Debe quedar una alerta, el corte anterior visible y una sola versión válida al recuperarse."],
["30",1,["31"],"Usar las tareas de Comercial. Identificar caso, acción, responsable, suplente, plazo y evidencia. Escalar vencidos a Supervisión.","Reasignar un caso por ausencia y repetir el evento. Debe quedar una tarea activa con historial del responsable anterior."],
["24",1,["31"],"Cruzar los 18 actores con el titular, finalidad, canal, autorización y bajas. Revalidar en Difusión al enviar y registrar cada exclusión.","Un titular con dos fichas recibe una sola invitación por finalidad. Si revoca antes del envío, ambas fichas quedan excluidas. Probar sin envíos reales."],
["10",2,["30"],"Conservar en Llamadas la operación, barrio, tipo, moneda, rango y fuente de cada dato. Enviar los faltantes a la agenda para aclaración.","Una solicitud sin presupuesto queda pendiente. El precio del anuncio no cuenta como dato declarado. Al completar el rango se cierra la aclaración."],
["05",2,["30"],"Vincular la cotización a la búsqueda. Exigir conversación, acuerdo de visita y seguimiento. Registrar motivo y evidencia del rechazo para Supervisión.","Cotizar tres inmuebles genera una obligación. Programar y cancelar deja cero visitas realizadas y seguimiento abierto. Solo la realización comprobada suma."],
["11",2,["30","10","05"],"Revisar diariamente solicitudes sin responsable, sin tarea, sin conversación o con compromiso vencido. Distinguir rechazo sustentado de abandono.","Una solicitud vencida con tarea activa se escala sin duplicarla. Una sin tarea se asigna. Mostrar ambas en el reporte por consultor y operación."],
["04",3,["30"],"Vincular solicitud del propietario, inmueble y orden de instalación, retoque o retiro. Reutilizar la programación y guardar fecha, responsable y evidencia.","Sin solicitud vigente no se instala el aviso. Repetir una orden ejecutada no genera otro servicio. Una revocación permite gestionar el retiro."],
["19",3,["31"],"Programar un corte mensual en el servidor con fuentes autorizadas. Versionar por firma, operación y referencia. Entregar cobertura a 4.4 y 1.4.3.","Comprobar 16 firmas por dos operaciones. Si falla una combinación, identificarla, conservar el corte válido y evitar que una ausencia parezca retiro o venta."],
["08",3,["31"],"Vincular retiro y regreso por inmueble, ciclo y operación. Validar fecha, autorización para publicar, precio y disponibilidad antes de reconocer la recaptación.","Editar fotos no suma un regreso. Dos eventos del mismo ciclo y línea suman uno. La tasa a 90 días usa solo retiros con seguimiento completo."],
["27",3,["24","30","08"],"Aplicar la pausa según motivo y agrupar por titular y finalidad. Reusar Difusión. Detener ante respuesta, baja, veto, venta, contrato o republicación.","Dos fichas del mismo propietario generan una gestión. Una respuesta detiene la secuencia y asigna el seguimiento. Verificar que un reintento no reactiva el envío."],
["35",4,["30"],"Leer hitos del contrato vigente y comprobar tareas abiertas antes de avisar. Identificar contrato, evento, fecha y versión. Mantener avisos internos.","Renovar antes del vencimiento anula el aviso obsoleto. El nuevo plazo deja una sola alerta. Cualquier comunicación externa requiere el control 24."],
["33",4,["04","31"],"Conciliar orden, ejecución, soporte, cuenta de cobro, compensación y pago por evento. Separar empleado y contratista. Revisar las diferencias históricas con Contabilidad.","Dos soportes de una orden mantienen un solo evento. Un cobro sin ejecución queda observado. La conciliación no autoriza ni registra pagos."],
["29",4,["24","30"],"Unir encuesta, caso, solución y responsable. Medir tiempo de resolución y permanencia. Suspender solicitudes de recomendación ante inconformidades.","Con reclamo abierto no se invita. Al resolverlo, reevaluar permisos y duplicados antes de habilitar una invitación. Registrar el resultado."],
["26",4,["31"],"Reutilizar el registro de aliados y las reglas vigentes del Club PPH. Conciliar actor, aporte, inmueble, evento, beneficio y aprobación.","Repetir el mismo aporte produce una única propuesta. Una regla vencida queda en revisión. No emitir pagos ni reconocimientos automáticos."]]
const engineering=add(load.parentElement,'button','Ingeniería · 14')
load.before(engineering)
engineering.type='button'
const plan=add(root,'div','')
q('[data-catalog]').before(plan)
plan.hidden=true
plan.className='apane'
add(plan,'b','Orden propuesto · Pendiente de implementación y validación por Ingeniería')
add(plan,'p','El orden indica por dónde empezar. El ID conserva el número de la matriz. Los procesos con requisitos cubiertos pueden avanzar en paralelo. Ingeniería implementa y el área indicada valida la prueba en arriendos y ventas. En Comercial indica que se aprovecha un flujo existente.')
const stagesBar=add(plan,'div','')
stagesBar.className='aflow'
let filtered=[],work=false,engineeringView=false,phase=0
const stageButtons=['Todas las etapas',...stages].map((name,i)=>{
 const button=add(stagesBar,'button',i?i+' · '+name:name)
 button.type='button'
 button.onclick=()=>{phase=i;draw()}
 return button
})
const key=(p,role,i)=>[p[0],role,i].join('-')
function summary(){
 result.replaceChildren()
 for(const [j,role] of roles.entries()){
   let before=0,after=0,complete=0,conflicts=0
   for(const p of filtered){
     const [all,...lines]=[0,1,2].map(i=>entries.get(key(p,role,i))||[null,null,null])
     const started=a=>a.some(x=>x!==null)
     if(started(all)&&lines.some(started)){conflicts++;continue}
     const chosen=started(all)?[all]:lines
     if(!chosen.every(a=>a[0]===0||a.every(Number.isFinite)))continue
     complete++
     for(const [volume,old,now] of chosen)if(volume){before+=volume*old/60;after+=volume*now/60}
   }
   const cap=capacity[j].valueAsNumber
   const line=add(result,'p','')
   add(line,'b',role+' · '+complete+' de '+filtered.length+' procesos medidos')
   if(complete)add(line,'span',' · Antes '+fmt(before)+' h · Después '+fmt(after)+' h · Diferencia '+fmt(before-after)+' h')
   if(conflicts)add(line,'strong',' · '+conflicts+' con doble registro. Borre Empresa o las líneas.').className='urgent'
   if(complete!==processes.length)add(line,'small','Medición parcial. Complete los dos renglones por línea o use Empresa y quite los filtros para evaluar capacidad.')
   else if(Number.isFinite(cap)&&cap>=0)add(line,'strong',after>cap?' · Faltan '+fmt(after-cap)+' h':' · Quedan '+fmt(cap-after)+' h disponibles')
   else add(line,'small','Indique las horas disponibles del cargo para comparar.')
 }
}
const results=document.getElementById('runSKC35')
const panels=[plan.previousElementSibling,plan,q('[data-catalog]'),q('[data-load]'),status,q('.atable'),q('.atable').nextElementSibling]

let leaveExecutive=()=>{}
function switchRun(show){
 leaveExecutive()
 if(!run)return
 run.setAttribute('aria-pressed',String(show))
 results.hidden=!show
 for(const el of panels)el.hidden=show
 if(show){
   for(const b of [catalog,load,engineering])b.setAttribute('aria-pressed','false')
   results.dispatchEvent(new Event('run35'))
 }else draw()
}
if(run)run.onclick=()=>switchRun(true)
function draw(){
 engineering.setAttribute('aria-pressed',String(engineeringView))
 plan.hidden=!engineeringView
 stageButtons.forEach((b,i)=>b.setAttribute('aria-pressed',String(i===phase)))
 catalog.setAttribute('aria-pressed',String(!work&&!engineeringView));load.setAttribute('aria-pressed',String(work))
 q('[data-catalog]').hidden=work||engineeringView;q('[data-load]').hidden=!work
 filtered=processes.filter(p=>(!area.value||p[1].split(' · ').some(x=>x.split('.')[0]===area.value))&&(!priority.value||priority.value===level(p[0]))&&(!owner.value||p[6]===owner.value)&&(!state.value||p[5]===state.value)&&norm(p.join(' ')).includes(norm(search.value.trim())))
 status.textContent=filtered.length+' de '+processes.length+' procesos · '+filtered.filter(p=>high.has(p[0])).length+' de prioridad alta'+(!filtered.length?' · Revise los filtros.':'')
 head.replaceChildren();body.replaceChildren();q('.atable').scrollTop=0
 const top=head.insertRow()
 if(engineeringView){
   for(const title of ['Orden y etapa','Proceso y origen','Requisitos por ID','Entrega de Ingeniería','Prueba de aceptación'])add(top,'th',title).scope='col'
   const available=new Map(filtered.map(p=>[p[0],p]))
   let count=0,urgent=0
   roadmap.forEach(([id,stage,dependencies,delivery,test],index)=>{
     const p=available.get(id)
     if(!p||(phase&&stage!==phase))return
     count++
     if(high.has(id))urgent++
     const tr=body.insertRow(),order=tr.insertCell(),name=tr.insertCell()
     add(order,'b',String(index+1)+' · '+level(id)).className=high.has(id)?'urgent':''
     add(order,'small','Etapa '+stage+' · '+stages[stage-1])
     add(name,'b',id+' · '+p[2]);add(name,'small',p[1]+' · '+p[5]);add(name,'small','Valida · '+p[6])
     tr.insertCell().textContent=dependencies.join(', ')||'Inicio'
     tr.insertCell().textContent=delivery
     tr.insertCell().textContent=test
   })
   status.textContent=count+' de '+roadmap.length+' procesos · '+urgent+' de prioridad alta · '+(count-urgent)+' de prioridad media'+(count?'':' · Revise los filtros')
   return
 }
 const titles=work?['Proceso','Cargo','Casos al mes','Antes · min/caso','Después · min/caso','Horas antes / después']:['Proceso y origen','Objetivo','Cuándo y quién','Qué automatizar','Resultado esperado']
 for(const title of titles)add(top,'th',title).scope='col'
 for(const p of filtered){
   const [id,source,name,why,when,start,responsible,action,outcome]=p
   const title=row=>{const cell=row.insertCell();add(cell,'b',id+' · '+name);add(cell,'small',source)}
   if(!work){
     const row=body.insertRow();title(row)
     const goal=row.insertCell();goal.textContent=why
     add(goal,'small','Prioridad '+level(id).toLowerCase()).className=high.has(id)?'urgent':''
     const person=row.insertCell();person.textContent=when;add(person,'small',responsible)
     const task=row.insertCell();task.textContent=action;add(task,'small',start)
     row.insertCell().textContent=outcome
     continue
   }
   for(const role of roles){
     const row=body.insertRow();title(row);row.insertCell().textContent=role
     const k=key(p,role,scope.selectedIndex),data=entries.get(k)||[null,null,null]
     const inputs=data.map((v,i)=>{
       const field=add(row.insertCell(),'input','')
       field.type='number';field.min='0';field.step=i?'any':'1';field.value=v??'';field.placeholder='—'
       field.setAttribute('aria-label',[name,role,scope.value,titles[i+2]].join(' · '))
       return field
     })
     const total=row.insertCell()
     function recalc(){
       const [volume,old,now]=data
       total.textContent=volume===0?'0 / 0':data.every(Number.isFinite)?fmt(volume*old/60)+' / '+fmt(volume*now/60):'Pendiente'
     }
     inputs.forEach((field,i)=>field.oninput=()=>{
       data[i]=field.validity.valid&&field.value!==''?field.valueAsNumber:null
       field.setAttribute('aria-invalid',String(!field.validity.valid))
       entries.set(k,data);recalc();summary()
     })
     recalc()
   }
 }
 if(work)summary()
}
engineering.onclick=()=>{engineeringView=true;work=false;phase=0;for(const el of [area,priority,state,owner,search])el.value='';switchRun(false);if(!run)draw()}
catalog.onclick=()=>{engineeringView=false;work=false;switchRun(false);if(!run)draw()};load.onclick=()=>{engineeringView=false;work=true;switchRun(false);if(!run)draw()}
clear.onclick=()=>{phase=0;for(const el of [area,priority,state,owner,search])el.value='';draw()}
for(const select of [area,priority,state,owner,scope])select.onchange=draw
search.oninput=draw
capacity.forEach(el=>el.oninput=summary)
draw()
<?php if(!empty($mayUpdate)&&empty($personalLine)): ?>
<?php readfile(__DIR__.'/reunion35.js');readfile(__DIR__.'/resumen35.js'); ?>
if(run)leaveExecutive=installExecutive35({root,catalog,panels,results,run,load,engineering,processes,delivered,mixed,roadmap,level,add,norm})
<?php endif ?>
})()
</script>
</section>
