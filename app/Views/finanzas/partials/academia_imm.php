<button type="button" id="imm-help" aria-haspopup="dialog" aria-controls="imm-guide">?&nbsp; Academia IMM</button>
<dialog id="imm-guide" aria-labelledby="imm-title">
<button type="button" autofocus id="imm-close">Cerrar</button>
<small>Academia IMM · Guía del analista</small>
<h2 id="imm-title"></h2>
<p id="imm-question"></p>
<h3>Cómo leer el resultado</h3><p id="imm-read"></p>
<h3>Qué verificar y dónde actuar</h3><p id="imm-next"></p>
<details><summary>Cómo interpretar los semáforos de gestión</summary>
<p>El mes corresponde al corte indicado. El acumulado abarca desde enero hasta ese corte. Las cantidades se suman y las tasas se calculan sobre las bases de los meses. Una persona puede aparecer en varios meses.</p>
<p>Compare el resultado con la meta de 1.8. Verde indica cumplimiento, amarillo indica riesgo y rojo pide intervención. Gris exige revisar la base, el corte o la meta. «Sin dato» indica que falta evidencia. Consulte «Cómo se mide» para ver la fórmula y el responsable.</p>
<p>Por ejemplo, si la meta mínima es 95 % y se alcanza 80 %, faltan 15 puntos porcentuales. En las tablas de competencia o variación use la leyenda local, pues el color también puede representar cantidad de datos o cambios de volumen.</p>
</details>
<details><summary>Rutina de trabajo y seguimiento</summary>
<p>Confirme operación, fechas y cobertura. Compare con el mismo período anterior y anote el indicador, la base y la brecha. Compruebe la causa con Comercial antes de asignar responsabilidades.</p>
<p>En Acciones de Mercadeo indique tarea, responsable, plazo y resultado esperado. En Plan y seguimiento verifique la evidencia y vuelva a medir en el siguiente corte. Evite crear otra tarea si ya hay una abierta.</p>
</details>
</dialog>
<style>
#imm-help,#imm-close{font-size:14px;background:white;color:#006960;border:1px solid #90c4bd;border-radius:7px;padding:7px 12px;cursor:pointer}
#imm-help{margin-right:auto;margin-left:8px}
#imm-guide{width:min(560px,90vw);max-height:85vh;box-sizing:border-box;padding:24px;border:0;border-radius:14px;color:#193c59;line-height:1.55;font-size:15px;overflow:auto;overscroll-behavior:contain}
#imm-guide::backdrop{background:#102f4966}
#imm-guide h2{font-size:1.25rem;margin:12px 0 4px}
#imm-guide h3,#imm-guide summary{font-size:1rem;color:#006860;font-weight:700}
#imm-guide h3{margin:16px 0 3px}
#imm-guide p{margin:4px 0 12px}
#imm-guide details{background:#f1f7fa;margin:8px 0;padding:10px 12px;border-radius:7px}
#imm-guide summary{cursor:pointer}
#imm-close{float:right}
</style>
<script>
(()=>{
 const modal=document.getElementById('imm-guide')
 const lessons={
 '1':['¿Cumplimos las metas comerciales?','Compare ejecución mensual y acumulada con el presupuesto de la misma línea.','Localice el indicador con mayor brecha y valide su fuente antes de ajustar el plan.'],
 '1.1':['¿Cuánto debemos crecer?','Distinga la base histórica, la proyección y el objetivo aprobado.','Compruebe si las búsquedas y la conversión previstas alcanzan para los negocios esperados.'],
 '1.2':['¿Quién originó la oportunidad?','Separe propietarios que ofrecen inmuebles, futuros arrendatarios y compradores. Compare captaciones, entregas o ventas según el grupo.','Verifique el origen sin identificar antes de redistribuir recursos. Revise los referidos en 5.3.1.'],
 '1.3':['¿Estamos aprovechando los medios contratados?','Compare cupos usados, consultas únicas, visitas realizadas y negocios. Separe el costo del período de la fecha de pago.','Revise avisos vencidos y cupos sin uso. Para fachadas confirme la solicitud del propietario.'],
 '1.4':['¿Qué resultado obtuvo la empresa?','Compare presupuesto y ejecución al mismo corte. Un retiro reduce inventario y una recaptación recupera oferta.','Revise faltantes por barrio y valide qué inmuebles pueden regresar antes de pedir nuevas captaciones.'],
 '1.4.3':['¿En qué barrio necesitamos más presencia?','Compare las fichas del líder con el total observado y con la oferta de SuCasa. La cuota describe anuncios visibles.','Valide la cobertura en 4.1, los retiros en 1.4.4 y la demanda antes de priorizar el mes siguiente.'],
 '1.4.4':['¿Qué inmuebles propios podemos recuperar?','Siga el primer retiro por inmueble, año y línea. Para comparar regresos a 90 días use solo casos con seguimiento suficiente.','Confirme la causa del retiro, el regreso y el permiso de contacto antes de preparar una campaña.'],
 '1.5':['¿Cómo va el desempeño de Mercadeo?','Revise resultado, meta y peso de cada indicador. Identifique qué meses tienen evidencia.','Priorice la brecha con mayor impacto y acuerde una medida verificable con el responsable.'],
 '1.6':['¿Qué programa requiere apoyo?','Abra el programa y compare ejecución mensual, acumulada y meta de la misma línea.','Revise el soporte del indicador y registre una acción correctiva sin volver a contabilizar el resultado en 1.5.'],
 '1.7':['¿Qué oportunidades se descartaron?','Revise el motivo, el responsable acreditado y la evidencia. Diferencie una tarea asignada de un descarte realizado.','Escalar a Supervisión las visitas descartadas sin revisión. Verificar posibles recuperaciones antes de cerrar.'],
 '1.8':['¿Cómo se determina el cumplimiento?','Una meta mínima se alcanza al igualarla o superarla. Un máximo se cumple al quedar en el límite o por debajo. Revise unidad, vigencia y línea.','Compare con la historia y capacidad del equipo. Documente la razón del cambio y conserve la meta aprobada hasta su revisión.'],
 '2':['¿Qué está pidiendo el cliente?','Una búsqueda puede generar varias tareas. Compare búsquedas únicas de la misma línea y período.','Verifique cobertura y contraste con Oferta. Documente el diagnóstico aquí y ejecute en Acciones de Mercadeo.'],
 '2.1':['¿Está documentada la necesidad?','Revise presupuesto, ubicación, tipo y requisitos. Distinga lo confirmado por el cliente de lo deducido de un anuncio.','Localice los campos por confirmar en 2.1.5 y pida al consultor validar la necesidad.'],
 '2.1.5':['¿Qué proporción de fichas está completa?','Divida búsquedas con todos los campos aplicables completos entre búsquedas evaluadas. Tener un teléfono o identificar a la persona no basta.','Distinga intento, conversación y presupuesto confirmado. Verifique Llamadas y la integración antes de concluir que hubo una omisión.'],
 '2.2':['¿Dónde y cuándo cambia la demanda?','Compare meses cerrados equivalentes. La señal de fichas completas mide calidad del registro en toda la línea.','Revise la cobertura de la consulta elegida y cruce la necesidad con el inventario disponible.'],
 '2.2.1':['¿Cuándo debemos prepararnos?','Observe si los aumentos coinciden en los mismos meses de ambos años. Dos años solo dan una señal inicial.','Revise las ventanas de 30, 60 y 90 días junto con disponibilidad, referidos y faltantes de captación.'],
 '2.2.2':['¿Dónde se concentra el interés?','Distinga las búsquedas de un solo barrio de las que admiten varias zonas. Revise la base de cada mapa o tabla.','Compruebe oferta compatible en 2.2.2.6 y faltantes futuros en 2.2.2.7.'],
 '2.2.2.6':['¿Tenemos alternativas para las necesidades observadas?','Cada perfil combina barrio y tipo. Una coincidencia inicial exige verificar precio, área y disponibilidad.','Priorice perfiles con menos de tres opciones y valide el presupuesto antes de solicitar captación.'],
 '2.2.2.7':['¿Dónde anticipar búsquedas adicionales?','La distribución territorial reparte la brecha de la línea entre barrios.','Cruce con 2.2.3.5. Es la misma meta distribuida por medio y barrio y se cuenta una sola vez.'],
 '2.2.3':['¿Qué canal trae búsquedas que se convierten en negocios?','Compare volumen y proporción con cierre. Compruebe cuántos orígenes se conocen por primer contacto.','Valide costos en 1.3 y disponibilidad local antes de preparar una campaña.'],
 '2.2.3.5':['¿Qué medio conviene en cada barrio?','Compare búsquedas y negocios del mismo barrio y operación. Una tasa alta con pocos casos es frágil.','Compruebe que el reparto por canal conserve el total de 2.2.2.7 antes de pasar a Acciones.'],
 '2.2.4':['¿La misma persona abrió varias búsquedas?','Cada identificador cuenta una vez. Se divide el número de personas con dos o más búsquedas por el total de personas identificables. Tres inmuebles consultados dentro de una búsqueda siguen siendo una búsqueda.','Revise con Supervisión si cambió la necesidad, se duplicó la ficha o quedó una solicitud pendiente. El porcentaje de fichas completas de 2.1.5 evalúa otra pregunta.'],
 '2.2.5':['¿Qué anuncios atraen a más interesados?','Cuente búsquedas distintas vinculadas al anuncio consultado. Una misma búsqueda puede incluir varios inmuebles.','Si hay interés sin cierre, contraste precio, vigencia y visitas realizadas en Comercial y 3.4.'],
 '2.2.6':['¿Qué segmento explica el resultado?','Elija una variable en filas y otra en columnas. Lea primero los totales y los casos sin dato.','Cambie un filtro por vez y compruebe la base antes de generalizar.'],
 '2.3':['¿Qué necesidades quedaron sin resolver?','Separe pérdida, postergación y caso abierto. Verifique la fecha de retoma y el motivo documentado.','Lleve a Supervisión los casos sin gestión y revise alternativas vigentes antes de reactivar.'],
 '2.4':['¿Qué oportunidad queda fuera de las consultas habituales?','Distinga hipótesis de demanda potencial y negocios efectivamente observados.','Contraste la oportunidad con cierres comparables y pruebe una campaña medible antes de ampliar.'],
 '3':['¿Qué oferta podemos presentar?','Compare la ficha vigente con la necesidad confirmada y distinga inventario total de oferta disponible.','Revise la disponibilidad con el responsable antes de recomendar el inmueble.'],
 '3.1':['¿Qué parte del inventario se puede cotizar?','Verifique vigencia, precio, autorización y estado de la ficha. Las fichas mixtas pueden figurar en ambas líneas.','Identifique pendientes de renovación y confirme disponibilidad antes de promover.'],
 '3.2':['¿Cuántos inmuebles hacen falta?','Compare demanda compatible y opciones disponibles por perfil. Separe crecimiento de reposición.','Cruce con 4.7 y 1.4.4 para priorizar recuperaciones y captaciones factibles.'],
 '3.3':['¿Cómo ampliar la oferta?','Compare captaciones, productividad y costos por fuente y modalidad.','Priorice fuentes con inventario útil y confirme su rotación antes de ampliar inversión.'],
 '3.4':['¿Por qué un inmueble sigue disponible?','Compare días publicado, consultas y precio por m² con inmuebles del mismo sector, tipo y tamaño.','Valide precio y presentación con el propietario y programe una nueva medición.'],
 '4':['¿Qué ofrece la competencia?','La información corresponde a anuncios observados en un corte. La cobertura puede ser parcial.','Verifique fuentes y fecha antes de interpretar una ausencia de anuncios.'],
 '4.1':['¿Quién publica en el segmento?','La participación se calcula sobre referencias observadas. Compruebe cobertura y fecha por firma.','Revise faltantes de fuentes antes de comparar posiciones.'],
 '4.2':['¿Quién lidera cada barrio?','Compare volumen y cuota por firma con la oferta propia. Revise el total de referencias del barrio.','Contraste demanda y rentabilidad antes de proponer metas de penetración.'],
 '4.3':['¿Qué precios se están solicitando?','Compare por tipo y rango de área. La mediana es el valor central y el coeficiente de variación indica dispersión respecto al promedio.','Revise cuántas fichas tienen precio y área válidos. Contraste con cierres antes de sugerir un precio.'],
 '4.4':['¿Cuánto tiempo permanece visible una publicación?','Compare cortes equivalentes. Los días observados solo cubren el seguimiento disponible.','Una desaparición puede ser retiro o republicación. Exija evidencia antes de contar un negocio.'],
 '4.5':['¿Cómo atraen interesados otras firmas?','Compare calidad del anuncio, frecuencia y respuesta. Separe alcance público de contactos y negocios atribuibles.','Pruebe un formato con enlace identificado y mida su resultado por operación.'],
 '4.6':['¿Qué ofrecen las firmas al propietario?','Compare beneficios, condiciones y canales de servicio publicados.','Compruebe vigencia y alcance antes de adaptar una propuesta para SuCasa.'],
 '4.7':['¿Qué nos piden y quién lo tiene?','Distinga coincidencias completas y parciales. Valide barrio, presupuesto, tipo y fecha del anuncio.','Confirme viabilidad antes de priorizar. Si falta oferta, revise recuperación, colaboración o captación.'],
 '4.8':['¿Qué inmueble conviene buscar primero?','Cruce el faltante con demanda confirmada y disponibilidad externa verificable.','Traslade la prioridad a Acciones con responsable, plazo y evidencia esperada.'],
 '5':['¿Cómo cuidar la relación con el cliente?','Identifique el vínculo, el beneficio pertinente y los permisos de contacto.','Coordine la comunicación con el módulo de difusión existente y mida las respuestas.'],
 '5.1':['¿A quién podemos ayudar?','Distinga rol, vínculo vigente, ubicación y permiso por canal. Una misma persona puede tener varios roles.','Depure duplicados y valide el beneficio y la autorización antes de segmentar.'],
 '5.2':['¿Qué acompañamiento corresponde?','Revise la etapa de la relación, el último contacto y el compromiso pendiente.','Asigne responsable y fecha. Verifique si el cliente recibió respuesta.'],
 '5.3':['¿Qué relaciones generan continuidad?','Compare referidos, respuestas, renovaciones y negocios vinculados a cada actor.','Revise el resultado con el responsable y excluya de la difusión a quienes no autorizaron contacto.'],
 '5.3.1':['¿Quién puede recomendar un inmueble?','Filtre por vínculo territorial y autorización. Distinga personas elegibles, invitadas, referidos y captaciones efectivas.','Valide el segmento en Comercial y use la difusión existente. Registre el actor de origen hasta el cierre.'],
 'Mercado y publicidad':['¿Qué medios apoyan los objetivos?','Compare inversión, uso de cupos y resultados atribuibles al mismo período.','Confirme la atribución y revise el aprovechamiento del contrato antes de cambiar la inversión.'],
 'Acciones de Mercadeo':['¿Qué vamos a ejecutar?','Parta de una brecha documentada, su causa probable y un resultado verificable.','Defina tarea, responsable, vencimiento y evidencia. Busque primero si existe una acción en curso.'],
 'Plan y seguimiento':['¿Qué sigue pendiente?','Revise fecha acordada, avance, responsable y evidencia de aceptación.','Resuelva bloqueos en la reunión de seguimiento y cierre solo después de comprobar el resultado.']
 }
 const visible=e=>e.getClientRects().length>0
 const selected=selector=>[...document.querySelectorAll(selector)].filter(visible).map(e=>e.textContent.trim())
 document.getElementById('imm-help').onclick=()=>{
   const top=selected('.advisor-menu .report-nav:not([data-group]) a[aria-current]')[0]||''
   const numeric=s=>s.match(/^\d+(?:\.\d+)*/)?.[0]
   const base=numeric(top)||top
   const titles=[top,...selected('.advisor-menu [data-group] a[aria-current],main>section nav [aria-current],main>section nav [aria-pressed=true],#panel41 .bar41 button[aria-pressed=true]')]
   const chosen=titles.filter(t=>numeric(t)?.split('.')[0]===base).sort((a,b)=>numeric(b).length-numeric(a).length)[0]||top
   let key=numeric(chosen)||chosen
   while(!lessons[key]&&key.includes('.'))key=key.slice(0,key.lastIndexOf('.'))
   const lesson=lessons[key]||['¿Qué decisión necesita tomar?','Seleccione la operación y el período. Revise la fuente y el número de casos disponibles.','Compruebe la información antes de asignar una acción.']
   document.getElementById('imm-title').textContent=chosen||'Inteligencia de Mercados'
   ;['question','read','next'].forEach((id,i)=>document.getElementById('imm-'+id).textContent=lesson[i])
   modal.querySelectorAll('details').forEach(d=>d.open=false)
   modal.showModal()
   modal.scrollTop=0
 }
 document.getElementById('imm-close').onclick=()=>modal.close()
})()
</script>
