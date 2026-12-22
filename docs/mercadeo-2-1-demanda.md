# SKC · 2.1 Caracterización de la demanda

**Objetivo.** Identificar qué busca cada arrendatario o comprador para orientar las campañas. Mantener independientes las líneas y el inventario. Esta fase termina antes de comparar oferta y demanda.

## Contrato que consume Gestión Financiera

Lecturas GET desde el servidor con año de creación, month_from, month_to y tema Arriendo o Venta. Solo meses cerrados en Bogotá. Una consulta anual termina en el último mes cerrado del año solicitado. Un período futuro queda pendiente.

- `reportes/tickets` aporta total_year, serie_mensual y distribuciones por_tipo_inmueble, por_destinacion, por_uso y por_medio. Cada distribución debe sumar el total del filtro. Son tareas de todos los estados, incluidas las excluidas del embudo. El medio es el registrado en la tarea. Puede diferir de la primera fuente de contacto.
- `reportes/tickets/conversion/detalle` con compradores=1, rol=gerencia, limit=500 y cursor. Mantener la autorización del servidor. Gestión Financiera presenta agregados exclusivamente. Conservar tema, filas[].id, creada en ISO, estado.grupo, id_busqueda, demanda, paginacion.total, siguiente_cursor y resumen.busquedas_unicas. Excluir captaciones, recaptaciones y duplicados. Una búsqueda con varios anuncios o barrios cuenta una vez. Se toma la ficha de la tarea más reciente de la búsqueda en el período. Confirmar que hereda las preferencias vigentes de sus predecesoras.
- Se usan tipo_inmueble pedido, barrios_aceptados[].barrio o barrios_pedidos, preferencia_barrio, canon_tope y moneda. Sin preferencia explícita cuenta como ubicación definida. No registrada queda pendiente. La mediana usa topes válidos en COP. Confirmar COP para registros antiguos sin moneda. No completar con precios cotizados ni con el inmueble consultado.
- Validación local del resumen de enero a noviembre de 2026 con 1.747 tareas de Arriendo y 334 de Venta. El detalle requiere credencial del servidor (HTTP 401 local). Verificar ambas líneas allí antes de certificar las búsquedas. Si el detalle es incompleto, el tablero conserva la actividad y señala el pendiente.

## Evidencia por búsqueda en el 2.1

Cada fila del resumen distribuye el mismo universo de búsquedas únicas. Dar prioridad a lo declarado en la ficha más reciente. Para los campos faltantes se leen las siguientes fuentes de las tareas de la misma búsqueda y línea dentro del período.

1. Inferida. En demanda.extraidos_de_texto devolver campo, valor normalizado, fecha, fuente (observación o historial), evento, confianza y requiere_revision. Se leen barrio_pedido, tipo_inmueble o tipo_inmueble_pedido y canon_tope para Arriendo o precio_compra_maximo para Venta. Confirmar qué campos extrae realmente cada línea y desde qué fecha. Excluir menciones de ofertas, negaciones y cotizaciones. Si hay varios topes distintos quedan pendientes. Conservar fechas de los eventos en ISO para excluir evidencias posteriores al corte.
2. Observada. Se leen tipo_inmueble_consultado y barrio_inmueble_consultado. Si existen varios anuncios, ampliar anuncios_relacionados con tipo y barrio históricos por referencia consultada. Solo vincular consultas verificables, sin atribuir preferencias por inmuebles meramente cotizados.
3. Sin dato. Conservar el vacío si ninguna fuente permite caracterizarlo. Informar cobertura de extracción por mes y línea, diferenciando texto sin indicios de historial aún sin procesar. Reprocesar las observaciones y el historial de 2026 sin sobrescribir los campos declarados.

## Prioridades para el Dashboard Comercial y la API

Confirmar primero los nombres existentes y su cobertura. Reutilizar los campos disponibles. Los nombres nuevos son propuestas dentro de filas[].demanda.

| Prioridad | Campo o validación | Qué registrar y para qué |
|---|---|---|
| Alta | precio_compra_minimo, precio_compra_maximo, moneda | Venta en pesos totales. Confirmar si existe otro campo y entregar equivalencia. Nunca reutilizar el canon mensual. El lector ya admite precio_compra_maximo. |
| Alta | canon_minimo, canon_tope, canon_incluye_administracion, moneda | Arriendo mensual. Separar administración incluida, excluida y desconocida. Rangos positivos con mínimo ≤ máximo. Permitir tope único y distinguir sin definir. |
| Alta | tipo_inmueble, destinacion, uso, confirmacion | Aun cuando nazca del anuncio, guardar la respuesta explícita del cliente aparte de tipo_inmueble_consultado. Distinguir vivienda, comercio, inversión y otros usos con catálogo. |
| Alta | barrios_aceptados, preferencia_barrio | Multiselección con clave canónica, barrio, municipio y principal opcional. Exigir al calificar una elección o sin_preferencia. Conservar no_registrada para pendientes. No inferir desde la ubicación publicada. |
| Alta | id_busqueda, actualizada_en, vigencia_desde, fuente | Mantener un identificador en traslados y reaperturas de la misma necesidad. Devolver la ficha vigente al corte histórico y desde cuándo es fiable cada campo. |
| Media | estratos_aceptados, habitaciones, banos, parqueaderos, area_m2_minima, area_m2_maxima, amoblado | Registrar requisitos del cliente, incluyendo varias opciones y sin preferencia. Para uso comercial recoger área y uso, sin exigir habitaciones. |
| Media | fecha_mudanza, mudanza_inmediata, plazo_compra, forma_pago, financiacion_preaprobada | Segmentar urgencia, fecha de compra y preparación financiera sin datos bancarios. |
| Media | medio_id_inicial, fecha_primer_contacto, campana_id, medios_asistidos | Distinguir origen verificable del medio de la tarea. Conservar portales adicionales sin multiplicar búsquedas. |

Varios campos ya están documentados y pueden llegar nulos. Un nulo significa desconocido. No sustituirlo por cero ni exigir al operador inventar una preferencia. Permitir registrar la llamada y marcar qué falta confirmar al calificar. Entregar porcentajes de cobertura por línea y mes y una muestra anonimizada de cada modalidad, sin datos personales ni texto libre.

## Pruebas de aceptación

1. Dos tickets de una misma búsqueda, tres anuncios y dos barrios deben dar una búsqueda y una mención por barrio. No sumar las menciones.
2. Un anuncio de apartamento en Manga sin requisitos confirmados debe quedar sin tipo y sin barrio pedidos.
3. Una venta con canon de dos millones y sin precio de compra queda sin presupuesto de compra. Dos topes de arriendo de dos y cuatro millones dan mediana de tres millones.
4. Conciliar el total paginado con los tickets distintos y el total depurado con resumen.busquedas_unicas. Rechazar mezcla de líneas, páginas repetidas y fechas fuera de filtro. Un error de lectura debe quedar pendiente.
5. Verificar que enero de un año sin cierre nunca muestre el histórico anterior. Confirmar que un traslado posterior no reescriba preferencias de períodos cerrados.

Implementación en app/Services/MarketDemandProfile.php. Prueba local con `php tests/market_demand_profile_test.php`. El resto de campos propuestos requiere integración posterior cuando se confirme el contrato.
