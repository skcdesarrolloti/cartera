<button type="button" id="aiim-help" aria-haspopup="dialog" aria-controls="aiim-guide">?&nbsp; Academia AIIM</button>
<dialog id="aiim-guide" aria-labelledby="aiim-title">
<button type="button" autofocus id="aiim-close">Cerrar</button>
<small>Academia AIIM · Analista de Inteligencia Inmobiliaria y Mercado</small>
<h2 id="aiim-title"></h2>
<p id="aiim-scope" hidden></p>
<p id="aiim-question"></p>
<h3>Cómo leer el resultado</h3><p id="aiim-read"></p>
<h3>Qué verificar y dónde actuar</h3><p id="aiim-next"></p>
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
#aiim-help,#aiim-close{font-size:14px;background:white;color:#006960;border:1px solid #90c4bd;border-radius:7px;padding:7px 12px;cursor:pointer}
#aiim-help{margin-right:auto;margin-left:8px}
#aiim-guide{width:min(560px,90vw);max-height:85vh;box-sizing:border-box;padding:24px;border:0;border-radius:14px;color:#193c59;line-height:1.55;font-size:15px;overflow:auto;overscroll-behavior:contain}
#aiim-guide::backdrop{background:#102f4966}
#aiim-guide h2{font-size:1.25rem;margin:12px 0 4px}
#aiim-guide h3,#aiim-guide summary{font-size:1rem;color:#006860;font-weight:700}
#aiim-guide h3{margin:16px 0 3px}
#aiim-guide p{margin:4px 0 12px}
#aiim-guide details{background:#f1f7fa;margin:8px 0;padding:10px 12px;border-radius:7px}
#aiim-guide summary{cursor:pointer}
#aiim-close{float:right}
main .aiim-icon{display:inline-flex;vertical-align:middle;align-items:center;justify-content:center;flex:none;width:20px;height:20px;margin-inline-start:6px;border-radius:50%;border:1px solid #82b8b5;background:white;color:#00685f;font:bold 13px/1 Arial;cursor:help;box-sizing:border-box}
main .aiim-icon::before{content:"?"}
main .aiim-icon:hover{background:#103d5a;color:white}
</style>
<script>
(()=>{
 const modal=document.getElementById('aiim-guide')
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
 '2.4.3':['¿Qué cinco segmentos merecen atención el próximo mes?','Compare por barrio y tipo las búsquedas del mes cerrado con la oferta disponible al cierre. Una misma búsqueda puede aceptar varias alternativas.','Confirme necesidad y presupuesto. Contraste cierres y competencia antes de pasar a Acciones de Mercadeo.'],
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
 const tips={
 '2.4.3':'La lista se recalcula al consultar el corte. Arriendos y ventas tienen listas independientes.',
 '2.4.3.1':'Use el período del encabezado para reproducir un cierre anterior. Todo el año usa el último mes cerrado, sin sumar inventarios mensuales.',
 '2.4.3.2':'Confirme barrio, tipo y presupuesto. Antes de captar revise vencidos, retiros recuperables y referidos. Una búsqueda no equivale a una unidad faltante.',
 '2.4.3.3':'Revise precio, disponibilidad y exposición de los inmuebles antes de pagar por más contactos. Compare visitas y negocios posteriores.',
 '2.4.3.4':'Una señal débil justifica una prueba de interés. Compare con otra zona similar y descarte publicaciones ficticias.',
 '2.4.3.5':'Compare el trimestre móvil con el mismo período del año anterior. Revise la fecha de competencia y los cierres de doce meses. Seleccione Simular en la fila del barrio y elija proyección o importes históricos. Confirme los ingresos propios y los costos, aplique el escenario y revise su posición en 2.4.3.6. Los puntos disponibles indican qué parte se pudo evaluar. Los supuestos se descartan al recargar.',
 '2.4.3.6':'Lea el motivo de cada posición. Compruebe los indicios de notas y anuncios con Comercial. Las acciones se gestionan en Mercadeo y las metas en 1.8.',
 '2.3.4.4':'Filtre por gestión y antigüedad. Abra el historial del segmento y contraste la necesidad, las visitas y el motivo de pérdida en Comercial. Valide vigencia y permiso antes de pasar a Acciones de Mercadeo.',
 '2.3.2.4':'Cada búsqueda sin causa clara se asigna al responsable de la última tarea. Revise primero cotizaciones sin visita y confirme vigencia en casos con visita. La revisión no determina culpabilidad.',
 '2.2.1.1':'Compare búsquedas y negocios ejecutados en los mismos meses de ambos años. Pueden proceder de búsquedas de meses diferentes.',
 '2.2.1.2':'Revise los cierres ligados a las mismas búsquedas y contraste las señales de pérdida con la evidencia de Comercial.',
 '2.2.1.3':'Identifique meses que superan el promedio en ambos años. Valide la tendencia antes de anticipar campañas.',
 '2.2.1.4':'Varíe el porcentaje de recuperación y observe cuántos negocios adicionales resultarían. La simulación conserva las metas oficiales.',
 '2.2.1.5':'Identifique oferta y referidos necesarios para la fecha elegida. Los horizontes de 30, 60 y 90 días se superponen.',
 '2.2.1.6':'Contraste los registros con precio positivo y los cierres del período sin sumarlos dos veces.',
 '2.2.4.1':'Compare personas con búsquedas. Una persona con tres búsquedas cuenta una sola vez como recurrente.',
 '2.2.4.2':'Localice el caso por tarea y compare las necesidades, cotizaciones, visitas y motivos registrados. Confirme si la necesidad sigue vigente antes de remitirla a Acciones de Mercadeo.',
 '2.2.4.3':'Cruce las tareas con Llamadas. Una cotización adicional es otra referencia ofrecida. Verifique la fuente del motivo antes de atribuirlo al cliente.',
 '1.6.2.1':'En Facebook identifique qué publicaciones generan solicitudes de disponibilidad o referidos de propietarios.',
 '1.6.2.2':'En Instagram compare los contactos de propietarios obtenidos por recorridos e historias.',
 '1.6.2.3':'En YouTube compruebe qué recorridos generan solicitudes de visita a través de sus enlaces.',
 '1.6.2.4':'En TikTok mida consultas calificadas después de cada video y revise su avance comercial.',
 '1.6.2.5':'En LinkedIn vincule los estudios publicados con consultas empresariales y reuniones con inversionistas.',
 '1.6.2.6':'En Club PPH distinga aliados registrados de quienes realmente aportan oportunidades.',
 '1.6.2.7':'Compare canales con el mismo período y evite contar dos veces una oportunidad compartida.',
 '1.4.1':'Reste la ejecución del presupuesto al corte para conocer las unidades pendientes. Compare por línea.',
 '1.4.2':'Compare los mismos meses de ambos años y separe el crecimiento de los cambios de cobertura.',
 '1.4.5':'Verifique el retiro y el nuevo ingreso de la misma ficha antes de atribuir una recaptación.',
 '1.4.6':'Compare los negocios de cada canal con las oportunidades que generó y revise los casos sin origen.',
 '1.4.7':'Distinga propietarios únicos de inmuebles aportados. Un propietario puede aportar varias fichas.',
 '1.4.8':'Compruebe qué fecha, fuente y unidad de conteo utiliza cada indicador antes de conciliar cifras.',
 '1.5.1':'Revise el último mes junto al acumulado. Un promedio favorable puede ocultar una caída reciente.',
 '1.5.2':'Cuente en cuántos meses evaluables se cumplió la meta y ubique las fallas consecutivas.',
 '1.5.3':'Compruebe si las solicitudes completas avanzan a visita y a cierre.',
 '1.5.4':'Revise la cobertura del piloto antes de aplicar sus resultados a toda la empresa.',
 '1.6.1':'Verifique solicitud del propietario, instalación, ruta y fecha del próximo retoque.',
 '1.6.2':'Relacione cada publicación o referido con contactos identificables, captaciones y negocios atribuibles.',
 '1.6.3':'Separe oferta vigente, vencida y recuperada. Valide disponibilidad con el propietario.',
 '1.6.4':'Distinga necesidades documentadas de oportunidades nuevas atribuibles a campañas.',
 '1.6.5':'Compruebe el cierre efectivo antes de contar ingreso recuperado. Revise la fecha de retoma de los postergados.',
 '1.8.1':'Contraste el presupuesto con la capacidad comercial y la estacionalidad de la línea.',
 '1.8.2':'Use la conversión histórica del programa para estimar cuántos contactos necesita.',
 '1.8.3':'Verifique si se exige un mínimo o un máximo y pruebe qué ocurre justo en el límite.',
 '1.8.4':'Revise cuánto aporta cada criterio y qué ocurre cuando falta evidencia.',
 '1.8.5':'Identifique el valor vigente al cierre del período antes de interpretar una variación.',
 '2.1.1':'Distinga lo solicitado por el cliente de las características del inmueble consultado.',
 '2.1.2':'Revise la cantidad de solicitudes con barrio, tipo y presupuesto confirmados.',
 '2.1.3':'Compruebe si la calidad del registro se mantuvo entre los meses comparados.',
 '2.1.4':'Cruce barrio y tipo con presupuesto. Mantenga visibles los casos sin información.',
 '2.2.2.1':'Compruebe si se conoce un barrio único o si el cliente acepta varias zonas.',
 '2.2.2.2':'Compare el peso de cada barrio sobre las búsquedas ubicables en cada período.',
 '2.2.2.3':'Revise el cambio en cantidad y participación. Una zona puede crecer menos que el total.',
 '2.2.2.4':'Consulte el nombre y las búsquedas de la zona. Una zona sin coincidencia requiere validar la ubicación.',
 '2.2.2.5':'Verifique si un solo anuncio concentra las consultas antes de generalizar al barrio.',
 '2.3.1':'Separe pérdidas documentadas de casos abiertos y compruebe la evidencia de cada cierre.',
 '2.3.2':'Agrupe los motivos y revise cuál pudo evitarse con oferta o seguimiento oportuno.',
 '2.3.3':'Distinga valor potencial de ingreso cobrado. Revise los supuestos antes de priorizar.',
 '2.3.4':'Cruce el motivo de pérdida con barrio y línea y revise los casos detrás del total.',
 '2.4.1':'Busque zonas con señales externas de actividad y pocas consultas propias. Verifique la cobertura.',
 '2.4.2':'Compare negocios observados y participación propia en segmentos con información comparable.',
 '3.1.3':'Verifique disponibilidad, fecha de validación y vigencia antes de cotizar.',
 '3.1.4':'Compare días en oferta y precio por metro cuadrado con inmuebles similares.',
 '3.1.5':'Revise el último contacto, la respuesta y los acuerdos pendientes con el propietario.',
 '3.1.6':'Examine las evidencias de disponibilidad, precio, ficha, demanda y promoción al ingreso.',
 '3.1.7':'Compruebe en 1.8 la meta vigente para la línea y el período.',
 '3.1.8':'Cruce tipo y barrio con estado para localizar oferta sin validar.',
 '3.2.2':'Anticipe vencimientos antes de contar las fichas como faltantes.',
 '3.2.3':'Confirme cuáles fichas se pueden reactivar con autorización.',
 '3.2.4':'Separe las captaciones que compensan salidas de las que aumentan la oferta.',
 '3.2.5':'Priorice segmentos con demanda demostrada y capacidad de colocación.',
 '3.2.6':'Detalle barrio, tipo y presupuesto de la necesidad antes de buscar opciones.',
 '3.2.7':'Descuente las opciones recuperables verificadas al calcular la brecha pendiente.',
 '3.2.8':'Cruce barrio y tipo para ubicar faltantes que el consolidado oculta.',
 '3.3.1':'Establezca qué segmentos justifican dedicar tiempo a la captación.',
 '3.3.2':'Compare cuántas captaciones y colocaciones aporta cada fuente.',
 '3.3.3':'Compare el ingreso efectivo con el costo de captar y mantener la oferta.',
 '4.5.1':'Compruebe si el anuncio permite decidir con precio, área, ubicación y fotos.',
 '4.5.2':'Compare prácticas de firmas con cobertura similar e identifique ejemplos verificables.',
 '4.5.3':'Elija una mejora y mida contactos antes y después en anuncios similares.',
 '4.5.4':'Separe visibilidad pública de contactos y negocios que SuCasa puede atribuir.',
 '4.5.4.1':'Defina público, beneficio y respuesta esperada por red.',
 '4.5.4.2':'Compare seguidores y crecimiento entre cortes equivalentes.',
 '4.5.4.3':'Relacione frecuencia y formato con las interacciones por publicación.',
 '4.5.4.4':'Cuente contactos únicos con origen verificable en la red.',
 '4.5.4.5':'Siga los contactos hasta visita, captación o negocio y revise dónde se detienen.',
 '4.5.4.6':'Compare inversión con ingresos atribuibles y revise costos compartidos.',
 '4.5.4.7':'Revise publicaciones sin identificador y contactos sin seguimiento.',
 '4.7.1':'Revise las reglas de coincidencia y el respaldo del puntaje.',
 '4.7.2':'Compruebe las fichas que sustentan la prioridad semanal antes de buscar.',
 '4.7.3':'Valide presupuesto y zona con el cliente antes de agregar necesidades.',
 '4.7.4':'Confirme qué fichas siguen disponibles y cuáles requieren renovación.',
 '4.7.5':'Revise la oferta externa compatible y descarte duplicados antes de priorizar captación.',
 '4.7.6':'Modifique un filtro a la vez para identificar qué condición limita la oferta.',
 '4.7.7':'Revise cómo influyen las ponderaciones y los cupos de cada línea.',
 '4.7.8':'Cruce tipo, barrio y presupuesto para detectar necesidades repetidas.',
 '5.1.1':'Identifique qué beneficio útil puede recibir la persona antes de pedir un referido.',
 '5.1.2':'Revise el vínculo del actor con SuCasa y su zona de influencia.',
 '5.1.3':'Compruebe datos vigentes y permiso para el canal y la finalidad previstos.',
 '5.1.4':'Depure duplicados y exclusiones antes de enviar el segmento a difusión.',
 '5.2.1':'Compruebe vigencia y condiciones del beneficio antes de ofrecerlo.',
 '5.2.2':'Adapte el acompañamiento a la etapa de la relación y al último contacto.',
 '5.2.3':'Revise el evento de inicio y cuándo detener los mensajes automáticos.',
 '5.2.4':'Compruebe que el informe corresponde al destinatario y a su inmueble.',
 '5.3.2':'Revise la tasa de respuesta y los motivos de insatisfacción.',
 '5.3.3':'Separe relaciones que continúan de las que se recuperaron tras una pausa.',
 '5.3.4':'Vincule cada resultado con su campaña y descarte atribuciones repetidas.'
 }
 const numeric=s=>s.match(/^[1-5](?:\.\d+)*(?=\.?\s|$)/)?.[0]
 function showGuide(chosen,scope=''){
   let topic=numeric(chosen)||''
   while(topic&&!tips[topic]&&!lessons[topic])topic=topic.split('.').slice(0,-1).join('.')
   const note=document.getElementById('aiim-scope')
   note.textContent=scope||tips[topic]||''
   note.hidden=!note.textContent
   let key=numeric(chosen)||chosen
   while(!lessons[key]&&key.includes('.'))key=key.slice(0,key.lastIndexOf('.'))
   const lesson=lessons[key]||['¿Qué decisión necesita tomar?','Seleccione la operación y el período. Revise la fuente y el número de casos disponibles.','Compruebe la información antes de asignar una acción.']
   document.getElementById('aiim-title').textContent=chosen||'Inteligencia de Mercados'
   ;['question','read','next'].forEach((id,i)=>document.getElementById('aiim-'+id).textContent=lesson[i])
   modal.querySelectorAll('details').forEach(d=>d.open=false)
   modal.showModal()
   modal.scrollTop=0
 }
 const controls='a,button,[role=tab],[role=button]'
 const label=e=>e.textContent.trim()
 const root=document.querySelector('main')||document.body
 function decorate(el){
   if(el.matches('.scope41,#aiim-help')||modal.contains(el))return
   const title=label(el)
   const code=numeric(title)
   const scope=el.closest('.module41')?.querySelector('.scope41')
   let icon=scope||el.querySelector('.aiim-icon')
   if(!(code&&/[a-záéíóúñ]/i.test(title)&&(code.includes('.')||/^[1-5]\.\s/.test(title)))&&!(isNaN(Number(title))&&Object.hasOwn(lessons,title))){
     if(!scope&&icon)icon.remove()
     return
   }
   if(scope){
     scope.setAttribute('aria-controls',modal.id)
     scope.setAttribute('aria-haspopup','dialog')
     scope.removeAttribute('aria-expanded')
     scope.setAttribute('aria-label','Academia AIIM · '+title)
   }else if(!icon){
     icon=document.createElement('span')
     icon.className='aiim-icon'
     icon.setAttribute('aria-hidden','true')
     el.append(icon)
   }
   icon.title='Academia AIIM · '+title
   el.setAttribute('aria-keyshortcuts','F1')
   el.setAttribute('aria-description','F1 para consultar Academia AIIM')
 }
 function scan(node){
   if(node.nodeType!==1||node.matches('.aiim-icon'))return
   if(node.matches(controls))decorate(node)
   node.querySelectorAll(controls).forEach(decorate)
 }
 function start(){
   scan(root)
   new MutationObserver(records=>{
     for(const change of records){
       if(change.target.nodeType===1&&change.target.matches(controls))decorate(change.target)
       change.addedNodes.forEach(scan)
     }
   }).observe(root,{childList:true,subtree:true})
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start)
 else start()
 function help(event){
   if(event.type==='keydown'&&event.key!=='F1')return
   const icon=event.type==='keydown'
     ?event.target.closest(controls)?.querySelector('.aiim-icon')||event.target.closest('.module41')?.querySelector('.scope41')
     :event.target.closest('.aiim-icon,.scope41')
   if(!icon)return
   const control=icon.matches('.scope41')?icon.previousElementSibling:icon.closest(controls)
   event.preventDefault()
   event.stopImmediatePropagation()
   control.focus({preventScroll:true})
   showGuide(label(control),icon.dataset.scope)
 }
 root.addEventListener('click',help,true)
 root.addEventListener('keydown',help,true)
 document.getElementById('aiim-help').onclick=()=>{
   const active=[...root.querySelectorAll('[aria-current]:not([aria-current=false]),[aria-pressed=true]')].filter(e=>e.getClientRects().length&&e.hasAttribute('aria-keyshortcuts'))
   const top=active.find(e=>e.closest('.advisor-menu .report-nav:not([data-group])'))
   const section=top?numeric(label(top)):''
   const selected=active.filter(e=>section&&numeric(label(e))?.split('.')[0]===section).sort((a,b)=>numeric(label(b)).length-numeric(label(a)).length)[0]||top
   showGuide(selected?label(selected):'')
 }
 document.getElementById('aiim-close').onclick=()=>modal.close()
})()
</script>
