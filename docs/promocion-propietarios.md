# Promoción y fidelización de propietarios · Integración con Dashboard Comercial

## Activación diaria
Programar en Hostinger desde el 1 de enero de 2027, todos los días a las 07:00 de Bogotá, con el PHP y las variables de Reportes y MySQL del sitio, desde la raíz del proyecto.

```sh
php tools/promocion_diaria.php
```

Comprobar salida 0 y fecha local del corte. Alertar al administrador si falla o no hay corte diario. La primera apertura de la bandeja también calcula el corte si falta. Una lectura incompleta conserva el último corte. La simulación previa no escribe alertas. Verificar en la instalación que el CLI comparte configuración con la web. Respaldar la tabla finanzas_promocion_control.

## Datos por integrar o certificar
En reportes/oferta/cobertura, incluir todos los públicos, también los bloqueados por falta de validación, con ref estable y única, modalidad, intervalos de publicación con causa de cierre, fecha_validacion, estado_actual y situacion_al_corte. Conciliar el mismo corte con Actividades comerciales → Actualizaciones del equipo y con Inmuebles por vencer. No sustituir la fecha de validación por una edición de fotos.

Ampliar cada inmueble con promocion. Ejemplo ficticio de respuesta para un ciclo activo de al menos 90 días.

```json
{
  "codigo": "EJEMPLO",
  "vence_revision": "2027-04-01",
  "desde": "2027-01-02",
  "hasta": "2027-04-01",
  "portales": ["Portal confirmado"],
  "leads": 8,
  "toques": 14,
  "cotizaciones": 6,
  "visitas": 2,
  "estudios": 1,
  "ofertas": 0,
  "retoques": 2,
  "cierres_arriendo": 0,
  "cierres_venta": 0
}
```

- codigo debe permitir localizar la ficha sin exponer datos personales. vence_revision es la fecha oficial local de renovación. Devolver además estado, motivo del bloqueo y cotizable para la siguiente conciliación. El Dashboard conserva la decisión sobre cotizaciones y cambios de estado.
- desde es la fecha mayor entre el inicio del ciclo y el inicio de la ventana solicitada. hasta es el corte o el cierre del ciclo. Devolver fechas ISO locales. Si se personaliza el período se debe respetar la nueva ventana.
- portales debe contener solo publicaciones verificadas durante el período, sin duplicados. Guardar aparte los destacados y aportar evidencia de publicación, alta y baja por portal. No contar cupos comprados como anuncios.
- leads cuenta interesados distintos. toques cuenta eventos de gestión con ID único. Cotizaciones, visitas realizadas, estudios, ofertas de compra, cierres y retoques se relacionan por evento e inmueble. No asignar al inmueble el estudio de otro anuncio de la misma tarea. Devolver null para campos no comprobables y cero solo si hay cobertura completa.
- En reportes/tickets/conversion/detalle conservar id_busqueda, creada y demanda.anuncios_relacionados con ref y relación consultado por línea. Una búsqueda repetida cuenta una vez por inmueble y línea. Las señales por línea de un mixto se agrupan en una sola ficha. Para determinar con certeza los últimos 15 días con umbral editable se necesitan fechas de cada estudio u oferta por referencia. Por ahora confirmar los casos ambiguos antes de intervenir.

## Control de contacto
La bandeja prepara borradores internos. Antes de habilitar envíos, integrar el canal autorizado por propietario, su consentimiento y bajas, un identificador de ciclo y una clave única por propietario, inmueble y vencimiento. Registrar envío, entrega, respuesta, acuerdo y validación oficial con fechas y responsable. Evitar mensajes repetidos y pausar al retirar, arrendar o vender. Si hay discrepancia, gestionar con Mercadeo y escalar solo la negociación a Comercial. Un acuerdo no habilita automáticamente el inmueble. No enviar teléfonos, nombres ni notas privadas a la bandeja.

## Pruebas de aceptación
Comparar totales simultáneos del Dashboard y la API por modalidad y estado, probar vencimiento sin cotización, renovación, doble ejecución, mixto, múltiples tareas de la misma búsqueda y caída de la API. Verificar que la simulación no altere los KPI y que un contacto sin respuesta no cuente como fidelización. Para medir retención real aportar renovaciones de promoción y retiros por propietario y ciclo.

## Hallazgo de la prueba del 22 de diciembre de 2026
El Dashboard mostró 949 públicos, con 650 al día, 29 en alerta y 270 vencidos. En otra lectura, cobertura devolvió 948 públicos o disponibles después de agrupar referencias. Hubo 2 filas repetidas, 101 tareas sin vínculo utilizable y ninguna fecha de revisión válida para el control. Las 933 fichas con señales comerciales no representan vencimientos. Conciliar con una misma hora de corte y explicar altas, bajas y exclusiones. Priorizar el código operativo, el vencimiento oficial y el vínculo a la ficha interna para Mercadeo. Las referencias anónimas sin código quedan fuera de la valoración y del registro de contactos.
