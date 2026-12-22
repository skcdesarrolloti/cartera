# SKC · 7A · Desglose por operación y cobertura de archivos

**Complemento de la fase 7 para Reportes 1.17.0 · Mercado y publicidad**

Alcance exclusivo de esta entrega. Si alguna capacidad ya existe, basta indicar su ruta y un ejemplo anónimo. Mantener compatible la consulta sin filtros. No repetir la auditoría ni abrir otro desarrollo para las fases que ya están en curso.

## 7A.1 · Resultados por operación

En `reportes/portales/resultados` admitir el filtro opcional `tema=Arriendo` o `tema=Venta` para los registros identificables. Indicar el alcance de cada métrica con `operacion`, `empresa` o `sin_identificar`. Si el archivo solo da impresiones o visitas de empresa, conservar ese dato en empresa y devolver null por operación. Una publicación mixta sin intención conocida queda sin identificar. Para personas distintas, deduplicar de nuevo en el consolidado.

**Aceptación** · En un archivo con tres contactos de arriendo, dos de venta y uno mixto de intención desconocida, la empresa registra seis, las líneas tres y dos, y queda uno sin identificar. Importar el mismo archivo dos veces conserva los resultados.

## 7A.2 · Estado de carga por portal y mes

En la misma respuesta entregar para cada portal los meses solicitados, recibidos y pendientes, fecha de última carga y estado completo, parcial o sin carga. Diferenciar cero medido de null sin respaldo. Informar si el costo ya fue distribuido por línea y el criterio aplicado. Mantener el gasto compartido una sola vez si no existe distribución documentada.

**Aceptación** · Al consultar enero a marzo con febrero ausente, identificar febrero y marcar el trimestre parcial. Una fila válida de cero contactos conserva el cero y deja sin calcular el costo unitario.

## 7A.3 · Filtro de anuncios antes de paginar

Agregar a `reportes/portales/anuncios` el filtro opcional de operación y devolver el total filtrado y el cursor sobre ese conjunto. Conservar el filtro de estado y separar las variantes sin operación identificable. Devolver únicamente el código interno y un motivo de error resumido, sin datos de contacto ni credenciales.

**Aceptación** · Un anuncio con dos operaciones aparece una vez en cada vista pertinente y una vez en el listado de empresa. Al recorrer los bloques de una línea se obtiene exactamente el total filtrado.

## Cierre solicitado al ingeniero

Responder por identificador 7A.1, 7A.2 y 7A.3 con versión, parámetros, un ejemplo de respuesta y resultado de prueba. Los contratos anteriores, la carga de archivos y la prueba comercial de cuatro semanas siguen en el seguimiento existente.
