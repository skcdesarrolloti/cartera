# SKC · 2.3 Demanda insatisfecha

**Destino** · Inteligencia de Mercados → 2.3 → Resumen, Causas de pérdida, Impacto económico y Tabla dinámica.

## 1. Qué existe y qué confirmar

La integración actual consume GET `reportes/tickets/conversion/detalle` por `tema=Arriendo` o `Venta`, `year`, `month_from`, `month_to`, `compradores=1`, `rol=gerencia`, `limit=500` y `cursor`. El servidor debe validar el permiso de la sesión. Se consultan también `reportes/tickets` y `reportes/oferta/cobertura` para el perfil del 2.1.

La revisión corresponde al contrato que lee Cartera. Verificar qué campos adicionales ya están disponibles en producción en ambas líneas antes de desarrollar. Aprovechar `reportes/tickets/motivos` y `reportes/tickets/calidad` si contienen el detalle vinculado. Los totales de encuestas o motivos por tarea no permiten identificar pérdidas únicas. Evitar llamadas por inmueble.

| Dato que ya lee Cartera | Qué se necesita confirmar o completar |
|---|---|
| id, id_busqueda, creada, tema, estado.grupo, estado.comercial, controles.entrega_vinculada | ID estable entre meses, tareas y canales. Enviar resultado de la búsqueda completa al corte, incluso cuando el negocio o la reapertura pertenece a otro mes. |
| cierre.tipo_causa, motivo, causa, causa_inferida | Código principal estable, fuente, fecha, confirmación del cliente ligada al mismo cierre y causas secundarias separadas. No enviar comentarios libres ni datos personales de clientes. |
| demanda, medio y responsable.nombre | Mantener barrios alternativos juntos. Confirmar estratos, tipo, moneda, topes y consultor en ventas y arriendos. Separar el medio inicial del último. |
| Presupuesto máximo del solicitante | Diferenciar canon mensual de precio total, monto descartado, inclusión de administración y fuente. No usar precio del anuncio como presupuesto. |
| Cobertura de oferta y eventos | Confirmar disponibilidad histórica al solicitar, compatibilidad, fecha de validación del inmueble, gestión, cotización, seguimiento y tiempos hábiles en ambas líneas. Un retraso por sí solo no demuestra la causa de pérdida. |

## 2. Extensión propuesta del detalle

Conservar el contrato actual. Ejemplo ficticio de campos dentro de una fila. Los campos de cierre de este ejemplo ya se reconocen en el 2.3. El bloque resultado_busqueda es una propuesta pendiente de integración.

```json
{
  "id_busqueda": "ejemplo-001",
  "tema": "Arriendo",
  "estado": {"grupo": "perdida"},
  "cierre": {
    "tipo_causa": "declarada",
    "codigo_principal": "precio",
    "causa_confirmada_cliente": "competencia",
    "fecha_confirmacion": "2027-01-18",
    "causas_secundarias": ["ubicacion"]
  },
  "resultado_busqueda": {
    "estado": "perdida",
    "fecha_corte": "2027-01-31",
    "fecha_resultado": "2027-01-17",
    "id_cierre": "c-01",
    "negocio_vinculado": false,
    "recuperable": false,
    "proxima_gestion": null
  }
}
```

- Códigos de causa aceptados · `inventario`, `precio`, `ubicacion`, `caracteristicas`, `desactualizado`, `demora`, `seguimiento`, `competencia`, `directa`, `requisitos`, `desistimiento`, `pendiente`. Documentar equivalencias con el catálogo vigente. Para `tipo_causa=inferida` enviar el código en `causa_inferida.codigo_principal`.
- Enviar `causa_confirmada_cliente` como código o null, únicamente si el cliente confirmó el motivo de ese cierre. Conservar la declaración original. Una encuesta de satisfacción por sí sola no confirma una causa. En el ejemplo se cuenta una pérdida por competencia.
- Separar silencio de pérdida. Mientras falta estado consolidado, Cartera identifica el silencio por el texto de cierre. Enviar un indicador inequívoco de falta de respuesta y distinguirla de la demora de SKC. Registrar postergación, fecha de retoma y recuperabilidad sin asumir que toda postergación se recupera.
- Devolver fecha de confiabilidad por campo, nulos si falta evidencia, y resumen.busquedas_unicas del filtro completo sin excluidas. Mantener paginación estable. No confundir cero con ausencia de medición.

## 3. Conciliación y aceptación

1. Dos tareas de una búsqueda por dos barrios y tres anuncios suman una búsqueda y como máximo una pérdida. Nunca agrupar por teléfono ni por inmueble.
2. Un negocio vinculado prevalece sobre una pérdida. Una reapertura posterior exige actualizar el resultado, conservando el histórico. Mientras llega el resultado consolidado se usa la última tarea creada en el período y cualquier éxito dentro del grupo. El mes corresponde a esa tarea. Consultar el año completo para deduplicar entre meses.
3. Un cierre sin respuesta queda por confirmar. Una postergación se muestra aparte. Una pérdida sin causa identificada sigue en pérdidas con causa pendiente. Una inferencia nunca equivale a confirmación del cliente.
4. Las causas, meses y tabla dinámica sin filtros deben sumar las mismas pérdidas. Los topes positivos declarados en COP se suman una vez por búsqueda, sin extrapolar faltantes ni mezclar líneas.
5. Entregar ejemplos anónimos de ambas líneas con cambio de consultor, silencio, confirmación contradictoria, reapertura y negocio posterior al período. Validar el botón Actualizar datos del 2.3 y ejecutar `php tests/market_unmet_test.php`.

No crear acciones, modificar presupuestos ni calificar funcionarios desde este informe.
