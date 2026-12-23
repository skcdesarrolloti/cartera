# SKC 2.4C · Comparables de área y alertas de precio

Complemento para la próxima revisión de precios por m². Reutilizar los vínculos y valores históricos solicitados en 2.4B. Confirmar qué campos ya suministra la API antes de ampliarla.

## Información adicional para conciliar el bloqueo de publicación

- Por inmueble y modalidad, exponer el área usada en la alerta, su unidad, su clase (privada, construida o terreno), fuente y fecha de vigencia. Identificar inconsistencias y cambios de medida.
- Devolver identificador de alerta, fecha, regla y versión, valor por m² evaluado, referencia, método, tamaño de muestra, umbrales aplicados, diferencia porcentual, estado de revisión y motivo de resolución. Distinguir un bloqueo del portal de uno interno.
- Separar precio solicitado de valor contratado, venta de arriendo y canon de administración. Comparar igual destinación, tipo, estrato, zona, amoblamiento y clase de área. Identificar locales pequeños, lotes y bodegas por separado. Evitar duplicar anuncios del mismo inmueble.
- Mantener la revisión humana. Una alerta estadística de Inteligencia de Mercados no debe activar ni levantar bloqueos del Dashboard Comercial.

## Pruebas

1. Un apartamento de 47 m² y otro de 130 m² del mismo barrio pertenecen a grupos diferentes. Verificar los límites de 50, 80, 120 y 200 m². Evaluar intervalos específicos por tipo y tolerancia de superficie en la futura valoración.
2. Sin área válida se conserva el negocio y se excluye del cálculo por m². Una base insuficiente se reporta como tal.
3. Un cambio de área o precio conserva el cálculo original y permite reconstruir la alerta. Si la ficha no se publicó, el registro debe estar disponible en la consulta de alertas sin sumarse a la oferta publicada.
4. Verificar que una señal de precio atípico no implique automáticamente sobreprecio ni precio bajo. Documentar qué comparables explican la diferencia.
