# SKC · Inteligencia de Mercados · 2.2 Comportamiento de la demanda

## Pedido a Ingeniería

Confirmar si los datos de cliente y primer contacto ya existen bajo otros nombres. Si existen, documentar el mapeo y exponer los dos campos compatibles descritos abajo. Si faltan, generarlos en el Dashboard Comercial y devolverlos en el detalle actual. No duplicar rutas, alterar tareas, recalcular compensación ni modificar presupuestos. Mantener roles y permisos. Alcance exclusivo del 2.2.

## Control en el aplicativo

Enero de 2026, operación seleccionada por separado. Cifras observadas en la lectura de Gestión Financiera. Sirven para investigar diferencias de cobertura, no son cuotas ni constantes de validación.

| Control | Arriendo | Venta |
|---|---:|---:|
| Búsquedas únicas válidas | 161 | 20 |
| Con al menos una referencia consultada | 112 | 7 |
| Con ficha compatible por referencia y modalidad | 102 | 7 |
| Con referencia pero sin ficha compatible | 10 | 0 |
| Sin referencia consultada | 49 | 13 |
| Referencias distintas conciliadas | 65 | 7 |
| Referencias con dos o más búsquedas distintas | 17 | 0 |
| Con medio de primer contacto explícito leído | 0 | 0 |
| Recurrencia de personas | Pendiente | Pendiente |

La prueba mide la cobertura que recibió la pantalla. No demuestra ausencia de datos en el CRM. En Venta, cero referencias repetidas entre las siete identificadas no permite concluir que ninguna propiedad generó interés reiterado en el resto de la demanda.

## Contrato de lectura

GET reportes/tickets/conversion/detalle con tema Arriendo o Venta, compradores=1, rol=gerencia, year, month_from, month_to, limit=500 y cursor. Mantener paginacion.total, siguiente_cursor, resumen.busquedas_unicas y filas. Excluir estado.grupo igual a excluida al contar búsquedas. Una fila por id de tarea y una búsqueda por id_busqueda y línea. Una búsqueda puede tener múltiples tareas y barrios. La vista anual agrupa por mes de la última tarea del período. No sumar consultas de meses independientes para reconstruir el año.

### 1. Identidad anónima persistente · prioridad alta

Agregar filas[].id_cliente_anonimo como cadena opaca estable o null. Es el identificador de una persona en el CRM, independiente de id_busqueda, tarea, inmueble, consultor, canal, período y paginación. Mantenerlo en todas sus tareas aunque se reasignen. Resolver unificaciones de contactos en origen. No usar valores comunes de relleno. No enviar nombres, documentos, correos ni teléfonos para esta función. No identificar por coincidencia de nombre ni por teléfono compartido. Ante ambigüedad, devolver null.

La pantalla ya agrupa por persona y operación dentro del período. Recurrente significa dos o más búsquedas diferentes. Porcentaje = personas recurrentes ÷ personas identificadas × 100. Mostrar cobertura como búsquedas identificadas sobre búsquedas válidas. Una búsqueda con dos claves contradictorias queda fuera. Si no hay claves, el indicador queda pendiente. No confundir recurrencia con varias consultas de una misma necesidad.

### 2. Primer contacto verificable · prioridad alta

Agregar filas[].medio_primer_contacto como nombre canónico de medio o null, igual para todas las tareas de la búsqueda. Obtenerlo del primer evento entrante verificable de la búsqueda, incluidos reportes originales de portales, llamadas o formularios previos a la creación de la tarea. Usar fecha real del evento y desempate estable por identificador. Conservar fecha de recepción y diferenciarla de la fecha de digitación. No usar el primer contacto de toda la vida del cliente para nuevas necesidades.

Si existen varios medios, atribuir la búsqueda una vez al primero y conservar los demás como asistencias. Mantener medio como medio registrado de cada tarea. Resolver alias con Configuración comercial → Promoción → Medios. Si no se conoce la cronología, devolver null. No rellenar el primer contacto con la última tarea.

Para auditoría, proponer id_medio_primer_contacto, fecha_primer_contacto con zona horaria, fuente_primer_contacto, id_evento_origen opaco y medios_asistidos. Son ampliaciones complementarias, todavía no las utiliza esta versión. Informar desde cuándo existe evidencia fiable por línea y fuente.

