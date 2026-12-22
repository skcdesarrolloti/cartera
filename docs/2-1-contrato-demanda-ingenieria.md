# SKC · 2.1 · Datos pendientes para caracterizar la demanda

## Solicitud a Ingeniería

Extender las lecturas existentes del Dashboard Comercial para que Mercadeo identifique preferencias de arrendatarios y compradores sin duplicar búsquedas. Mantener el contrato existente y las autorizaciones del servidor. No se requieren cambios de presupuestos, compensación o supervisión.

**Primero** confirmar qué campos se diligencian en la llamada, en la tarea y en el seguimiento, qué retorna la API y desde qué fecha. Registrar lo que falte al calificar, con opciones «sin preferencia», «no aplica» y «por confirmar» diferenciadas de cero. No bloquear la llamada inicial. Reprocesar notas e historial de 2026 solo como evidencia inferida.

## Diagnóstico y prioridades

En enero a noviembre de 2026 el 2.1 identificó 1.736 búsquedas de Arriendo y 331 de Venta. Ningún barrio explícito. Se recuperaron 678 y 117 ubicaciones de notas, y otras 930 y 180 de anuncios. En arriendo había 27 topes registrados y 330 inferidos. En compra faltaban los 331. Son referencias de control de ese corte, nunca constantes para el programa.

La consulta de cobertura desde 2026-01-01 hasta 2026-11-30 devolvió 2.919 fichas. Son referencias inmobiliarias del período, no demanda, ni inventario disponible. Entre las columnas observadas están estrato, area_m2 y habitaciones. Faltan banos, parqueaderos y amoblado en esta respuesta. No todas las fichas están completas. No usar el precio publicado como presupuesto.

## Control verificado en producción el 22 de diciembre de 2026

Con meses cerrados de enero a noviembre, el cruce por búsqueda devuelve lo siguiente.

| Campo y procedencia | Arriendos | Ventas |
|---|---:|---:|
| Destinación en ficha | 1.606 | 298 |
| Uso en ficha | 1.673 | 320 |
| Estrato observado | 891 | 196 |
| Área observada | 1.076 | 206 |
| Habitaciones observadas | 884 | 189 |
| Urgencia en ficha | 1.476 | 0 |

**Validación prioritaria de urgencia.** Los 1.476 casos de arriendo con plazo aparecen como inmediatos. Los otros 260 no tienen plazo. Verificar los valores por defecto del formulario y de la base, el origen de mudanza_inmediata y si fecha_mudanza se inicializa con la creación. Contrastar con casos donde el cliente sí indicó una fecha futura. Distinguir dato confirmado de valor automático y devolver null cuando falte evidencia. No usar esta concentración como señal de campaña hasta validar. También confirmar si destinacion y uso se heredan del anuncio.

## Contrato que ya lee Gestión Financiera

GET reportes/tickets/conversion/detalle con tema Arriendo o Venta, compradores=1, rol=gerencia, year, month_from, month_to, limit=500 y cursor. Entregar filas[].demanda con estas claves. Enviar números JSON sin símbolos ni separadores. Las claves propuestas que aún no existen pueden incorporarse sin cambiar la pantalla si se respetan nombres, tipos y semántica.

