# Conexión con Reportes gerenciales (las dos API)

Cartera y Reportes gerenciales se consultan entre sí por API, de servidor a servidor. Cada lado guarda la lista de rutas que usa del otro, y las pruebas fallan si esas listas dejan de coincidir.

## Cartera → Reportes

- Transporte único: `App\Services\ReportesApi` (origen fijo `https://sucasainmobiliaria.com.co/reportesgerenciales/index.php`).
- `ReportesApi::RUTAS` es el contrato: toda ruta que cartera consulte debe estar ahí con su método. Una ruta que no esté en la lista no se puede llamar.
- La usan `DashboardBudgetApi` (presupuestos), `AdvisorReview::readSeries` (informes de asesores, vista mensual y semanal) y `StrategicObjectivesRemoteApi` (objetivos estratégicos). El login (`public/auth_login.php`) llama `funcionarios/others-apps/login` por su cuenta.
- Documentación viva de reportes: `…/index.php?route=api/docs`. Versión y huella: `…?route=api/version`. Si la huella cambia, cambió la API.
- Revisar la API publicada contra el contrato: `php tools/verificar_api_reportes.php` (solo lectura).

## Reportes → Cartera

Antes, reportes se conectaba directo a la base de datos de cartera. Ahora hay una API de solo lectura:

- `public/api/reportes/index.php?ruta=…` (también `api/reportes/`), controlador `App\Controllers\ReportesApiController`.
- `catalogo`: documentación, versión, huella y las rutas de reportes que usa cartera. No pide clave.
- `compensacion/indicadores?anio=&mes=`: presupuesto y resultado por indicador (última versión por área y funcionario), por área y de todas. La usa Compensación (servicios arrendatario).
- `financiero/resumen?anio=&cuentas=42100502,42100501`: créditos a propietarios y cuentas auxiliares del área 1. La usa `reportes/financiero` (y a través de él, Objetivos estratégicos).
- Las consultas son las mismas que reportes hacía en la base de datos (`ReportesApiRepository`), para que las cifras no cambien.

### Clave compartida

La API pide la cabecera `X-Reportes-Clave`. La clave no se sube al repositorio:

- En cartera: línea `reportes_clave = <clave>` en `db.md` del servidor, o variable `CARTERA_API_CLAVE`. Mínimo 24 caracteres.
- En reportes: `define('CARTERA_API_CLAVE', '<la misma clave>');` en `config.php`.

Mientras no haya clave en los dos lados, la API responde 503 y reportes sigue leyendo la base de datos de cartera como antes: activar la clave no es obligatorio para que nada funcione.

## Página en el menú

**INTEGRACIONES › Documentación de APIs** (`/finanzas/integraciones/apis`, `ApiDocsController`), con la sesión de cartera. Muestra las tres conexiones (Reportes que cartera consulta, la API propia que consulta Reportes y Métricas del panel inmobiliario), si cada clave está configurada (nunca su valor) y el estado del contrato con Reportes, consultado en vivo cada 5 minutos (`?actualizar=1` para forzar).

La API `public/api/reportes/` no usa la sesión de usuario: define `CARTERA_API_OWN_AUTH`, que `public/includes/db.php` respeta, y valida su clave antes de abrir la base de datos.

## Métricas del panel inmobiliario

Cartera también consulta `control-servicios-inmobiliarios/public/metrics-api.php` (`BusinessMetricsApiService`: `contratos`, `crecimiento`, `costo_entrega_recibo`) con su propio token (`X-Api-Key`). Esas cifras las calcula el panel con sus datos; no pasan por Reportes. Usa el mismo token único: se agrega a `METRICS_API_TOKENS` del panel (sin quitar los de otras aplicaciones) y después se guarda en Negocios › Conexión API.

## Cuando cambie una API

- **Reportes:** su documentación se genera del código. Si cambia una ruta o un parámetro, `api/docs` lo muestra como «cambios sin registrar» y su prueba `tests/ApiCatalogoTest.php` falla hasta registrarlo con `php tools/api_registrar.php "qué cambió"`. Si toca una ruta de `ReportesApi::RUTAS`, lo marca como cambio que afecta a cartera.
- **Cartera:** al cambiar `ReportesApiController::RUTAS` o sus parámetros, subir `VERSION` y anotar en `CAMBIOS`. La huella del catálogo cambia sola.
- Pruebas del contrato en cartera: `php tests/reportes_api_test.php` (compara con reportes si los dos proyectos están lado a lado).

## Vista semanal de asesores

Las metas de 2027 de la vista semanal salen del acuerdo anual (`AdvisorWeekly::plan`), como antes. Ahora se comparan con los presupuestos publicados en reportes (negocios y estudios, área 1): si coinciden se indica; si no, se listan los meses distintos. No se corrige nada automáticamente. La comparación se guarda 10 minutos en la sesión.