Mientras llega la confirmación, la pantalla separa primer contacto explícito de medio provisional de la primera tarea del período. Una discrepancia entre valores explícitos se marca por conciliar. La tabla dinámica mantiene el medio de la última tarea para analizar la gestión. Ninguna cifra provisional debe emplearse para liquidar incentivos ni asignar costo por portal.

### 3. Inmuebles consultados · conciliar referencias

Validar filas[].demanda.anuncios_relacionados[] con ref y relacion igual a consultado. Distinguir cotizado, sugerido y consultado. Conservar referencias históricas aunque el anuncio se retire. Confirmar que ref identifica un único inmueble, incluso tras republicaciones. Si puede cambiar o reutilizarse, suministrar id_inmueble estable compartido con cobertura y un mapa de referencias históricas. Este cambio adicional requiere adaptar el cruce en Finanzas.

GET reportes/oferta/cobertura con desde, fecha_corte e incluir_inmuebles=1. Verificar corte.fecha, corte.ventana_desde e inmuebles[].ref, modalidad, barrio y tipo. La pantalla acepta la línea elegida y mixta, aparta referencias ambiguas y cuenta solo pares distintos de búsqueda y referencia. Investigar las 10 búsquedas de arriendo con referencia sin cruce en enero. Clasificar las búsquedas sin referencia entre consulta abierta, sin vínculo recuperable y dato pendiente. No inventar una propiedad a partir de una cotización.

### 4. Ubicación, evolución y tabla dinámica · conservar

Mantener demanda.barrios_aceptados, barrios_pedidos, preferencia_barrio, extraidos_de_texto y barrio_inmueble_consultado. Diferenciar preferencia expresa, indicio en notas y ubicación observada del anuncio. Una persona que acepta Manga o Crespo aporta una búsqueda al conjunto de alternativas. Si hay varios barrios, mantener el conjunto estable, sin duplicados por alias.

Mantener ejecucion/mensual para Número de negocios por operación y período. El indicador por 100 búsquedas compara volúmenes del mes. La conversión de las mismas búsquedas usa el vínculo con el cierre, aunque tenga otra fecha. Mantener estado comercial, controles de entrega y vínculos verificables. No inferir ventas por precio del anuncio. Comparar los mismos meses cerrados de ambos años. La estacionalidad con dos años es preliminar.

## Ejemplo de campos esperados en una fila ficticia

~~~json
{
  "id": 101,
  "tema": "Arriendo",
  "creada": "2027-01-11 09:00:00",
  "id_busqueda": "busqueda-ejemplo-1",
  "id_cliente_anonimo": "persona-ejemplo-a",
  "medio": "Finca Raíz",
  "medio_primer_contacto": "Proppit",
  "demanda": {
    "barrios_aceptados": [{"barrio":"Manga"},{"barrio":"Crespo"}],
    "anuncios_relacionados": [{"ref":"A1","relacion":"consultado"},{"ref":"B2","relacion":"cotizado"}]
  }
}
~~~

## Pruebas de entrega

1. Repetir A1 en tres tareas de la misma búsqueda, incluso en páginas distintas. Resultado esperado de una búsqueda, un cliente y una consulta a A1. B2 no suma.
2. Abrir otra búsqueda del mismo cliente que consulte A1. Resultado de un cliente recurrente, dos búsquedas y una referencia reiterada. Otro cliente con una sola búsqueda no es recurrente.
3. Registrar Proppit antes de Finca Raíz y digitar primero Finca Raíz. Verificar que la atribución confirmada quede en Proppit una sola vez. Con origen desconocido debe quedar provisional.
4. Probar Venta y Arriendo por separado con una ficha mixta. Comprobar que una consulta no pase de una línea a la otra. Verificar faltantes, duplicados, claves contradictorias y cambios de mes.
5. Entregar ejemplos anónimos y conteos por línea de enero de 2026 y de un mes con los campos nuevos, con fechas de cobertura. Comparar contra el Dashboard Comercial, explicar diferencias y confirmar permisos sin compartir credenciales.

## Verificación en Gestión Financiera

Inteligencia de Mercados → 2.2 → seleccionar línea, año y período → Actualizar datos del 2.2. La pantalla ya lee id_cliente_anonimo y medio_primer_contacto en la raíz de cada fila. Con datos válidos, la actualización permite medir cobertura sin importar archivos. Los períodos sin evidencia conservan su estado pendiente. No se requiere cargar información personal en el navegador.