| Prioridad | Componente | Campos y reglas |
|---|---|---|
| 1 | Tipo | tipo_inmueble solicitado distinto de tipo_inmueble_consultado. Conservar ambos incluso al abrir la tarea desde un anuncio. |
| 1 | Ubicación | barrios_aceptados[] con barrio, clave, principal y municipio. Alternativas en la misma búsqueda. preferencia_barrio expresada, sin_preferencia o no_registrada. Mantener barrio_inmueble_consultado aparte. |
| 1 | Arriendo | canon_minimo y canon_tope mensuales, moneda COP, canon_incluye_administracion y fuente. |
| 1 | Compra | precio_compra_minimo y precio_compra_maximo totales en COP. Aclarar si hoy se guardan bajo otra clave. No convertir un canon en precio de venta. |
| 1 | Destinación y finalidad | destinacion y uso como etiquetas normalizadas. Distinguir intención del solicitante de la ficha del anuncio. En compra agregar forma_pago. |
| 2 | Estrato | estratos_aceptados como lista de enteros de 1 a 6. No forzar estrato residencial para comercio. |
| 2 | Superficie | area_m2 si es exacta o area_m2_minima y area_m2_maxima positivas en m². No mezclar área privada y construida. |
| 2 | Distribución | habitaciones, banos y parqueaderos enteros. Cero si es explícito, null si se desconoce. |
| 2 | Mobiliario | amoblado como true, false, indiferente o null. |
| 2 | Características | caracteristicas_especiales como lista de etiquetas de catálogo, por ejemplo ascensor, mascotas, terraza, vigilancia. Evitar texto libre, nombres y teléfonos. |
| 2 | Urgencia | urgencia_dias entero desde la creación de la tarea, 0 inmediata, null desconocida. Para Arriendo se admiten también mudanza_inmediata y fecha_mudanza ISO. Para Venta indicar plazo de compra, independiente de la mudanza. |

En ambos rangos validar mínimo menor o igual al máximo, permitir un solo extremo. Las claves documentadas que hoy pueden venir nulas, como estratos_aceptados, habitaciones, area_m2 y confirmacion, requieren verificar captura real y cobertura. Entregar la ficha acumulada vigente al corte en la última tarea de cada id_busqueda. Devolver por separado fecha de actualización, fuente, estado de confirmación y cobertura fiable desde cada fecha.

## Evidencias que debe preparar la API

- Notas e historial en demanda.extraidos_de_texto[]. Enviar campo, valor normalizado, fuente, fecha ISO, evento, confianza y requiere_revision. Usar barrio_pedido, tipo_inmueble_pedido y las mismas claves de requisitos de la tabla. Un valor por evidencia. No inferir solicitudes de una negación, una propuesta del asesor o un precio cotizado. Conservar los conflictos para confirmar. No enviar narraciones ni datos personales.
- Anuncios en demanda.anuncios_relacionados[] con ref estable y relacion consultado o cotizado. El tablero cruza solo consultado con reportes/oferta/cobertura usando desde, fecha_corte e incluir_inmuebles=1. Mantener referencia estable para inmuebles mixtos y modalidades arriendo, venta o mixta. Incluir banos, parqueaderos, amoblado y caracteristicas_especiales en inmuebles[]. Para auditar cambios históricos añadir fecha_consulta y versión de la ficha al momento del contacto. El tablero actual usa la ficha de cobertura del período, que puede haber cambiado.
- Mantener reportes/tickets para la actividad agregada. No sustituye la caracterización por búsqueda. En detalle incluir tema, creada, id, id_busqueda, estado.grupo, resumen.busquedas_unicas y paginacion.total y siguiente_cursor. Entregar por línea y mes cuántas tareas tienen historial procesado y cuáles faltan para distinguir vacío de falta de procesamiento.

## Cómo validar la integración

1. Entregar una muestra anónima por línea y probar ambos filtros con el botón «Actualizar todo el 2.1». Es una lectura nueva de la línea y período elegidos. No escribe en el CRM. Los campos que cambien de nombre, ruta, unidades o estructura requieren adaptar el lector.
2. Una búsqueda con traslados, dos barrios y tres referencias repetidas suma una vez por característica. En los barrios puede aparecer una vez en cada alternativa. Los barrios no se suman.
3. Preferir ficha del cliente, luego indicios y finalmente anuncios para atributos físicos. Un anuncio solo cotizado no cuenta. No usar anuncios para estimar urgencia o presupuesto.
4. Validar mes cerrado, año sin cierre, duplicados de referencia, venta con canon sin precio de compra, casos sin dato y caída de cobertura. Ficha + inferido + observado + faltante debe igualar búsquedas únicas para cada atributo.
5. Si los campos históricos nunca se capturaron y no existen indicios, mantenerlos pendientes. No completar artificialmente el histórico.

Referencia del lector en app/Services/MarketDemandProfile.php y app/Services/MarketDemandAttributes.php. Prueba de regresión con php tests/market_demand_profile_test.php.
