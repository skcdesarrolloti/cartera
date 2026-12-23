<style>
:is(#comportamiento,#caracterizacion,#objetivos-mercadeo,#comparacion-tiempos) .deal-question{display:inline-grid;place-items:center;width:23px;height:23px;padding:0;border:1px solid #2773a3;border-radius:50%;background:white;color:#155b89;font:bold 14px sans-serif;cursor:pointer}
:is(#comportamiento,#caracterizacion,#objetivos-mercadeo,#comparacion-tiempos) .deal-question:is(:hover,:focus-visible){color:white;background:#155b89}
:is(#demand-explanation,.deal-note){margin:auto;width:min(390px,85vw);max-width:none;padding:20px;background:white;color:#173b56;border:1px solid #bdd5e4;border-radius:14px;box-shadow:0 8px 36px #1234;text-align:left;white-space:normal;font:normal 16px/1.5 system-ui}
:is(#demand-explanation,.deal-note)::backdrop{background:#1234}
:is(#demand-explanation,.deal-note) p{margin:10px 0 16px}
</style>
<div id="demand-explanation" class="deal-note" popover aria-labelledby="demand-help-title">
<strong id="demand-help-title"></strong><p></p>
<button type="button" popovertarget="demand-explanation" popovertargetaction="hide">Cerrar</button>
</div>
<script>
(()=>{
 const note=document.getElementById('demand-explanation');
 const search='Cada búsqueda cuenta una vez en el período, aunque tenga varias tareas o barrios.';
 const month='Mes de la última tarea de la búsqueda dentro del período consultado.';
 const agent='Responsable de la última tarea. Puede haber intervenciones anteriores de otros consultores.';
 const group='Separa búsquedas con entrega de las que terminaron sin respuesta del cliente. Otros resultados quedan fuera de la comparación.';
 const direct='Dato registrado en la ficha de solicitud del cliente.';
 const inferred='Información recuperada de observaciones o historial. Confirma la preferencia con el cliente.';
 const ad='Dato del inmueble consultado. Es una pista y puede diferir de lo solicitado.';
 const missing='Búsquedas sin información verificable para este campo. Se desconoce la preferencia.';
 const percent='Búsquedas de la fila ÷ búsquedas únicas del período × 100.';
 const district='Una búsqueda puede aceptar varios barrios. Evita sumar las filas como si fueran clientes distintos.';
 const band='Rango del presupuesto máximo del cliente en pesos. El precio publicado queda fuera del cálculo.';
 const characteristics='Lee cada característica por separado. La fuente indica si se registró en la ficha, en notas o en un anuncio.';
 const target='La fracción indica casos en plazo sobre los evaluables. El signo + indica cuántos casos más tendrían que cumplir el plazo para alcanzar el porcentaje objetivo.';
 const guides={
   geo:['','Los barrios alternativos se conservan juntos para contar cada búsqueda una sola vez.',search,percent,direct,inferred,ad,missing,'Tipo más frecuente en la fila. En caso de empate la cifra se aplica a cada tipo.'],
   geoUnits:['','Barrio de la ficha consultada.','Búsquedas distintas con una ficha identificada en este barrio.','Referencias diferentes consultadas.','Código comercial del anuncio con más búsquedas. Si falta o es ambiguo, se presenta por verificar.','Tipo del anuncio líder.','Cada búsqueda cuenta una sola vez por anuncio.','Búsquedas del líder sobre las búsquedas con ficha en el barrio.'],
   media223:['','Primer contacto único informado por Reportes. Si falta, se usa la primera tarea como referencia provisional. Los conflictos quedan por conciliar.',search,search,'Cambio de búsquedas frente al año anterior.','Búsquedas de ese período con al menos un cierre registrado.','Búsquedas de ese período con al menos un cierre registrado.','Cambio de búsquedas con negocio frente al año anterior.','Búsquedas con negocio sobre búsquedas del medio en el año elegido.','De los negocios del año elegido, cuántos tienen un primer medio identificado por Reportes.'],
   channels:['','Canal informado o medio provisional de la primera tarea del período.','Búsquedas con un único medio de primer contacto explícito en la API.','Búsquedas sin origen confirmado. Si hay conflicto quedan por conciliar.','Suma de confirmadas y provisionales del medio.',percent],
   clients:['','Número de búsquedas diferentes de la misma persona en el período.','Personas con una clave anónima estable en esta categoría.','Total de búsquedas distintas realizadas por esas personas.'],
   listings:['','Código comercial de la ficha de la línea o mixta.','Ubicación de la ficha consultada. Puede diferir de la preferencia del cliente.','Categoría de la ficha publicada.','Se cuenta una vez cada pareja búsqueda e inmueble. Una búsqueda puede aparecer en varias referencias.'],

   business:['¿Cómo cambiaron las búsquedas y los negocios respecto al mismo mes del año anterior?'],
   months:['¿En qué meses se concentró la demanda?',month,search],
   pattern:['¿Se repiten los meses de mayor o menor demanda?',month,'Búsquedas del año anterior en el período comparable.','Búsquedas del año seleccionado en los mismos meses.','Búsquedas actuales menos las del año anterior. Una cifra negativa indica caída.','Diferencia ÷ búsquedas del año anterior × 100. Sin base positiva se muestra un guion.','Compara el mes con el promedio de cada año. Alta en ambos indica que superó los dos promedios. Un mes aislado no permite detectar un patrón.'],
   linked:['¿Qué porcentaje de esas mismas búsquedas terminó en negocio?',month,...Array(2).fill(['Búsquedas con cierre vinculado en alguna tarea del período sobre el total del grupo. Los casos recientes pueden seguir abiertos.','Búsquedas con cierre vinculado ÷ búsquedas de ese mes × 100. El cierre puede ocurrir después.']).flat()],
   valuesAudit:['¿Coinciden las ventas con los registros que sustentan el valor vendido?','Mes de ejecución de la venta.',...Array(2).fill('Cantidad de registros únicos con precio positivo cuya suma coincide con el valor ejecutado. El guion indica conciliación pendiente. No se suma a Ventas.')],
   signals:['¿Qué motivos conviene verificar en las búsquedas sin cierre?','Motivo identificado en la última tarea perdida o postergada. Las notas aportan indicios, no una causa comprobada.',search,search],
   plan:['¿Cuántas búsquedas necesita la empresa y qué parte se estima para Mercadeo?','Mes del presupuesto comercial. Los cierres pueden proceder de búsquedas anteriores.','Contratos que se presupuestó entregar en el mes.','Tareas presupuestadas para todo el equipo, repartidas según la meta mensual de estudios de cada consultor.','Parte de las tareas del plan atribuida a los canales de Mercadeo. Ya está incluida en el total de tareas.','Meta anual de entregas ÷ 9,45 %, redondeada hacia arriba y distribuida por entregas mensuales. Supone esa conversión por búsqueda.','Parte de las búsquedas estimadas según la participación anual de Mercadeo en tareas. Está incluida en la columna anterior.','Búsquedas estimadas menos la parte de Mercadeo. Incluye todos los demás orígenes.'],
   timing:['¿Hubo diferencias de atención entre quienes dejaron de responder y quienes cerraron?',agent,group,search,'Búsquedas cotizadas en las primeras dos horas hábiles desde la primera tarea, sobre todas las del grupo.','Primer seguimiento humano en ocho horas hábiles desde la cotización, sobre casos evaluables. Excluye estudios previos o en plazo sin retoma anterior y casos sin base.','Cantidad de búsquedas con cotización y retoma dentro de sus respectivos plazos. Cada una cuenta una vez.'],
   late:['¿Dónde hubo demora y dónde falta información para evaluarla?',agent,group,'La primera cotización superó dos horas hábiles desde la creación de la primera tarea.','No figura una cotización en las tareas de la búsqueda. Verifica el registro.','Hay evidencia de cotización, pero faltan horas válidas para medir el tiempo.','El primer seguimiento humano ocurrió más de ocho horas hábiles después de cotizar.','No se encontró una retoma registrada después de cotizar y antes del estudio.','La búsqueda llegó a estudio antes de cotizar o dentro de las ocho horas siguientes sin retoma anterior. Se excluye del cálculo de retoma.','Falta una hora válida de cotización o el historial necesario para evaluar el seguimiento.'],
   scenario:['¿Cuántos negocios adicionales podríamos lograr si mejoran los tiempos?',agent,search,'Búsquedas con entrega registrada o vinculada. Es el punto de partida.','Búsquedas sin cierre cuyo motivo registrado o inferido fue falta de respuesta del cliente.','Estimación de búsquedas de la base elegida que mejorarían en al menos una etapa. Se ponderan las brechas sin sumar dos veces la misma búsqueda.','Casos con mejora estimada × porcentaje de recuperación elegido. Los decimales expresan una expectativa.','Entregas observadas más negocios adicionales estimados. Es una simulación, no un cierre confirmado.'],
   targets:['¿Cuántos casos más deben atenderse a tiempo en cada etapa?',agent,'Desde la creación hasta el primer contacto humano. '+target,'Desde la creación hasta la primera cotización. '+target,'Desde la cotización hasta el seguimiento humano, solo en casos evaluables. '+target],
   levels:['¿Cuántas búsquedas tienen datos suficientes para definir un perfil?','Clasificación según la información disponible. Completa puede incluir datos inferidos.','Indica qué requisitos se conocen y cuáles faltan.',search,percent],
   sources:['¿Cuánto sabemos por declaración del cliente y cuánto falta confirmar?','Atributo analizado. Lee las filas por separado.',direct,inferred,ad,missing,'Total de búsquedas únicas del período para ese atributo.'],
   bands:['¿Qué preferencias concentran más búsquedas?','Tipo de inmueble o rango de presupuesto máximo de la búsqueda.',direct,inferred,ad,search,percent],
   attributes:['¿Qué características conocemos y con qué respaldo?',characteristics,direct,inferred,ad,missing],
   values:['¿Qué opciones se repiten para esta característica?','Opción o conjunto de alternativas de una búsqueda.',direct,inferred,ad],
   districts:['¿Qué barrios concentran interés y qué tipo de inmueble predomina?',district,direct,inferred,ad,'Tipo con más búsquedas dentro del barrio. El detalle indica cuántas provienen del anuncio.','Rango de presupuesto más frecuente entre quienes tienen tope conocido para el tipo predominante.'],
   districtDetail:['¿Qué tipo y presupuesto se buscan en este barrio?','Búsquedas del tipo indicado en este barrio. El total cubre sus distintos rangos.','Desglose del tipo según la ficha, las notas o el inmueble consultado, en ese orden.',band,'Búsquedas del tipo y rango de esta fila.',direct,inferred],
   segments:['¿Qué combinaciones de tipo y barrios tienen un presupuesto identificable?','Tipo de inmueble asociado al perfil.','Las alternativas se agrupan en una misma búsqueda.',search,'Valor central de los topes conocidos del grupo ordenados de menor a mayor.'],
   zones:['¿Qué zonas acepta el cliente como alternativas?',district,'Búsquedas que incluyen este barrio. Pueden aparecer también en otras zonas.'],
   pivot:['¿Qué combinaciones se repiten entre las búsquedas filtradas?'],
   profiles:['¿Qué datos respaldan el cruce y cuáles falta confirmar?']
 };
 function draw(table){
   const key=table.dataset.guide,guide=guides[key];
   const head=table.tHead?.rows[0]||table.rows[0];
   if(!head||!guide)return;
   if(guide[0]&&!table.caption){
     const caption=table.createCaption();
     caption.textContent=guide[0];
     caption.style.cssText='text-align:left;color:#006d66;font-weight:600;padding:8px 0;white-space:normal';
   }
   if(head.querySelector('button'))return;
   const headers=[...head.cells];
   const descriptions=guide.slice(1);
   if(key==='bands'&&headers.length===5)descriptions.splice(3,1);
   headers.forEach((th,i)=>{
     const title=th.textContent.trim();
     let text=descriptions[i];
     if(key==='pivot'){
       const axes=table.closest('[id$="-panel"]').querySelectorAll('[data-axes] select');
       const unit=['Cada cifra cuenta búsquedas únicas.','El porcentaje usa como base el total de la fila.','El porcentaje usa como base todas las búsquedas filtradas.'][axes[2].selectedIndex];
       text=(i===0?'Cada celda combina la opción de la fila y la columna. ':i===headers.length-1?'Suma de todas las opciones de la fila. ':'Agrupa las búsquedas de «'+axes[1].selectedOptions[0].text+'» con valor «'+title+'». ')+unit;
     }
     if(key==='profiles')text=i===headers.length-1?search:'Valor del perfil para «'+title+'». Revisa la fuente debajo del valor. Las alternativas se agrupan en una búsqueda.';
     if(!text)return;
     const btn=document.createElement('button');
     btn.type='button';
     btn.className='deal-question';
     btn.setAttribute('popovertarget',note.id);
     btn.setAttribute('aria-label','Explicar '+title);
     btn.textContent='?';
     btn.onclick=()=>{
       note.querySelector('strong').textContent=title;
       note.querySelector('p').textContent=text;
     };
     th.append(' ',btn);
   });
 }
 document.querySelectorAll('table[data-guide]').forEach(draw);
 document.addEventListener('pivot-render',event=>{
   draw(event.target);
   draw(event.target.closest('[id$="-panel"]').querySelector('table[data-guide="profiles"]'));
 });
})();
</script>
