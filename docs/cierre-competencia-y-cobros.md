# Cierre mensual de competencia y cobros recuperados

30-dic-2026.

## 4.4 · Cierre mensual de las 16 firmas

En **Mercado y publicidad › Competencia › 4.4 › Cierre mensual de las 16 firmas**.

1. **Preparar:** Mercadeo adjunta el CSV de anuncios (el mismo de `tools/corte_competencia41.py`) y el CSV de control de fuentes. Quedan 32 controles, uno por firma y operación.
2. **Aprobar:** una persona de Gerencia distinta de quien lo preparó. Si no están los 32 en verde, solo se publica como parcial y con motivo.
3. **Devolver o revertir**, siempre con motivo. Al revertir vuelve el corte aprobado anterior.

| Control | Qué significa | Movimientos |
| --- | --- | --- |
| Verde | Catálogo completo, con evidencia, fecha y total, sin rechazos | Se comparan |
| Amarillo | Muestra, páginas de menos, cambio de fuente o códigos por conciliar | No se comparan |
| Rojo | Sin entrega o sin acceso | Sin dato |

- Un cero solo vale con el catálogo completo y cero esperados.
- Para reintentar una firma se marca «Reemplazar solo las firmas de este archivo».
- Cada archivo es una versión en `finanzas_competencia_cortes`. Nada se borra y repetir el mismo archivo no duplica. Los archivos de `app/Data/competencia` siguen valiendo para los meses sin corte aprobado.
- En diciembre de 2026 las firmas de ruta B y C fueron muestras: sus movimientos no se comparan.
- **Financiera no descarga anuncios.** Falta confirmar permiso, responsable y costo por fuente. La pantalla dice qué toca según el día, pero no envía alertas.

El identificador de cada firma es su posición en `CompetitionClose::SOURCES`: una nueva va al final.

## 2.3.3 · Cobros de los negocios recuperados

En **2.3.3 › Entregar a Reportes los cobros**. Solo Gerencia.

- Reportes dice qué negocios recuperó Mercadeo (`reportes/negocios/recaudos`). Financiera adjunta lo cobrado, lo revisa y lo envía (`/registrar`).
- El valor es lo que le queda a SuCasa, sin impuestos ni terceros. No se calcula con el canon ni con el precio.
- Si se concilió y no hubo cobros, se marca y se envía el período vacío: así el cero es comprobado.
- Reenviar lo mismo no duplica. Un error se corrige con una anulación.
- `finanzas_recuperacion_envios` guarda quién envió y qué respondió Reportes.

Hoy hay 0 negocios recuperados: el registro de Mercadeo está en prueba en el panel comercial.

## Descartes y visitas por portal

Con la API 1.53.0 de Reportes, los pendientes dejan de contarse como descartes. Los cuatro controles (motivo y soporte, sin responsable, visitas sin gestión y correcciones) leen `control_descartes`. Sin registros dicen «Sin registro», nunca cero.

## Pruebas

`php tests/competition_close_test.php`, `php tests/recovery_receipts_test.php`, `php tests/portal_review_test.php`. Con `CARTERA_TEST_DB_CONFIG` (base temporal local, puerto 13317) la primera prueba también el guardado.
