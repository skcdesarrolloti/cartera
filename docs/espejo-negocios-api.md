# Espejo de Servicios Inmobiliarios

Acceso: Presupuestos de Ingresos → Componentes → Negocios, debajo de Facturación.

La aplicación financiera consulta exclusivamente por GET la API `metrics-api.php` de Servicios Inmobiliarios. El navegador consulta su propio servidor autenticado; no recibe el token ni requiere sesión en la aplicación de origen, ventanas emergentes o cambios de CORS.

## Configuración

En Conexión API se ingresa el token proporcionado por el responsable del origen. Antes de guardarlo se verifica un reporte de contratos del mes actual. La escritura requiere sesión, CSRF, área financiera y versión de configuración vigente. Una configuración más reciente no se sobrescribe silenciosamente.

El token se conserva en un directorio privado fuera del proyecto y de DOCUMENT_ROOT, con permisos restringidos. Debe preservarse ese directorio al migrar el servidor. Alternativamente, puede configurarse `CARTERA_BUSINESS_METRICS_TOKEN` en el entorno privado del servidor. Nunca poner la credencial en Git, URLs o archivos públicos. La pantalla muestra únicamente si está configurada; no devuelve el valor guardado.

## Reportes y alcance

- `contratos`: entradas, salidas, inventario al cierre, reposición, cánones y detalle. Se conservan los totales del origen, sin reconstruir el inventario a partir de los movimientos seleccionados.
- `crecimiento`: cartas de aumento del período y cartera actual. La cartera corresponde a hoy y tiene cobertura propia; no reemplaza el inventario al cierre del reporte de contratos.
- `costo_entrega_recibo`: un mes de comisión más derechos por contrato entregado, frente a gastos de servicio y transporte por fecha del reporte. No es el ingreso anual recurrente ni la utilidad total de la empresa. Si el total de gastos difiere de sus componentes, se muestra advertencia sin ajustar los valores.

Se consulta `anio=YYYY` o `mes=YYYY-MM`. El corte efectivo es el que devuelve el origen, limitado a hoy. Cambiar período limpia la consulta anterior y requiere actualizar. Todas las respuestas financieras usan no-store. Un fallo auxiliar no se presenta como cero: el reporte afectado queda sin datos y con advertencia. El espejo no modifica contratos ni presupuestos.

## Pendiente en la API del origen

La documentación de contratos de diciembre de 2026 no expone un reporte completo de contratos próximos a vencer con probabilidad de renovación. El detalle de movimientos no permite reconstruirlo: puede omitir contratos activos sin movimientos en el período. `por_desocupar_hoy` tampoco equivale a todos los vencimientos futuros.

Para completar esa pestaña, el origen debe entregar contratos activos por fecha de vencimiento, identificador estable, inmueble, estado, canon actualizado, fecha de corte, probabilidad registrada (vacío diferenciado de cero), criterio de renovación/salida y cobertura del reporte.

## Verificación

`php tests/business_metrics_api_test.php` verifica almacenamiento privado, concurrencia, validación, transporte, errores y ausencia de token en respuestas. `tests/business_mirror_http_test.mjs` se ejecuta únicamente contra la instancia local aislada de pruebas.
