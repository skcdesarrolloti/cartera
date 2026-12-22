# SKC 2.4B · Valor contratado por m² y atribución de pilotos

Complemento de 2.4A. Confirmar rutas existentes y ejemplos anónimos antes de agregar campos. Mantener las fases 1A, 3 y 7 ya acordadas.

## 2.4B.1 · Resultado económico al cierre

Vincular por referencia estable el contrato entregado o la venta cerrada con su búsqueda e inmueble. Entregar una fila por negocio vigente con ID, línea, fecha de ejecución, barrio, tipo, destinación, estrato, amoblamiento y área en m² al cierre con su definición. Separar canon mensual sin administración, administración y precio final de venta en COP. Informar cobertura por mes y cambios de medición de área. Si falta el valor histórico devolver nulo. Evitar usar el precio de la ficha actual para meses anteriores.

Prueba de aceptación para Arriendos. Un contrato por $2.400.000 mensuales sin administración y 80 m² aporta $30.000/m² una vez aunque tenga varios anuncios. Excluir área o valor inválidos. Comparar medianas del mismo período por tipo, estrato y amoblamiento. Informar número de observaciones y días hasta la entrega. En Ventas separar precio total de compra de canon mensual.

## 2.4B.2 · Del formulario al negocio

Para las pruebas de 2.4A, identificar campaña de origen, oportunidad seudonimizada, rol cliente o propietario, fecha de calificación, gasto ejecutado en COP, captación única vinculada y resultados a 30, 60 y 90 días. Identificar campañas ejecutadas incluso sin resultados. El gasto corresponde al total por campaña y período y no debe repetirse al cruzarlo con tareas. Informar si el seguimiento ya completó cada ventana.

Prueba de aceptación. Dos envíos de la misma oportunidad en campañas distintas conservan una sola atribución de origen. Una captación republicada cuenta una vez. Distinguir gasto faltante de cero. Sin denominador devolver sin base. Cartera conserva las metas por línea y año y calcula los cuatro KPI. No cambiar Compensación.
