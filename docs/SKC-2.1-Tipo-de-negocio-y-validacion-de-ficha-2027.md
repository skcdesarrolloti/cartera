# SKC · Implementación 2.1 · Tipo de negocio y validación de la ficha de demanda

**Para el ingeniero del Dashboard Comercial y Reportes.** Complemento a las fases 1B y 2. Antes de desarrollar, identificar qué puntos ya están operativos y adjuntar la prueba correspondiente. Conservar los nombres y rutas vigentes si ya cubren la regla.

El [contrato de demanda anterior](2-1-contrato-demanda-ingenieria.md) sigue vigente. Este documento solo amplía controles. No modificar presupuestos, comisiones ni ponderaciones. No reconstruir 2026 con datos supuestos.

## 1. Distinguir operación solicitada, modalidad del inmueble y tipo de propiedad

- El cliente puede buscar arriendo o compra. La modalidad del anuncio puede ser arriendo, venta o mixta. Apartamento, casa, local, etc. son tipos de inmueble.
- Al calificar, registrar la intención explícita en la búsqueda. Una publicación mixta nunca crea una segunda búsqueda por sí sola. Mantener el filtro actual tema=Arriendo o tema=Venta y compradores=1 para Venta. Confirmar que el tema corresponde a la intención y no al anuncio.
- Si el cliente acepta ambas operaciones para una misma necesidad, conservar un identificador raíz estable y alternativas por línea. Mostrarla una vez en cada línea aceptada y una sola vez al consolidar por raíz. Si son necesidades independientes conservar raíces diferentes. Si cambia de intención, versionar con fecha efectiva sin duplicar la necesidad ni alterar cortes cerrados.
- Conservar el canon mensual y la compra total en COP en campos independientes. No copiar el valor del anuncio a la ficha. Una venta sin precio de compra sigue sin presupuesto de compra.

## 2. Validar al calificar y según el inmueble

| Control | Comportamiento esperado |
|---|---|
| Primer contacto | Permitir crear la tarea incompleta. Marcar lo pendiente sin asignar ceros, urgencia inmediata ni valores del anuncio por defecto. |
| Calificación | Validar en servidor, incluidos registros externos, los campos aplicables según operación, tipo, uso y destinación. Si falta un requisito necesario, guardar la gestión y dejar la oportunidad pendiente de calificación. |
| Aplicabilidad | Administrar reglas con vigencia. No exigir dormitorios a una bodega ni estrato residencial cuando no corresponda. Distinguir cero explícito, sin preferencia, no aplica y por confirmar. Registrar motivo de excepción y responsable. |
| Flexibilidad | Para cada preferencia distinguir indispensable, negociable y sin preferencia. Admitir varios barrios o estratos, sin crear tareas adicionales. |
| Rangos | Validar límites y unidades. Aceptar un extremo cuando se conoce solo ese valor. Diferenciar área exacta, mínima y máxima, y privada o construida. No convertir un mínimo en un máximo. |
| Pendientes | Mostrar al responsable los campos pendientes, antigüedad y próxima gestión. Reutilizar la misma tarea al corregir o trasladar. Supervisión ve el consolidado según permisos. |

## 3. Entrega incremental de la API

Reutilizar reportes/tickets/conversion/detalle y filas[].demanda. Confirmar equivalencias antes de crear claves. Datos adicionales que se proponen si todavía no existen.

- id_necesidad raíz seudónimo, operación solicitada, alternativas y operación vigente al corte. Confirmar estabilidad de id_busqueda entre tareas, traslados y líneas.
- Por atributo devolver aplicabilidad, prioridad de la preferencia, estado de confirmación, fuente y fecha efectiva. Separar valores capturados por el asesor, confirmados por cliente, heredados de anuncios e inferidos.
- Entregar estado de calificación, versión de reglas, campos pendientes, fecha desde la que están pendientes y responsable interno autorizado. Sin teléfonos, comentarios ni nombres de clientes en las muestras.
- Para cada línea y mes devolver total de búsquedas, calificadas, pendientes y completas según campos aplicables. Informar desde qué fecha es fiable cada campo y si el corte es parcial. Permitir distinguir respuesta vacía de información no disponible.

El 2.1 actual agrupa por línea y período y mantiene los cinco indicadores históricos. La comparación entre líneas suma conteos separados. Para informar necesidades únicas entre líneas se requiere la raíz común o un agregado deduplicado del servidor. No mezclar ese indicador con el histórico de seis datos físicos y económicos. Una ficha aplicable completa puede tener un rango de área o campos no aplicables.

## 4. Pruebas para dar por recibida la implementación

| Caso anónimo | Resultado esperado |
|---|---|
| Anuncio mixto, cliente solo comprador | Venta 1, arriendo 0, sin canon heredado. |
| Una necesidad admite ambas operaciones | Una por línea, una raíz consolidada y presupuestos separados. |
| Dos tareas, dos barrios, dos estratos y traslado | Una búsqueda en el cruce aun seleccionando las dos alternativas. |
| Bodega comercial con área de 120 a 180 m² | Rango válido y dormitorios no aplicables. Sin área exacta inventada. |
| Cliente sin plazo conocido y sin presupuesto | Gestión guardada, pendiente visible, sin urgencia inmediata artificial. |
| Parqueaderos cero frente a dato desconocido | Dos estados distinguibles en la API y la pantalla. |
| Cambio de compra a arriendo después del corte | El corte anterior conserva la intención vigente entonces. |
| Actualizar dos veces el mismo corte | Mismos totales e identificadores, sin duplicar registros. |
| Fuente incompleta o caída | Aviso de cobertura parcial o pendiente, nunca cero ficticio. |

Solicitamos como evidencia la versión y fecha de despliegue, equivalencias de campos, ejemplos anónimos por caso y conciliación de un mes de cada línea entre Dashboard Comercial y API. Gestión Financiera verificará el mismo corte en el 2.1. Marcar cada control como probado, parcial o pendiente, con motivo.
