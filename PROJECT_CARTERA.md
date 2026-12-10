# Contexto del Proyecto `cartera`

## 1) Que es esta aplicacion
Aplicacion web financiera (PHP + MySQL) para gestion corporativa de analisis contable, indicadores, estados financieros, proyecciones, presupuesto parametrico, WACC/CAPM, cargas de archivos (CSV/XLSX) y recaudos de copropiedades.

Su foco principal es:
- Consolidar informacion financiera por `area` y `anio`.
- Transformar datos cargados (balance, variables, indicadores, recaudos) en tableros, reportes y trazabilidad.
- Permitir configuraciones de perfil contable/informe para estandarizar lectura y presentacion.

## 2) Arquitectura y estructura tecnica
Arquitectura tipo MVC ligera, sin framework pesado.

- Entrada HTTP:
  - `public/index.php` (router principal)
  - Varios endpoints legacy en `public/*.php` que delegan a controladores.
- Bootstrap:
  - `app/bootstrap.php` (registro de rutas)
  - `app/bootstrap_http.php` (request + autoload)
  - `app/bootstrap_controller.php` (ejecucion de un controlador por endpoint)
- Capas:
  - `app/Controllers`: orquestan request/response y vistas.
  - `app/Services`: reglas de negocio, validaciones, transformaciones.
  - `app/Repositories`: acceso SQL y `ensureSchema()` para tablas.
  - `app/Views`: vistas PHP (Bootstrap + JS + Chart).
  - `app/Infrastructure/Database.php`: conexion `mysqli` singleton.
  - `app/Routing/Router.php`: enrutador simple GET/POST.
- Compatibilidad legacy:
  - `app/Legacy/LegacyPageRunner.php`
  - Algunos flujos extensos viven aun en `public/` (ej. `macro_contexto.php`).

## 3) Modulos funcionales principales
Segun rutas de `app/bootstrap.php`:

1. Dashboard
- `/finanzas/dashboard`
- Vision ejecutiva general por area/anio.

2. Analisis y estados
- `/finanzas/analisis`
- `/finanzas/analisis/cuentas`
- `/finanzas/estados-financieros`
- `/finanzas/indicadores`
- `/finanzas/cuentas/ingresos`, `/gastos`, `/balance`, `/5105`

3. Configuracion financiera
- `/finanzas/config/perfil-informe`
- `/finanzas/config/cuentas-perfil`
- `/finanzas/config/matriz-maestra`

4. Proyecciones y presupuesto
- `/finanzas/proyecciones`
- `/finanzas/presupuesto-parametrico`

5. Cargas y sincronizacion
- `/finanzas/subidas/variables`
- `/finanzas/subidas/otros-indicadores`
- `/finanzas/subidas/otros-indicadores-mensual`
- `/finanzas/subidas/operacion`
- `/finanzas/sync/4142-excel`

6. Macro/contexto economico
- `/finanzas/macro/contexto`
- `/finanzas/macro/auditoria-fuentes`
- `/finanzas/macro/descargar-csv`

7. WACC / CAPM
- `/finanzas/analisis/wacc-capm`
- API: `/api/wacc/supuestos`

8. Recaudos copropiedades
- `/finanzas/recaudos/copropiedades`
- Cron de notificaciones: `public/copropiedad_pagos_cron.php`

## 4) Procesos clave (end-to-end)

1. Ingestion de datos
- Subidas de CSV/XLSX para balance, indicadores y operaciones.
- Parsing/validacion con servicios (`UploadValidationService`, `XlsxReaderService`, etc).

2. Persistencia y normalizacion
- Repositorios guardan en tablas operativas y de configuracion.
- Muchas tablas se crean/ajustan automaticamente con `ensureSchema()`.

3. Calculo y analitica
- Servicios/repositories calculan KPI, comparativos, variaciones, objetivos, metricas WACC y trazabilidad de recaudos.

4. Visualizacion y exportables
- Dashboards y graficas por modulo.
- Descargas CSV/Excel/PDF en varios flujos.

## 5) Tablas usadas (mapa principal)

## Base transversal
- `areas`
- `cuentas_catalogo`
- `cuentas_proyeccion_mensual`
- `finanzas_balance_detalle`

## Configuracion de perfil e informe
- `finanzas_cuenta_perfil_config`
- `finanzas_perfil_matriz_maestra`
- `finanzas_perfil_informe_config`

## Indicadores / objetivos
- `finanzas_indicadores_objetivos`
- `finanzas_indicadores_objetivos_historial`
- `finanzas_otros_indicadores_mensual`

## Estados financieros / notas
- `finanzas_notas_estados`
- `finanzas_notas_variables`
- `finanzas_notas_presentacion`
- `finanzas_flujo_auditoria`
- `finanzas_flujo_auditoria_historial`

## Proyecciones / presupuesto parametrico
- `proyecciones_ingresos_decisiones`
- `proyecciones_ingresos_decision_global`
- `presupuesto_parametrico_maestros`
- `presupuesto_parametrico_componentes`
- `presupuesto_parametrico_variables`

## WACC / CAPM
- `finanzas_wacc_supuestos`
- `finanzas_wacc_creditos`
- `finanzas_wacc_fuente_api`
- `finanzas_wacc_metricas_mensual`

## Copropiedad pagos
- `finanzas_coprop_giros_uploads`
- `finanzas_coprop_giros_detalle`
- `finanzas_coprop_giros_resumen`
- `finanzas_coprop_giros_rechazados`
- `finanzas_coprop_smtp_config`
- `finanzas_coprop_email_queue`
- `finanzas_coprop_administraciones_master`
- `finanzas_coprop_anticipos`
- `finanzas_coprop_anticipos_log`
- `finanzas_coprop_anticipos_insumos`
- `finanzas_coprop_terceros_catalogo`

Nota: tambien se referencian tablas de catalogo/engine financiero como `finanzas_componentes`, `finanzas_indicadores_catalogo`, `finanzas_componente_cuentas` (usadas en modulos de indicadores/macro), dependiendo de la base desplegada.

## 6) Librerias y tecnologias
Backend:
- PHP (estilo OOP propio)
- `mysqli` (sin ORM)
- `ZipArchive` + `SimpleXMLElement` para lectura XLSX

Frontend:
- Bootstrap 5.3.3 (copias locales y referencias CDN en algunas pantallas)
- Chart.js (graficas)
- SweetAlert2 (en modulos admin)
- Vistas PHP server-rendered + JS vanilla

Integraciones/fuentes:
- Modulo macro consulta y procesa fuentes externas (DANE/FRED/BanRep y similares) en flujos legacy/controlados por codigo.

## 7) Funciones de negocio relevantes por dominio

1. Finanzas corporativas
- Analisis por cuentas, estado financiero y tablero ejecutivo.
- Configuracion de perfiles para clasificar/presentar cuentas.

2. Planeacion
- Proyecciones de ingresos y decisiones globales.
- Presupuesto parametrico con componentes y variables.

3. Riesgo/costo de capital
- Modelo WACC/CAPM con supuestos manuales y fuente API.

4. Recaudos copropiedades
- Cargue de banco, conciliacion/trazabilidad, historico, ranking, rechazadas, anticipos y notificaciones.

## 8) Convenciones operativas del proyecto
- El contexto de trabajo casi siempre depende de: `area_id`, `anio` y, en algunos modulos, `mes`.
- Existen paginas legacy en `public/` aun coexistiendo con controladores modernos.
- Varias estructuras de BD se crean automaticamente al ejecutar modulos (patron `ensureSchema`).

## 9) Archivos de referencia rapida para futuras sesiones
- Rutas y modulos: `app/bootstrap.php`
- Conexion BD: `app/Infrastructure/Database.php` y `public/includes/db.php`
- Recaudos copropiedades: `app/Controllers/CopropiedadPagosController.php`, `app/Repositories/CopropiedadPagosRepository.php`, `app/Views/finanzas/modulos/copropiedad_pagos.php`
- Indicadores/analisis: `app/Controllers/IndicadoresFinancierosController.php`, `app/Repositories/IndicadoresFinancierosRepository.php`
- Estados financieros: `app/Controllers/EstadosFinancierosController.php`, `app/Repositories/EstadosFinancierosNotasRepository.php`
- WACC/CAPM: `app/Controllers/WaccCapmController.php`, `app/Repositories/WaccCapmRepository.php`

## 10) Resumen corto para abrir cualquier chat futuro
"Proyecto `cartera` es una plataforma financiera PHP+MySQL con arquitectura por capas (Controller/Service/Repository/View), orientada a analitica financiera, proyecciones, WACC/CAPM y recaudos de copropiedades. Opera por area/anio, soporta cargas CSV/XLSX, calcula KPIs/reportes y persiste configuraciones de perfil e informe en tablas propias finanzas_* y proyecciones_* ."

## 11) Despliegue
- Repositorio: `skcdesarrolloti/cartera`, rama `main`.
- Cada push a `main` se despliega solo en Hostinger (Git + webhook).
- `db.md` no esta en el repo: se sube a mano a la raiz de la carpeta desplegada (ver `db.md.example`).

## 12) Contexto ampliado de la revision del 2 de diciembre de 2026

### Alcance y limites

- Inventario de la version revisada: 361 archivos versionados, incluidos 327 PHP y 18 JavaScript. Hay 45 controladores, 76 servicios, 35 repositorios y 114 vistas.
- No hay `composer.json`, `package.json`, suite de pruebas ni pipeline de GitHub Actions versionados. El autoload es propio; las bibliotecas distribuidas estan dentro del repositorio.
- La revision cubre estructura, rutas, dependencias entre capas, configuracion, persistencia, flujos principales y sintaxis. No equivale a probar todos los calculos financieros ni a una auditoria de seguridad exhaustiva.
- En este checkout no hay `db.md` ni una configuracion local de BD proporcionada para pruebas funcionales. No ejecutar importaciones, `ensureSchema()` ni el cron para comprobar una instalacion real sin delimitar antes sus efectos.
- Se encontro y corrigio un punto y coma ausente en `public/proyecciones.php`; afectaba al acceso directo legacy, aunque la ruta del router usa el controlador directamente.

### Entrada, rutas y navegacion

- `Request::fromGlobals()` captura query, POST, servidor, archivos y cookies. `input()` da prioridad al POST. `path()` elimina el directorio base de `SCRIPT_NAME` para soportar instalaciones en subcarpetas.
- `app/bootstrap.php` registra rutas GET/POST y sus alias `.php`. `ControllerFactory` admite controladores sin parametros o con un unico `Request`; Areas tiene una fabrica explicita con repositorio y servicio.
- `Router` normaliza barras finales. Si no encuentra una ruta y existe `/` para ese metodo, ejecuta el handler de inicio; una ruta GET desconocida puede redirigir al dashboard en lugar de responder 404.
- `.htaccess` de la raiz protege determinadas extensiones y `.git`, pero no define reescrituras. La configuracion de rutas limpias del servidor no esta descrita completamente en el repositorio.
- `DashboardSidebarMenuBuilder` y `DashboardNavigationContext` concentran la navegacion. Al editar enlaces, conservar area, anio, mes y perfil cuando el flujo lo requiera.
- No confundir el endpoint directo `public/macro_contexto.php` (implementacion extensa) con `/finanzas/macro/contexto` (controlador, servicio, repositorio y vista propios).
- `LegacyPageRunner` y `LegacyBridgeController` existen para compatibilidad; el directorio por defecto `public/legacy` no esta versionado.

### Autenticacion y configuracion

- El control de acceso de la mayoria de pantallas con BD vive en `public/includes/db.php`, antes de abrir la conexion, y se alcanza desde `Database::connection()`. El bootstrap HTTP inicia sesion, pero por si solo no exige autenticacion.
- `public/auth_login.php` delega las credenciales al backend Reportes Gerenciales y guarda `$_SESSION['cartera_auth']`. `login.php` y `logout.php` completan el flujo.
- Variables de integracion: `REPORTES_GERENCIALES_LOGIN_ENDPOINT`, `REPORTES_GERENCIALES_API_URL`, `REPORTES_GERENCIALES_SHARED_KEY` y `REPORTES_GERENCIALES_INSECURE_SSL`.
- Variables de acceso/diagnostico: `CARTERA_LOGIN_URL`, `CARTERA_AUTH_DISABLED`, `CARTERA_AUTH_DEBUG`, `APP_DEBUG`. El acceso desde CLI omite la barrera de sesion; esto no impide escribir datos si se ejecuta codigo que lo haga.
- Conexion: `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_PORT` tienen prioridad sobre `db.md`; tambien existen candidatos `DB_*_LOCAL`. La conexion usa `utf8mb4`. Los errores pueden registrarse en `public/logs/db_connect.log`.
- La API WACC tiene una comprobacion adicional de token desde `WACC_SUPUESTOS_API_TOKEN` o `public/includes/wacc_api.php`; acepta parametro `token` o Bearer. Si no se configura token, esa comprobacion adicional permite continuar, y la conexion posterior pasa por el control de sesion habitual.
- Nunca guardar credenciales reales en este documento ni en archivos versionados. `.env` esta ignorado, pero no se encontro un cargador dotenv: la configuracion usa `getenv()`.

### Reglas transversales para futuras ediciones

- `RequestContextService` normaliza area, anio, perfil, modo, prefijos y codigos. Los perfiles contables admitidos son `niif` y `gerencial`; no se deben mezclar sus clasificaciones.
- `FinancialAreaScopeService` restringe varios informes y editores a Gestion Financiera: busca el nombre, luego area 1 y finalmente la primera disponible. `assertDestination()` rechaza formularios enviados para otra area.
- El area de recaudos puede ser distinta del area financiera, especialmente en dashboard, presupuesto y proyeccion integral. Revisar `recaudos_area_id` antes de unificar filtros.
- Estados financieros fuerza comparacion con anio anterior. El corte ordinario es mensual; las notas usan cierre trimestral y conservan `mes_contexto` para volver al informe.
- `BalanceMatrixService`, `AccountMatrixReadRepository`, `CuentaPerfilConfigRepository` y la matriz maestra determinan clasificaciones y detalle contable; revisar estas reglas antes de sumar mayores y auxiliares.
- `IndicatorPeriodSourceRepository` y `IndicatorPeriodService` separan resultados acumulados, saldos de corte y promedios. La falta de fuentes se conserva como dato ausente; no sustituirla automaticamente por cero, presupuesto o un cierre de diciembre.
- En el dashboard, un cierre anual puede aportar diciembre; no completa enero a noviembre.
- Varios editores nuevos usan CSRF, versiones esperadas y guardado de historial. Mantener estas validaciones al cambiar formularios o llamadas JavaScript. No todos los modulos antiguos siguen el mismo patron.
- Muchos repositorios hacen DDL con `ensureSchema()`. Algunos flujos limitan ese paso al POST o usan lecturas sin cambios; revisar el llamador antes de introducir inicializacion de tablas en consultas.

### Mapa de edicion por funcionalidad

| Funcionalidad | Entradas y piezas principales |
| --- | --- |
| Dashboard ejecutivo | `DashboardController`, `DashboardExecutiveRepository`, `DashboardExecutiveService`, `Views/finanzas/dashboard/` |
| Estados financieros | `EstadosFinancierosController`, `Views/finanzas/estados_financieros/`; coordina balance, resultado, patrimonio, flujo, dividendos, notas e indicadores |
| Balance y patrimonio | `BalanceIndicadoresRepository`, `BalanceMatrixService`, `BalanceDiagnosticService`, `EquityCompositionService`, `PatrimonioReportService`, `RoePeriodService` |
| Flujo y dividendos | Servicios `CashFlow*`, `CashAvailableSourceService` y parciales/scripts `flujo_*`, `dividendos_*` de estados financieros |
| Indicadores y metas | `IndicadoresFinancierosController/Service/Repository`, `IndicatorPeriodService`, `IndicatorConfigurationService`, `IndicatorGoal*`, `ReceivablesReviewService` |
| Matriz, perfiles y catalogo | `CuentaPerfilConfigController`, `MatrizMaestraPerfilController`, `CuentasCatalogoAdminController`, servicios y repositorios correspondientes; `AccountMatrixAudit*` y `AccountAnalytics*` para auditoria/analisis |
| Proyeccion de ingresos existente | `/finanzas/proyecciones`, `ProyeccionesController/Service/Repository`, `Views/finanzas/proyecciones/index.php` |
| Proyeccion integral | `/finanzas/presupuesto-metas` delega normalmente desde `BudgetPlanningController` a `FinancialProjectionController`; `FinancialProjectionService/Repository`, `ProjectedStatementService`, `proyeccion_integral.php`, `financial-projection.js` |
| Presupuesto de gestion | `/finanzas/presupuesto-gestion` o editor anterior con `plan_view=legacy`; `BudgetPlanningController/Service/Repository`, `presupuesto_metas.php`, `budget-planning.js` |
| Planeacion de metas | Mismo controlador de presupuesto con `tipo=metas`; planes de indicadores tienen guardado e historial propios |
| Presupuesto parametrico | `/finanzas/presupuesto-parametrico`, `PresupuestoParametricoController/Service/Repository`; es un flujo separado del presupuesto de gestion |
| Nomina | `/finanzas/ayudas/nomina`, `PayrollPlanningController/Service/Repository`, `PayrollBudgetService`, `ayudas_nomina.php`, `payroll-planning.js` |
| GRI economico y preparacion | `/finanzas/gri-economico`, `GriEconomicoController`, servicios `Gri*`, `GriReportDraftRepository`, vistas `gri_*`; los borradores no aprueban el informe ni modifican cifras contables |
| Excel y SIMI | `/finanzas/sync/4142-excel`, `Sync4142ExcelController/Service/Repository`, `SimiPendingBalanceController`, servicios/repositorios `Simi*`, `Views/finanzas/sync_4142_excel/` |
| Sustitucion de fuentes | `MonthlyBalancePreviewService`, `MonthlyBalanceReplacementService`, `ResultadoYearReplacementService`, `ResultadoYearImportRepository`; vista previa, confirmacion y hashes de la fuente anterior |
| WACC, financiacion y capital | `WaccCapmController/Repository`, `WaccSupuestosApiService`, `FinancingAnalysisService/Repository`, `FinancingFactorService`, `CapitalOptimoController/Repository`; vistas `modulos/financiacion*`, `wacc_capm.php`, `capital_optimo*` |
| Copropiedades | `CopropiedadPagosController/Repository`, vistas `modulos/copropiedad_pagos*`; cola SMTP y cron independiente |
| Auditoria de facturacion | `/finanzas/servicios-arrendatario/auditoria-facturacion`, `AuditoriaFacturacionController/Repository`, vistas `modulos/auditoria_facturacion*` |
| Reportes de recaudo | Varias rutas `/finanzas/recaudos/*` usan `ModuloPlaceholderController`, que contiene reportes y calculos reales ademas de pantallas reservadas; no asumir que todo el controlador es un placeholder |
| Macro y nuevos negocios | `MacroContextoController`, `MacroIndicadoresService/Repository`, paginas directas `macro_contexto.php`, `gestion_nuevos_negocios.php`, `gestion_nuevos_negocios_insumos.php` |

### Persistencia adicional que no aparecia en el mapa inicial

- Planeacion: `finanzas_presupuesto_versiones`, `finanzas_proyeccion_escenarios`, `finanzas_nomina_planes`.
- Metas/configuracion: `finanzas_indicadores_planes_meta`, `finanzas_indicadores_umbral_matriz`.
- Recepcion y trazabilidad: `finanzas_balance_cargas_historial`, `finanzas_resultado_cargas_historial`, `finanzas_resultado_ausencias`, `finanzas_balance_simi_pendientes`, `finanzas_simi_aplicaciones`, `finanzas_simi_criterios_revision`, `cuentas_acumulado_aceptado`.
- GRI: `finanzas_gri_borradores`.
- Capital: `finanzas_capital_optimo_inputs`, `finanzas_capital_optimo_escenarios`.
- Facturacion: `finanzas_auditoria_facturacion_uploads`, `finanzas_auditoria_facturacion_detalle`, `finanzas_auditoria_facturacion_rechazados`.
- Macro/negocios: `macro_indicadores`, `macro_indicadores_valores`, `macro_sync_log`, tablas de construccion, accesibilidad, licencias y estancias cortas; `nuevos_negocios_insumos`.
- Esta lista recoge nombres presentes en el codigo, no confirma el esquema ni los datos del servidor desplegado.

### Archivos, recursos y efectos externos

- `UploadValidationService` valida la subida y extension. `XlsxReaderService` tiene lectura ZIP/XML propia y una ruta compatible que busca scripts legacy fuera del modulo; la lectura `readUploadedSheets()` evita esa busqueda. XLS usa la biblioteca incluida `SimpleXLS`; revisar `ExcelLegacyConversionService` cuando cambie el formato.
- Hay plantillas en `public/templates/` y `public/plantillas/`. Las respuestas CSV/Excel tienen servicios especificos; algunas salidas para PDF son vistas de impresion. Comprobar cada exportacion antes de asumir un motor PDF comun.
- `LocalFinancialAssets::url()` genera URLs a `/finanzas/estados-financieros?recurso=...`. `EstadosFinancierosController` sirve una lista cerrada de archivos de `app/Assets/vendor` antes de conectar a BD, con ETag y cache inmutable. Al cambiar un recurso, revisar tambien su version de URL.
- Coexisten tres archivos Chart.js y referencias CDN en paginas antiguas; elegir la biblioteca que ya usa la pantalla al hacer una edicion puntual.
- `public/copropiedad_pagos_cron.php` procesa correos pendientes, envia por `SmtpMailerService` y actualiza la cola y el calendario. Ejecutarlo tiene efectos externos; no usarlo como prueba de lectura.
- `public/ping.php` y `/ping` comprueban respuesta PHP, sin validar MySQL, login, correo o fuentes externas.
- No hay configuracion versionada del webhook de Hostinger ni comprobacion automatica del estado de despliegue. Un push confirmado demuestra publicacion en Git; el despliegue debe verificarse por separado si se necesita confirmar su resultado.

### Validacion realizada en esta revision

- Sintaxis de los 327 archivos PHP comprobada con PHP 8.2.12; el unico error encontrado fue el acceso directo de proyecciones, vuelto a validar despues de corregirlo.
- Sintaxis de los 18 archivos JavaScript comprobada con `node --check`.
- Autoload comprobado para 163 clases de las capas principales, sin instanciar controladores ni repositorios.
- Ruta GET `/ping` comprobada a traves de `app/bootstrap.php` y `Router`: respuesta JSON valida y estado 200. Tambien se ejecuto el endpoint directo `public/ping.php`.
- `git diff --check` sin errores. No se validaron operaciones con BD: un intento de conexion durante una comprobacion inicial del autoload fallo al no haber una base configurada y accesible.

## 13) Reinicio de Presupuesto y gestion (3 de diciembre de 2026)

- El punto de partida pasa a ser **Variables del presupuesto**, debajo de **Presupuesto y gestion** en el menu compartido, con tres apartados: **Presupuestos de Ingresos**, **Presupuestos de Costos y Gastos** y **Presupuestos Financieros**.
- Rutas nuevas: `/finanzas/presupuesto-gestion/variables`, con sufijos `/ingresos`, `/costos-gastos` y `/financieros`. Las atiende `BudgetVariablesController` con `Views/finanzas/presupuesto_variables.php`.
- Esta etapa solo prepara navegacion y pantallas iniciales. Las variables y sus reglas se definiran paso a paso; todavia no hay formularios de captura, tablas nuevas ni calculos en estos apartados.
- `Support/BudgetWorkspace.php` centraliza categorias y la pausa del trabajo anterior mediante `PREVIOUS_PLANNING_ENABLED = false`. Los controladores `BudgetPlanningController` y `FinancialProjectionController` delegan a la nueva entrada antes de ejecutar su logica anterior. Los envios POST a esas entradas se rechazan sin guardar.
- Las rutas antiguas de presupuesto siguen resolviendo, pero muestran la nueva entrada mientras dura la pausa. El enlace de Presupuesto y metas se oculta del menu; el codigo original de sus pantallas, calculos, servicios y repositorios se conserva para su posterior adaptacion. Los datos e historiales existentes no se borran ni se migran.
- Nomina y presupuesto parametrico siguen siendo modulos separados. Antes de reactivar la planeacion, revisar tambien sus integraciones con el presupuesto y la alimentacion desde las nuevas variables.
- La nueva pantalla mantiene el control de acceso existente mediante `Database::connection()` y solo consulta el catalogo de areas con `allReadOnly()`. Conserva el contexto de area financiera, area de recaudos, anio, mes y perfil en su navegacion.
- Validacion: sintaxis PHP de los ocho archivos nuevos/modificados, registro de cuatro rutas, jerarquia de tres enlaces, contexto de navegacion y renderizado de cuatro pantallas. Presentacion comprobada en navegador con datos de contexto de prueba, sin conexion a BD.

## 14) Variable de nomina mensual en Costos y Gastos

- Entrada: **Variables del presupuesto > Presupuestos de Costos y Gastos > Nomina por mes y anio**, ruta `/finanzas/presupuesto-gestion/variables/costos-gastos/nomina`.
- Implementacion nueva y separada de la ayuda anual anterior: `MonthlyPayrollController`, `MonthlyPayrollService`, `MonthlyPayrollRepository`, `Views/finanzas/presupuesto_nomina.php` y `Assets/vendor/monthly-payroll.js`. No se reactiva la planeacion anterior ni se incorporan automaticamente valores a ella.
- Cada periodo de area/anio/mes guarda un snapshot con funcionarios, cargo, asignacion salarial, dias, novedades, parametros, escala de salud y cuentas. Los perfiles NIIF/Gerencial consultan la misma base mensual.
- Persistencia append-only en `finanzas_presupuesto_nomina_mensual`, creada exclusivamente al guardar. Consulta y calculo no hacen DDL. El guardado valida CSRF, area financiera, payload, motivo y version esperada; usa bloqueo MySQL por area/anio/mes para impedir sobrescrituras concurrentes.
- Veinte componentes distinguen costos empresariales y descuentos del trabajador. Se calculan salario proporcional, auxilio, aportes, parafiscales, provisiones y descuentos parametrizados; retencion, otros descuentos y valores de horas extra/recargos se informan manualmente. La primera base contempla salario ordinario, no una liquidacion completa de todas las modalidades laborales.
- La exoneracion patronal comienza **pendiente por funcionario**, conforme a la decision del usuario. Puede cambiarse a exonerado o sin exoneracion; se revisa el umbral de 10 SMMLV sobre la remuneracion fija del mes. Una condicion pendiente conserva en null los importes afectados y el costo total.
- Las comisiones estan en la misma tabla y admiten cuenta contable, pero se marcan por funcionario como pendientes de ingresos. En ese caso se muestra costo de base fija y se conserva pendiente el costo completo, incluidos los efectos futuros en aportes, prestaciones y exoneraciones. No se calculan ni se capturan comisiones anticipadamente.
- La tabla permite asociar cuentas de detalle existentes: clases 5/6/7 para costos y gastos, clase 2 para descuentos. Identifica componentes sin cuenta, parametros pendientes, comisiones pendientes y cuentas de personal del catalogo sin componente relacionado. No crea cuentas ni modifica saldos.
- Salud: tarifa general parametrizable, con escala futura desactivada inicialmente. Admite rangos crecientes de SMMLV, modalidad marginal o tarifa sobre todo el IBC, periodo de vigencia y soporte. Su activacion es una simulacion explicita; el proyecto tributario no se trata como ley vigente ni se precargan sus tarifas.
- Valores de referencia 2026: SMMLV 1.750.905 (Decreto 0159 de 2026), auxilio 249.095 (Decreto 1470 de 2025). Para otros anios quedan pendientes. Las fuentes oficiales se enlazan dentro de la pantalla de parametros.
- Solidaridad: escala de referencia de Ley 100/Ley 797 con opcion de tarifa individual. Desde abril de 2027 el automatismo queda pendiente hasta informar tarifa individual, por la revision requerida ante la vigencia diferida de la reforma pensional (Corte Constitucional C-264/26). No asumir que este modulo resuelve por si solo todas las transiciones de regimen.
- Pruebas: `php tests/monthly_payroll_test.php` verifica 57 condiciones de calculo, faltantes, limites, cuentas, exoneracion y escalas. Se comprobo en navegador el recalculo por POST con datos ficticios, la asociacion de cuentas y la activacion explicita de una escala simulada. El fixture de navegador vive en TEMP y no se publica.
- Limite de validacion: no se ha probado la insercion real en MySQL en este checkout por falta de conexion local configurada. La verificacion visual y matematica no confirma la persistencia en el servidor desplegado.

## 15) Matrices anuales y salarios individuales para presupuesto 2027

- Debajo de cada grupo de variables se presenta la matriz de cuentas con codigo, nombre, enero a diciembre y total anual. La vista general incluye los tres grupos; cada apartado muestra su propia matriz. El selector `presupuesto_anio` inicia en 2027 y se conserva al navegar por el modulo.
- `BudgetAccountMatrixService` calcula las matrices desde el catalogo vigente y las ultimas versiones mensuales de nomina, leidas por `MonthlyPayrollRepository::latestByYear()`. El resultado es una consulta derivada: guardar una nueva revision del mes reemplaza su contribucion, sin sumar versiones ni escribir en presupuestos anteriores.
- Se incluyen cuentas de detalle y sus agrupadoras. Los subtotales se calculan solo desde hojas y el total del grupo no vuelve a sumar los padres. Meses sin fuente permanecen sin alimentar; ante componentes o meses incompletos se muestra el subtotal conocido con `+ pendiente`.
- Clasificacion inicial: cuentas de clase 4 en Ingresos; costos/gastos de clases 5/6/7 en Costos y Gastos, salvo 5305 y otras cuentas identificadas por nombre como financieras, que aparecen en Financieros. El codigo no se reclasifica ni se modifica en BD. Los ingresos financieros siguen siendo ingresos.
- Se conservan importes de cuentas retiradas utilizadas en snapshots con una advertencia. Una cuenta que ahora es agrupadora no recibe valores directos de nomina: se avisa para elegir detalle. Los componentes sin cuenta generan advertencias en la matriz.
- Nomina schema 2 incorpora por persona: `salary_mode` directo o incremento, `base_salary`, `increase_pct` y `increase_reason` gobierno/empresa/mixto. El salario proyectado se calcula como base del anio anterior por (1 + porcentaje / 100). En el presupuesto 2027 se parte de salario 2026; un porcentaje vacio conserva el resultado pendiente y un 0 explicito mantiene el salario base.
- Las versiones antiguas siguen usando asignacion directa. La ARL es una tarifa numerica individual con sugerencias por riesgo y admite valores personalizados; no existe una unica tarifa global impuesta a todos.
- Validacion automatizada: 66 comprobaciones de nomina y 23 adicionales de matriz (89 acumuladas), ejecutables con `php tests/budget_account_matrix_test.php`.
- **Guardado real confirmado el 3 de diciembre de 2026:** con autorizacion del usuario se guardo en produccion una version vacia de prueba de enero de 2027, sin funcionarios ni valores. Se obtuvo `id=1`, se verifico su motivo en Historial y se recupero desde el servidor con `version=1` en modo de consulta. La prueba comprueba creacion de tabla, insercion y lectura; no comprueba una nomina real con funcionarios. La matriz omite aportes de snapshots sin funcionarios para que esa prueba no alimente cuentas con ceros.
- La prueba de recalculo en produccion detecto que los botones `name="action"` ocultan la propiedad DOM `form.action`. El fetch usa ahora `getAttribute('action')` y comprueba que la respuesta sea JSON antes de decodificarla. Los fixtures que aceptan cualquier ruta no detectaban este fallo; la comprobacion debe usar tambien la ruta real.

## 16) Copia anual de nomina y dotacion

- Schema 3 agrega fechas de ingreso/retiro, referencia de dotacion (hombre, mujer, personalizada o pendiente), politica legal/beneficio de empresa y costo individual opcional. `PayrollUniformService::upgrade()` permite leer y editar versiones anteriores sin reescribirlas durante la consulta.
- Los costos por entrega para hombre y mujer se configuran en Parametros; inician pendientes porque el usuario aun no proporciono valores. El costo individual prevalece sobre la referencia. Dotacion usa el componente/cuenta `dotacion`; se sugiere `51055105` solo si existe en el catalogo y es detalle.
- Dotacion legal para trabajadores particulares: entregas del 30 de abril, 31 de agosto y 20 de diciembre, hasta 2 SMMLV en la base salarial fija y mas de tres meses de antiguedad al corte. Se revisa el vinculo en la fecha de entrega. Puede configurarse como beneficio voluntario de empresa. Fechas, salario o precio desconocidos conservan el costo pendiente cuando corresponde una entrega. Fuente: CST 230-234, compilacion de Procuraduria enlazada en pantalla.
- Es costo de suministro en especie: no incrementa el neto en dinero, IBC ni bases de prestaciones. Se calcula solo en los meses de entrega, no se repite doce veces al copiar. El total con provisiones y la base de pagos sin provisiones se presentan por separado, junto con aportes patronales, neto y dotacion. No constituyen un calendario bancario ni una liquidacion PILA.
- `PayrollCopyService` conserva aumentos, ARL, cuentas y parametros; nunca vuelve a capitalizar el porcentaje de aumento. Por defecto reinicia novedades, retencion, descuentos y bases manuales; una opcion explicita permite conservarlos. Los dias se ajustan por ingreso/retiro con convencion presupuestal 30/360 y pueden revisarse por mes. La tarifa individual de solidaridad se conserva.
- En 2027, el usuario guarda primero el origen y selecciona meses destino. Los meses con historial aparecen sin seleccionar inicialmente. La revision muestra costo, dotacion y si se creara el mes o una nueva version. Reemplazar la version vigente de un destino requiere reconocerlo explicitamente; todas sus versiones anteriores se conservan.
- La revision genera un token de sesion de 15 minutos ligado a area, anio, mes, version origen, huella de contenido y versiones esperadas en destinos. No permite copiar cambios sin guardar ni reenviar una confirmacion ya consumida.
- `MonthlyPayrollRepository::copyMonths()` adquiere los mismos bloqueos por periodo que el guardado individual, en orden determinista, y realiza todas las inserciones en una transaccion InnoDB. Si cambia el origen/destino o falla una insercion, se revierte todo. El origen permanece intacto y cada destino registra `copy_source`.
- Se retiro la barra flotante de guardado que ocultaba campos en la captura del usuario. El guardado permanece al final del formulario, seguido de la seccion de copia.
- Pruebas: `php tests/payroll_copy_uniform_test.php` ejecuta 127 comprobaciones acumuladas. `tests/payroll_copy_mysql_test.php` agrega 16 sobre MySQL real temporal (143 acumuladas), incluyendo conflictos, rollback de una copia ya iniciada, historial y liberacion de bloqueos desde otra conexion. Requiere `CARTERA_TEST_DB_CONFIG`, restringido a base `cartera_payroll_test`, host `127.0.0.1`, puerto `13317`.
- `node tests/payroll_copy_http_test.mjs` agrega 16 comprobaciones del controlador/rutas reales, CSRF, revision, confirmacion, reenvio, persistencia y alimentacion de matriz; requiere `CARTERA_TEST_HTTP_BASE=http://127.0.0.1:8789` con fixture local. Se revisaron visualmente tabla y resumen de copia con funcionarios ficticios en esa instancia. Las pruebas de esta ampliacion no copiaron ni alteraron nominas del servidor de produccion.

## 17) Academia y contraste con modelo empresarial de nomina

- `PayrollComponentAcademy` documenta los 21 componentes: base, formula presupuestal, condiciones, diferencias frente a liquidacion, calendario y fuentes oficiales. Se despliega junto a cada concepto en Componentes y cuentas y en el detalle por funcionario. Revision documental: 2026-12-03; no certifica automaticamente modalidades o novedades especiales. Las tarifas efectivas siguen perteneciendo a los parametros de cada snapshot.
- Dotacion conserva el importe completo en abril, agosto y diciembre, independientemente de entregas efectivas en otros meses. Calendario visible con cortes 30/04, 31/08 y 20/12; estados distinguen presupuesto de entrega por gestionar. No hay registro de entrega real ni certificacion de cumplimiento. Los costos siguen pendientes hasta que el usuario los defina.
- Correccion del umbral de exoneracion del ET 114-1: se compara la remuneracion salarial del mes, excluyendo pagos genuinamente no salariales conforme al concepto DIAN 7196 de 2025. El exceso de no salariales que se incorpora al IBC no se convierte por ello en salario para este umbral. La condicion de empleador sigue siendo revision individual y no se presume.
- Se reviso localmente, sin modificar ni importar personal, el XLS empresarial aportado: 28 hojas, nominas quincenales enero-noviembre, cuatro cuadros de primas y dos cuadros de seguridad social. Sirve como referencia operativa de devengado, deducido, neto, dias, sobresueldos y retroactivos; para presupuesto anual se conserva el motor mensual y se explican las diferencias de causacion/caja.
- Hallazgos del XLS (no copiar sus formulas sin revision): 62 errores almacenados `#REF!` (PRIMAS 1:30, PRIMAS 2:28, segruida:4); cuadros de primas con periodos de 2024/2025 en un archivo denominado 2026; algunas formulas de salud usan devengado que puede incluir auxilio de transporte (ej. ENE 16 31!P10 y FEB 1-15!P10). La revision leyo valores almacenados y formulas BIFF; no se recalculo el XLS en Excel. No constituye auditoria de pagos reales ni PILA.
- Se mantiene la distincion entre presupuesto mensual (salario + cargas + reservas + dotacion) y nomina de pago quincenal. Incapacidades, salarios integrales, licencias, liquidaciones definitivas, promedios variables, retencion automatica y calendario de vacaciones/caja requieren sus propios desarrollos; no se presentan como ya resueltos.
- `php tests/payroll_academy_test.php`: 308 comprobaciones acumuladas, incluidas cobertura de componentes, fuentes, umbral salarial con no salariales, limites de 10 SMMLV, calendario de dotacion 2027, IBC y neto independientes de dotacion/transporte.

## 18) Captura simplificada y comisiones conocidas

- La pantalla abre en una tabla unica con una fila por funcionario, campos blancos editables y resultados azules: base, aumento, salario proyectado, comisiones, transporte, salud patronal, pension patronal, ARL individual, prestaciones, parafiscales, capacitacion, dotacion y costo. Nombre y costo permanecen visibles al desplazar horizontalmente; totales al pie. Enter avanza entre campos visibles sin enviar el formulario.
- El boton Datos debajo del nombre abre exoneracion, fechas, auxilio, dotacion y novedades. Configuracion/cuentas/academia y el detalle de descuentos quedan plegados; no se eliminan. SMMLV y auxilio se muestran aparte como dos datos generales del periodo, sin inventar valores 2027. Guardado disponible encima y debajo de la tabla, con nota inicial editable e historial conservado.
- Schema 4 agrega `commission_amount` nullable y `training` (COP mensuales). Compatibilidad: versiones antiguas sin comision pendiente equivalen a comision cero; las pendientes siguen en null. La bandera pendiente explicita prevalece; al editar el importe en UI se actualiza la bandera automaticamente. Un cero informado significa sin comision; vacio significa pendiente.
- Una comision conocida integra salarial, devengado e IBC; recalcula salud, pension, ARL, parafiscales, prestaciones, descuentos y umbrales de transporte, dotacion y exoneracion. Bases manuales se respetan y se advierte que deben revisarse. Campos JSON historicos `cost_fixed`, `gross_fixed` y `net_fixed` conservan sus nombres por compatibilidad: ahora incluyen las comisiones conocidas. La comision pendiente conserva costo conocido parcial y `cost_total=null`.
- Este cambio permite informar la comision del mes y prepara su contrato de datos. El presupuesto de ingresos aun no suministra automaticamente esas comisiones; cuando se construya debera alimentar el importe por funcionario y periodo usando este mismo motor. No presentar esa integracion como terminada.
- Copiar sin novedades vuelve a pendiente una comision positiva del origen para no repetir ventas entre meses; copiar con novedades la conserva. ARL, aumento, exoneracion y demas variables recurrentes se mantienen. Capacitacion es presupuesto empresarial recurrente, inicialmente cero, no una contribucion legal universal del 1 %: tiene componente/cuenta propia y no aumenta neto, IBC ni prestaciones.
- El XLSX salarial aportado se leyo localmente como referencia, sin modificarlo ni importar personal. Su unica hoja combina parametros, salario, auxilio y cargas en columnas; usa dias anuales y una tasa de pension del 4 % en su modelo. Se adopta su sencillez visual, manteniendo separados el aporte patronal y el descuento del trabajador y evitando proyectar dotacion mensual por doce.
- Validacion: `php tests/payroll_simple_grid_test.php`, 340 comprobaciones acumuladas; `node tests/payroll_copy_http_test.mjs`, 22 verificaciones sobre rutas reales, guardado y lectura posterior de comisiones/capacitacion en MySQL temporal. Prueba visual local: ingreso de comision, recambio de salud en la fila y guardado superior con lectura de nueva version. No se guardaron funcionarios de prueba en produccion.

## 19) Nomina reutilizable por anio

- Titulos generales Nomina y Tabla de nomina, con selector Anio a proyectar. El encabezado Salario base siempre muestra anio seleccionado menos uno; el salario proyectado muestra el anio seleccionado. Nuevos funcionarios usan base mas aumento en todos los anios. Las asignaciones directas existentes se conservan y se identifican en su celda.
- La copia a otros meses funciona dentro del anio seleccionado (1900-2199), sin restriccion exclusiva a 2027. Conserva los bloqueos, transacciones, historial y separacion por anio. Sus textos usan el anio consultado. Las referencias historicas y vigencias legales mantienen sus fechas reales.
- La prueba SQL temporal agrega copia en 2028, trazabilidad del anio y comprobacion de que no altera 2027.

## 20) Cuadro anual de comisiones y dotacion

- Nueva seccion visible debajo de la captura: Comisiones y dotacion por mes, con dos renglones por funcionario, enero-diciembre y total asignado que distingue faltantes. Comisiones editables en los doce meses; dotacion solo en abril, agosto y diciembre. Vacio significa pendiente y cero es un importe definido. Se requiere una nomina guardada con funcionarios en el mes consultado para habilitarla.
- `PayrollMonthlyInputsService` construye la tabla desde las ultimas versiones mensuales. Identifica personas por su ID estable, conservado al copiar; no une homonimos por nombre. Un funcionario ausente de un mes ya guardado no se agrega silenciosamente: su celda indica Sin funcionario. Los meses inexistentes pueden prepararse a partir del mes consultado, preservando salarios, aumentos, ARL, parametros y cuentas, con novedades reiniciadas y comisiones/precios mensuales pendientes hasta que se asignen.
- Se envian solo las celdas modificadas. En meses existentes solo se cambian comision o precio mensual de dotacion; no se reemplaza toda la planta con la del origen. Si tambien se edito la captura del mes consultado, se incluye en la misma operacion para no perder el borrador. Cualquiera de los botones de guardado de nomina envia ambos cuadros cuando hay cambios mensuales.
- Extension compatible del snapshot: `uniform_budget_enabled` y `uniform_budget_amount` por funcionario/mes. Cuando enabled=true, el importe mensual prevalece sobre uniform_override y los precios generales; null no vuelve a usar un precio de referencia. El motor sigue evaluando salario, antiguedad y vinculo para calcular el gasto. La copia sin novedades deja pendiente un precio mensual especifico, evitando repetir el costo de una entrega diferente.
- `MonthlyPayrollRepository::updateMonthlyInputs()` bloquea origen/destinos con los mismos nombres del guardado individual, verifica versiones esperadas y guarda todo en una transaccion InnoDB. Conflictos y fallos intermedios revierten la operacion completa. No hay tabla paralela ni cambios de esquema SQL: la matriz anual y los calculos de cargas consumen las versiones mensuales existentes, con historial y metadatos `monthly_inputs_source`.
- POST `save_monthly_inputs` conserva CSRF, area financiera forzada, limites de payload, validacion de importes/conceptos/meses y control de concurrencia de cada mes. Errores conservan las cifras capturadas para su revision. El navegador protege borradores al cambiar de periodo o cerrar; copiar exige guardar antes el cuadro. La entrega efectiva de dotacion no cambia su mes presupuestal.
- Pruebas: `php tests/payroll_monthly_inputs_test.php` (368 acumuladas), `php tests/payroll_monthly_inputs_mysql_test.php` (158 acumuladas, incluyendo 12 de esta operacion SQL), pruebas HTTP anteriores (22) y `node tests/payroll_monthly_inputs_http_test.mjs` (22). Incluyen precios independientes, parametros pendientes, recambio de cargas, guardado/lectura, creacion de meses, captura simultanea, cuentas, historial, conflictos, rollback y liberacion de bloqueos. Revision visual local con dos funcionarios ficticios y guardado de una comision para un mes nuevo; sin modificar datos productivos de empleados.

## 21) Normas explicadas dentro de la academia

- `PayrollLegalAcademy` agrega a los 22 componentes un resumen de que dice cada norma citada, un ejemplo aplicado y soportes que deben revisarse. Los titulos despliegan los nombres de las leyes/codigos; la pantalla incluye un glosario de siglas. Las fuentes originales quedan plegadas como consulta opcional, sin exigir salir del aplicativo para entender el fundamento.
- Capacitacion explica por separado los articulos 127 y 128 del Codigo Sustantivo del Trabajo: remuneracion directa del servicio frente a pagos con distinta naturaleza. Distingue un costo empresarial de formacion verificable de un bono salarial mal denominado; usar un porcentaje como reserva no convierte el presupuesto en salario ni constituye una tarifa legal obligatoria. Incluye ejemplos de reserva del 1 %, curso compartido sin duplicar gasto y soportes del curso/beneficio.
- Los resumenes normativos se diferencian de las formulas implementadas y de decisiones presupuestales. No son transcripciones integrales ni certificaciones automaticas de modalidades especiales. Los importes de ejemplo no definen parametros oficiales de otros anios.
- La consulta primaria confirmo tambien la opcion de mensualizacion de intereses con acuerdo escrito del articulo 64 de la Ley 2466 de 2025. Se explica junto al esquema anual y se aclara que la provision de esta tabla no activa por si sola un pago al trabajador. No se modificaron calculos, bases, parametros ni datos guardados.
- Verificacion: sintaxis PHP/JavaScript, serializacion JSON de los 22 componentes con sus explicaciones y 368 comprobaciones de regresion de nomina/cuadro anual. Estas pruebas comprueban el funcionamiento del software; el contenido normativo se reviso contra fuentes oficiales.

## 22) Capacitacion automatica y tasas visibles

- Schema 5 adopta la politica empresarial solicitada: capacitacion = 1 % del salario basico causado (asignacion proyectada por dias / 30). Excluye comisiones, extras y auxilios. Su celda es un resultado, sin importe manual. Aumenta solo el costo de empresa, sin modificar IBC, neto ni bases de prestaciones. Esta decision reemplaza la captura manual descrita en la seccion 18; no es una tarifa legal obligatoria.
- El presupuesto vigente y la matriz anual aplican la politica actual mediante `MonthlyPayrollService::forBudget()`. Las versiones antiguas consultadas desde Historial conservan sus importes manuales; no se reescriben snapshots. Se sugiere la cuenta existente 51056305 CAPACITACION cuando no hay asociacion y pertenece al catalogo de detalle.
- Cada academia muestra en Base la tasa configurada del periodo o el criterio correspondiente: salud, pension, provisiones, parafiscales, ARL individual, capacitacion y conceptos sin porcentaje fijo. Explica exoneraciones y conserva los resumenes normativos y ejemplos.
- Cursos proyectados es una agenda informativa separada: curso, mes, asistentes/area y objetivo. Se guarda con la nomina consultada y se conserva al copiar; no agrega otro costo ni reemplaza el calculo del 1 %.
- Verificacion: 399 comprobaciones acumuladas (`tests/payroll_training_auto_test.php`), 158 de integracion MySQL temporal y dos suites HTTP de 22 verificaciones cada una. Incluyen guardado/lectura de agenda, rechazo del antiguo importe manual, proporcionalidad, salario pendiente, aumento, comisiones, aislamiento de prestaciones e historial. Revision visual local con dos funcionarios ficticios: capacitacion de 22.000 y 27.500 sobre basicos de 2.200.000 y 2.750.000, y agenda separada.

## 23) Revision completa de porcentajes y pendientes de nomina

- Los encabezados de la tabla muestran las tasas configuradas del periodo: salud y pension empresa, cesantias, intereses presupuestales, prima, vacaciones y desglose caja/SENA/ICBF. Capacitacion mantiene 1 % del basico y ARL su entrada individual.
- La tabla de cuentas muestra el porcentaje o criterio sin necesidad de desplegar la academia. El recalculo devuelve la academia actualizada para que una edicion de parametros no deje una explicacion desactualizada. El detalle por funcionario agrega tarifa aplicada, diferenciando exoneracion cero, parametro pendiente, tarifa ARL individual, solidaridad individual y escala de salud simulada.
- Revision para completar la nomina informa falta de personal, parametros anuales, comisiones, costo, neto, advertencias y cuentas sin asociar cuando tengan valores o importes pendientes. No exige cuentas para componentes calculados en cero. Esta revision es del mes consultado y recuerda completar por separado los doce meses; no declara liquidacion laboral ni PILA certificadas.
- No se alteran formulas ni valores de snapshots. Siguen pendientes de captura los datos reales del personal, exoneracion, ARL, parametros de cada anio y presupuestos de comisiones/dotacion que no hayan sido definidos. No se asignan ceros inventados para cerrar el presupuesto.
- Verificacion: `tests/payroll_rates_review_test.php` (460 comprobaciones acumuladas, incluidas 61 de porcentajes/bases, exoneraciones y academia de los 22 componentes), HTTP de copia (25) y cuadro mensual (22). Revision visual local de todos los encabezados, desglose 4 % + 2 % + 3 %, pendientes de cuentas y tarifas por funcionario. Fuentes oficiales de referencia contrastadas: orientacion SPS de VUE/UGPP, MinSalud y compilaciones del CST y Decreto 1072 de 2015.

## 24) Descuentos informativos plegables y condicion futura de salud

- Nuevo acordeon cerrado al cargar: Descuentos a los funcionarios, separado del detalle de costos. Muestra devengado, salud/pension trabajador con tarifa, solidaridad, retencion, otras deducciones, total descuentos y neto, por persona y total mensual. Consume los resultados existentes sin duplicar calculos ni costo empresarial; los conceptos pendientes y las comisiones sin presupuesto conservan su condicion parcial. Durante recalculo o rechazo de una captura se retiran los resultados anteriores para no presentar cifras desactualizadas.
- Posible reforma tributaria permanece como condicion preparada dentro de Tasas y dotacion: rangos en SMMLV, tarifas, modo marginal/total, vigencia y soporte documental. No se precargan ni activan como ley las propuestas. Se agrega explicacion en pantalla y enlace al expediente oficial del Proyecto 477/2026 Camara - 328/2026 Senado, contrastado el 3 de diciembre de 2026. Los cambios al descuento del trabajador no modifican por si solos el aporte patronal.
- Verificacion: 475 comprobaciones acumuladas de motor (`tests/payroll_worker_discounts_test.php`), incluidas sumatoria de descuentos/neto y aislamiento del costo, escala desactivada, vigencia y valores pendientes; 27 HTTP incluidas presencia de tablas y acordeon cerrado. Revision visual local con dos funcionarios ficticios: descuentos 224.000 y 220.000, total 444.000 y neto total 5.706.000, apertura y cierre del acordeon. No se alteraron nominas reales para probar.

## 25) Diagnostico de periodo vacio, enero real e IPC

- El 3 de diciembre de 2026 se comprobo en produccion que enero de 2027 mostraba la version vacia de prueba (1), mientras octubre contenia 14 funcionarios en version 4. Tras instruccion explicita del usuario se copio solamente octubre a enero, incluyendo los datos del origen, conservando octubre e historial. El servidor confirmo el destino 1 y la lectura posterior de enero recupero 14 funcionarios en version 5. No se asignaron tarifas ARL, IPC ni comisiones inventadas: el usuario indico revisar ARL despues.
- Un periodo sin personal oculta la tabla con totales cero y muestra un aviso fuera del desplazamiento horizontal, con enlaces a los meses del mismo anio que si tienen personal guardado. El encabezado identifica mes/anio consultados. Cada fila detalla faltantes concretos de salario/aumento, ARL, exoneracion, solidaridad, dotacion y comision.
- Parametros compatibles del snapshot: previous_minimum e ipc_pct, ambos opcionales. Al definir IPC, el motor lo usa en lugar del aumento individual para personas en modalidad base + aumento cuya base coincide al centavo con el minimo del anio anterior. Asignaciones directas y otros salarios conservan sus valores/porcentajes. IPC vacio mantiene los aumentos guardados y cero es un valor explicito. Se conserva el porcentaje individual original para poder retirar la regla IPC.
- Para proyectar 2027, la referencia inicial del minimo de 2026 es 1.750.905, segun Decreto 159 de 2026. No se inventa un IPC oficial ni el minimo de anios futuros. La referencia es editable para reutilizar otros anios. Es criterio presupuestal solicitado por la empresa: no sustituye el minimo legal del anio proyectado; se mantiene la advertencia de asignacion inferior.
- La fila muestra IPC automatico y bloquea el porcentaje individual mientras aplica la regla. Todo se recalcula con el mismo salario proyectado: aportes, prestaciones, descuentos y capacitacion. La copia conserva parametros/base sin capitalizar el aumento. La validacion del origen de copia usa la misma adaptacion vigente de la pantalla para evitar falsos cambios al incorporar referencias opcionales.
- Verificacion: 498 comprobaciones acumuladas en `tests/payroll_ipc_test.php`; 31 HTTP de copia/rutas/IPC y 22 del cuadro mensual; 158 de MySQL temporal. Prueba visual local de IPC 6 % con referencia ficticia 2.000.000: fila 2.120.000, guardado version 224 y recarga conservando resultado. Esta prueba local no altero parametros de produccion.

## 26) Analisis por cuenta y aportes patronales

- Todas las cuentas de detalle de ingresos, costos/gastos y financieros incluyen enlace Analizar cuenta y observaciones y estado de analisis guardado. La ficha es por area financiera, cuenta y anio. Registra fundamento, observaciones libres y renglones con nombre/accionista/tercero, concepto/soporte, valor mensual del anio anterior, porcentaje de incremento y meses seleccionados. Calcula mes y total anual; para conceptos nuevos se admite referencia con incremento cero. Permite cero anual explicito con fundamento.
- Nuevo BudgetAccountAnalysisRepository conserva snapshots en finanzas_presupuesto_analisis_cuenta. Las lecturas no crean tabla. El primer guardado explicito la crea; utiliza CSRF, area forzada, catalogo de detalle, version esperada y bloqueo por area/anio/cuenta. Historial de consulta; no se borran versiones. La matriz consume solo la ultima version por cuenta, sin duplicar agrupadores.
- Las cuentas asociadas a nomina reciben analisis documental sin importes manuales. Si una cuenta manual pasa a recibir nomina, la matriz excluye el aporte manual y advierte la colision. Un catalogo retirado o agrupador no incorpora importes de analisis a subtotales. No se crean accionistas, obligaciones ni valores reales a partir del ejemplo de junta del usuario.
- El usuario confirmo que la empresa esta exonerada. La pantalla agrega aplicar exoneracion a la planta del mes, con comprobacion individual del umbral de menos de 10 SMMLV; no exonera ARL, caja, pension ni salud del trabajador. Un segundo control permite completar solo tarifas ARL vacias con una referencia expresamente diligenciada, conservando tarifas existentes. La exoneracion y las ARL se guardan en la version mensual habitual, sin modificar historiales.
- Verificacion: 520 comprobaciones acumuladas incluyendo motor/matriz y guardado real MySQL de analisis, conflicto, historial y aislamiento por anio. 15 verificaciones HTTP de analisis, CSRF, alcance, duplicacion de nomina e historial; 31 de nomina/copia y 22 del cuadro mensual. Revision visual local de ficha 51100505 con datos ficticios: 3.000.000 mas 10 % produce 3.300.000 mensual y 39.600.000 anual, con fundamento y observaciones. El ejemplo no se guardo en produccion. Se ajusto la prueba HTTP mensual para usar el salario proyectado vigente, incluyendo el IPC configurado en el fixture, en lugar de una cifra fija.
- Produccion: tras la confirmacion del usuario se aplico exoneracion a enero de 2027 y se guardo version 6. La recarga recupero los 14 funcionarios y verifico importes calculados de salud empresa, SENA e ICBF en cero; caja conserva importe. Las tarifas ARL vacias permanecen sin asignar, pues no se proporciono referencia. La cuenta real 51100505 JUNTA DIRECTIVA abrio correctamente su ficha publicada con fundamento, observaciones y guardado; no se registraron accionistas ni honorarios supuestos.

## 27) Componentes presupuestales por pestanas y metodos del Excel

- Se reviso en modo lectura el archivo variables de presupuestos skc.xlsx: Hoja1, A1:W259, 574 formulas. Se identificaron referencias externas y diferencias entre totales mensuales/anuales, anualizaciones que omiten incrementos, division por cero y bases inconsistentes en la nomina historica. No se modifico el archivo ni se importaron sus cifras historicas como presupuesto futuro.
- Variables del presupuesto separa Componentes y Resumen de cuentas. Componentes permite buscar cuenta por codigo/nombre y desarrollar una ficha por cuenta, con conceptos plegables, fundamento, soporte, variable opcional y observaciones tanto generales como por concepto. Resumen conserva los doce meses, totales y estado de cobertura; excluye la ficha de captura.
- Se incorporan mensual con incremento desde mes elegido, valor anual distribuido, cantidad por tarifa mensual/anual, porcentaje de base mensual/anual y depreciacion por costo menos acumulada/residual y vida restante. Participacion permite distribuir la parte propia. La periodicidad de pago es informativa y no vuelve a multiplicar el gasto causado. La depreciacion tiene convencion mensual y nunca supera el saldo propio; no se fijan vidas legales ni se incluyen terrenos automaticamente.
- Los porcentajes pueden usar una base diligenciada o una cuenta de ingresos de detalle/todos los ingresos del mismo anio. Los ingresos se resuelven antes de gastos; se rechaza el calculo circular de ingresos contra ingresos. Una base sin alimentar sigue pendiente; cero explicito permanece cero. Los vinculos usan el presupuesto vigente de ingresos, incluso al consultar criterios historicos.
- Calculo previo por HTTP, sin escribir versiones, con validacion y CSRF. Guardado conserva version esperada e historial. Distribucion anual en centavos reconcilia el total; cantidades desbordadas se rechazan antes de conversion. Los planes mensuales anteriores siguen compatibles. Nomina mantiene prioridad y las cuentas vinculadas solo admiten analisis documental, sin duplicar costos.
- Verificacion: 550 comprobaciones acumuladas de motor/matriz y persistencia MySQL temporal; 12 HTTP nuevas de pestanas, metodos, borradores, redondeo y guardado; 15 HTTP de analisis, 31 de copia y 22 del cuadro mensual. Revision en Chrome local: anual 480.000 produce doce meses de 40.000, guarda y recupera version 15 y ambas observaciones; Resumen refleja el mismo total. Los ejemplos se limitaron a la base temporal local.

## 28) Navegacion de nomina y salida al presupuesto anual

- Nomina se divide en cuatro apartados: mes, comisiones/dotacion, copia y configuracion/detalle. La navegacion permanece visible al desplazarse e incluye Resumen anual; el encabezado agrega acceso directo al resumen del anio y contexto consultados. Cambiar de apartado conserva los borradores y las protecciones de cambios sin guardar. Los campos invalidos abren su apartado y acordeon antes de recibir el foco.
- La propuesta de copia abre directamente el apartado correspondiente y avisa en amarillo que falta confirmar. La seleccion de meses queda plegada para presentar la revision y el boton final; incluye cancelar/volver. Solo una confirmacion efectiva informa Copia confirmada y guardada y ofrece Revisar presupuesto anual. Se muestra cuantos meses tienen funcionarios guardados, sin equiparar ese indicador con presupuesto completo: deben revisarse importes y pendientes.
- IPC y revision del mes quedan plegados; configuracion, academia, descuentos e historial siguen disponibles en su apartado. No se alteraron formulas, datos reales ni condiciones de confirmacion de la copia.
- Verificacion: 36 comprobaciones HTTP de copia/controlador/confirmacion/resumen y 22 del cuadro mensual. Chrome local: alternancia de pestanas, propuesta visible sin tabla de personal, copia de tres meses ficticios, contador 12/12 y enlace funcional al resumen anual. Las pruebas de guardado usaron exclusivamente la base temporal.

## 29) ARL guardadas frente a propuesta rechazada de otro equipo

- Revision en produccion del 3 de diciembre de 2026: la pestana del usuario conservaba una propuesta POST antigua rechazada al revisar copia, con ARL vacias y resultados Por calcular. Una consulta GET nueva de enero de 2027 recupero version 8 con 14 ARL diligenciadas para 14 funcionarios. Se confirmo la persistencia sin guardar ni modificar datos reales. El usuario confirmo que el analista trabajo en enero.
- Se muestra el ultimo guardado consultado del servidor con periodo, version, fecha del servidor y cobertura de ARL. Las propuestas rechazadas avisan que sus campos visibles no estan guardados y que recargar puede reenviar el mismo POST. Cargar ultima nomina guardada realiza una navegacion GET nueva conservando contexto; el borrador sigue protegido por el aviso de salida y el control de version esperada existente.
- Verificacion: 39 comprobaciones HTTP, incluida propuesta ARL obsoleta rechazada, conservacion del borrador, recuperacion por GET y comprobacion de que el guardado del analista no fue sobrescrito.

## 30) Recarga normal entre equipos y cuentas pendientes en color

- Toda respuesta HTML de recalculo, revision de copia o error de nomina redirige con 303 a GET. El resultado transitorio se conserva por sesion, area, anio y mes durante una sola lectura; F5 vuelve a consultar la ultima version sin reenviar formularios. La URL se limpia automaticamente y no exige enlaces especiales. El regreso desde cache de navegacion consulta otra vez si no hay cambios sin guardar. Las lecturas usan no-store/no-cache.
- Un conflicto con una version mas reciente muestra inmediatamente los valores vigentes del equipo, con calculos, y conserva la propuesta anterior aparte en un acordeon de comparacion y descarga completa. No se sobreescribe la version reciente. Tambien se comprueba si hubo un guardado entre el POST y su GET para retirar revisiones de copia obsoletas. Otros errores de validacion mantienen su propuesta editable. No se confirma una copia ni se guarda al actualizar.
- Resumen de cuentas marca codigo y nombre en rojo cuando el anio no tiene ninguna fuente; amarillo si faltan meses o componentes; etiqueta Presupuestada cuando esta completo. Las celdas faltantes tambien tienen fondo rojo/amarillo. Cero explicito guardado se considera presupuestado. Hay leyenda y etiquetas textuales. Las advertencias repetidas de cuentas quedan plegadas para despejar el resumen.
- Verificacion: 14 comprobaciones HTTP con dos sesiones independientes, guardado en una/recarga normal en otra, conflicto, aislamiento de propuestas, F5 y guardado concurrente durante revision; 39 de copia y 22 del cuadro mensual; 10 de estados visuales incluyendo cero. Revision visual en Chrome local confirmo cuenta Junta Directiva sin fuente en rojo y comisiones/dotacion incompletas en amarillo. Sin modificaciones de datos reales para probar.
- Produccion: se verifico la publicacion de los colores (71 cuentas sin presupuestar y 13 incompletas en costos/gastos) y enero version 9 con 14 ARL. Recarga normal de la URL habitual conservo las catorce tasas. Se probo Recalcular sin guardar, sin modificar el guardado. No se pudo observar el segundo equipo fisico: el usuario indico que no podia revisarlo en ese momento. La validacion de dos sesiones independientes se realizo en la instancia temporal.

## 31) Academia de metodos y modelo para honorarios de junta

- Preferencia expresa del usuario: toda nueva opcion, base o metodo presupuestal debe incluir academia dentro del aplicativo con definicion, alcance, formula, campos, ejemplo y, cuando aplique, fundamento normativo explicado. Las referencias externas son complementarias, no sustituyen la explicacion interna. Las observaciones generales y por concepto siguen disponibles.
- BudgetAccountAcademy documenta los siete metodos del motor y reglas comunes: mes/anio, cantidades, incremento, participacion, seleccion de meses, vinculacion a ingresos, vacio/cero, periodicidad informativa y diferencia entre recalculo y guardado. Cada fila muestra la academia del metodo seleccionado; el catalogo completo queda plegado en la ficha de cuenta.
- La cuenta 51100505 o nombre Junta Directiva incorpora academia especifica: organo competente, existencia estatutaria de junta en SAS, nombramientos, acta, conflicto de intereses y soportes tributarios. Se explican Codigo de Comercio 187.4 y 189, Ley 1258 articulos 17/25/45, Ley 222 articulos 21/23, Estatuto Tributario 107/771-2 y Oficio Supersociedades 220-174057 de 2014. No se inventan tarifas legales ni se confunden accionistas con miembros de junta. Fuentes oficiales SENA, JEP/Jurinfo, DIAN y Supersociedades contrastadas el 3 de diciembre de 2026.
- Modelo completo de acta de asamblea presencial, con campos para convocatoria, asistentes, quorum, aprobacion, conflictos, beneficiarios, esquema mensual/por sesion, vigencia, votacion, control presupuestal, observaciones y firmas. Se identifica como borrador y permite copiar o descargar texto; no crea decisiones, valores o beneficiarios reales. Requiere adaptacion para accionista unico, otras formas sociales o modalidades de reunion. Los ejemplos son educativos, sin guardar importes en produccion.
- Verificacion: 53 comprobaciones de cobertura de academia y ejemplos contra el motor; 16 HTTP de ficha, modelo, metodos, guardado y aislamiento respecto de sueldos. PHP y JavaScript sin errores de sintaxis.

## 32) Acceso contextual a nomina y comienzo de asesoria juridica

- En una cuenta seleccionada, Abrir nomina solo aparece si esa cuenta esta vinculada a componentes de nomina guardados del anio. Desaparece en Junta Directiva, Asesoria Juridica y otras cuentas ajenas. La entrada general sin cuenta mantiene el acceso para comenzar la nomina de un anio nuevo. No se cambia el motor ni los importes.
- El usuario indico trabajar las cuentas rojas una por una con fundamento, academia, metodo y observaciones. Para 51102505 Asesoria Juridica respondio Todavia por definir. Se agrega academia especifica con alcance externo, datos pendientes, guia de fundamento y seleccion del metodo segun honorario mensual, proceso/actividad o importe anual. Los campos reales y el presupuesto quedan sin guardar ni asignar ceros ficticios.
- Fuentes explicadas en pantalla: Codigo Civil 1602/1603, Ley 1123 de 2007 articulo 28.8 y Estatuto Tributario 107/771-2, contrastadas en fuentes oficiales el 3 de diciembre de 2026. Se reviso la referencia historica del Excel (Hoja1, B46:I49) solo para contexto: su descripcion de asesoria externa y formula mensual no se importaron como valores futuros.
- Verificacion: 54 comprobaciones de academia/motor y 19 HTTP de metodos, acceso contextual, nueva anualidad, modelo y guardado. El usuario indico expresamente verificar despliegues desde el aplicativo publico y no ingresar ni solicitar acceso al panel de Hostinger.

## 33) Asesoria contable y guias por componente con referencia real anterior

- BudgetAccountGuidance incorpora academia propia para 51103005 Asesoria Contable y guias por familias PUC para los componentes de ingresos, costos, gastos y financieros. Cada ficha explica alcance, soportes, metodo recomendado, controles y observaciones. La denominacion especifica de asesoria contable, juridica, junta, capacitacion y comisiones prevalece sobre la familia; el catalogo de la empresa y sus soportes deben confirmar la clasificacion. No se asignan tarifas ni contratos automaticamente.
- Asesoria contable explica Ley 43 de 1990, articulos 2 (actividades contables), 37 (etica e independencia) y 46 (honorarios mediante acuerdo previo escrito). Fuente oficial Cancilleria contrastada el 3 de diciembre de 2026. Ejemplos mensuales con reajuste y trabajos adicionales, separacion de nomina/revisoria/software. El modelo de fundamento solo se copia a peticion si el campo esta vacio; no reemplaza contenido ni guarda sin revision. Observaciones generales y por concepto se conservan.
- El Excel de variables, Hoja1 B50:H55, orienta la estructura proveedor/base/incremento. Sus valores historicos no se importan al presupuesto. Las formulas H51:H54 conservan la base sin incremento, mientras G51:G54 la ajustan; el aplicativo suma los meses ajustados. Ejemplo de regresion con sus cuatro bases e incremento 5,1 %: anual 48.674.752,80, sin modificar el archivo original.
- BudgetPreviousActualService muestra resultados reales del anio inmediatamente anterior en la ficha seleccionada. Reutiliza IndicatorPeriodSourceRepository (solo lectura) con area, perfil, cuenta exacta, resultados no nulos, exclusiones de ausencias y jerarquia. No usa presupuesto como real ni tablas acumuladas como movimientos. Doce meses conocidos permiten total anual; menos meses muestran suma parcial y cobertura, sin extrapolar ni convertir ausencia en cero. La consulta es actual, incluso al visualizar versiones historicas: registrar fecha, cobertura y referencia utilizada en fundamento/observaciones si debe quedar trazabilidad documental.
- Verificacion: 58 comprobaciones de academia y ejemplos contra motor, 6 de cobertura/ausencia/cero/reversos, 4 contra fuente SQL en base local aislada (incluye correccion posterior a ausencia), 19 HTTP de metodos y guardado, 10 de colores de cuentas. Revision de interfaz del modelo de fundamento, conservacion de contenido y ausencia de resultados. Sin cambios a valores reales de nomina o presupuesto en produccion.

## 34) Academia completa antes de asignar valores

- El usuario aclaro que solicita documentar TODAS las cuentas, sin asignar importes todavia. Se contrasto el catalogo activo en la aplicacion publica: 110 auxiliares de detalle (21 ingresos, 84 costos/gastos, 5 financieros). BudgetAccountSpecificGuidance incorpora alcance, soporte, metodo, formula y controles por concepto; las cuentas de nomina reutilizan PayrollComponentAcademy y PayrollLegalAcademy con tasas, articulos explicados y ejemplos existentes. Las guias de junta, juridica y contable mantienen sus fundamentos especificos.
- Cada cuenta tiene fundamento propuesto redactado con su alcance y criterio, y orientacion de observaciones propia. Se advierten posibles duplicidades en administracion, lonja, pasajes, intereses de cesantias, depreciacion de vehiculos y programas/licencias; el auxiliar de adecuacion de agencia se trata por su proyecto y no como transporte. La publicidad marcada NO UTILIZAR requiere revision, sin alterar catalogo o saldos.
- Nueva pestaña Academia de todas las cuentas (vista=academia), con filtro por grupo, busqueda sin acentos y paginacion de diez fichas. Cada ficha incluye referencia real del anio anterior con cobertura y meses, y enlace a los campos editables de analisis. Una sola lectura canonica por consulta; ausencias y ceros conservan su significado. Las nuevas cuentas futuras reciben guia de familia identificada como tal, sin aparentar revision especifica.
- La academia es documental: no guarda contratos ni aprobaciones, no crea versiones de presupuesto, no cambia importes, comentarios o mapeos existentes y no elimina el color de cuentas sin presupuestar. Posteriormente el analista completara referencias, soportes, condiciones y valores en la ficha.
- Verificacion: cobertura y renderizado de los 110 auxiliares, excepciones y duplicidades, formulas/academia existentes, resultado real parcial, colores y 19 comprobaciones HTTP de metodos/guardado. Revision local de paginacion, busqueda y expansion de academia de ARL. Publicacion por commit/push a main y comprobacion en aplicacion publica, sin entrar a Hostinger.

## 35) Guardar cuenta y confirmacion visible

- Boton Guardar cuenta al inicio y al final de cada ficha editable, sobre el mismo formulario y guardado versionado existente. Tras INSERT y redireccion GET, se muestra Presupuesto guardado con cuenta, anio y version confirmada al leer el servidor, y enlace al resumen. En cuentas de nomina aclara que esta ficha guarda fundamento/observaciones y los importes se guardan desde nomina.
- Una propuesta nueva oculta la confirmacion anterior y avisa cambios sin guardar. Durante envio los botones indican Guardando cuenta y se deshabilitan contra dobles pulsaciones. Ante validacion o conflicto, No se guardo la cuenta conserva la propuesta y nunca muestra confirmacion antigua por conservar un parametro en la URL. Historial de solo consulta no ofrece guardar ni confirma una version antigua.
- Verificacion: 24 comprobaciones HTTP incluyendo lectura tras guardado, recarga sin nueva version, valores/observaciones persistidos y rechazo sin falso exito ni alteracion de version. Prueba de interfaz en base aislada: boton superior, mensaje confirmado, F5 conserva datos/version y editar vuelve a cambios pendientes. No se guardaron importes de prueba en produccion.

## 36) Valores monetarios, desglose anual y siguiente cuenta

- El usuario confirma que la referencia de junta es 300 millones (no 30). Metodo anual con incremento 1 %: aumento 3 millones, anual 303 millones, participacion 100 % y doce meses seleccionados: 25.250.000 por mes. La periodicidad trimestral sigue informativa; no altera los meses seleccionados. Un trimestre de tres meses suma 75.750.000. Se explico esa distincion y se mantiene la distribucion existente.
- Campos monetarios muestran formato es-CO con miles y hasta dos decimales; aceptan importe sin separadores o formato colombiano, conservando numeros canonicos en payload. Validan formato, no negatividad y limite antes de enviar. Las tasas, cantidades y porcentajes conservan sus unidades. Cada concepto anual muestra referencia, incremento monetario, total ajustado, participacion y numero de meses, y explica el efecto de la periodicidad.
- Opcion marcada Despues de guardar abrir siguiente cuenta pendiente: BudgetAccountNavigation prioriza cuentas sin fuente y luego parciales del mismo grupo, excluyendo agrupadoras, cuenta actual y mapeos de nomina. Solo se avanza despues del guardado exitoso. En destino se verifica la version de origen contra repositorio y recibo de sesion antes de confirmar cuenta anterior; se ofrecen enlaces para revisarla y consultar resumen. Desmarcar permite permanecer; si no hay otra pendiente, se permanece.
- Verificacion: 28 comprobaciones HTTP de calculo, guardado, redireccion, persistencia, errores y siguiente cuenta; 58 de academia/formulas. Interfaz local con referencia 300.000.000, incremento 1 %, trimestral: guardado, cambio de cuenta, retorno, F5, observaciones y resumen anual coinciden en doce importes de 25.250.000 y total 303.000.000. La comprobacion real en produccion usa los datos confirmados por el usuario y documenta su criterio en observaciones.

## 37) Validacion integral de distribucion y periodicidades

- Se validaron los siete metodos con cinco calendarios de meses y las cinco periodicidades informativas (mensual, trimestral, semestral, anual y otra): 175 combinaciones. Se contrastan importes con referencias independientes, cuotas fuera de calendario en cero, suma de meses/total, participacion, incremento por vigencia, centavos, inicio/vida/saldo de depreciacion y bases vinculadas con ausencias o ceros explicitos. No se cambio el motor de importes: las pruebas no detectaron diferencias de distribucion.
- La matriz se verifica para los 110 auxiliares del catalogo por las cinco periodicidades mediante planes sinteticos aislados del presupuesto real. Esto valida el motor manual compartido; las cuentas realmente vinculadas a nomina conservan su fuente propia. Se mantiene la regresion de nomina y de sus mapeos.
- Nuevo tests/budget_distribution_http_test.mjs ejecuta 35 guardados/relecturas/resumen anual en base local aislada (siete metodos por cinco periodicidades, con meses elegidos explicitamente). Conserva cantidades, metodos, meses, periodicidad, comentarios generales e individuales, y version al refrescar. No carga escenarios de prueba en produccion.
- Se amplio la explicacion visible junto al resultado para todos los metodos: periodicidad informativa, meses elegidos, total, distribucion anual frente a cuotas mensuales y limites de depreciacion. La periodicidad no genera por si sola un cronograma de pagos ni modifica los meses. Los totales anuales se distribuyen entre meses elegidos; quitar meses en metodos mensuales reduce el total, y en depreciacion no redistribuye cuotas excluidas.
- Resultados: suite integral de distribucion aprobada, 35 guardados HTTP aprobados y regresion previa de 545 comprobaciones de nomina/matriz/metodos aprobada. Catalogo de prueba compartido en tests/fixtures/budget_catalog_codes.php. Verificacion de interfaz local del cambio de Otra a Semestral conservando los meses elegidos.

## 38) Replica real de los doce meses de nomina y cobertura visible

- Captura del usuario mostro meses vacios en cuentas de nomina. La inspeccion real confirmo enero 2027 version 9 y octubre version 4; los otros diez meses no tenian guardados. La validacion previa de metodos manuales no implicaba que la nomina hubiera sido replicada en produccion.
- Se completo el flujo de revision y confirmacion de copia desde enero version 9 a febrero, marzo, abril, mayo, junio, julio, agosto, septiembre, noviembre y diciembre: versiones 10 a 19. Luego el usuario autorizo expresamente actualizar tambien octubre con la base de enero; se confirmo una nueva revision, version 20, conservando el historial anterior. Se copio la base recurrente con novedades reiniciadas por el comportamiento existente; parametros, ARL, aumentos y exoneracion individuales se conservan.
- Verificacion real tras recargar: 12/12 meses con funcionarios. Sueldos 51050605: 40.316.805,10 por cada mes, total 483.801.661,20. Auxilio 51052701: 3.025.000 cada mes, total 36.300.000. Octubre version 20 tiene ARL 14/14 con la misma secuencia de enero (4,35; 0,522; 0,522; 0,522; 0,522; 0,522; 0,522; 6,96; 4,35; 0,522; 0,522; 4,35; 4,35; 0,522). No se asignaron comisiones ni precios de dotacion no proporcionados; esos componentes pueden seguir parciales aunque todos los meses esten guardados.
- Nuevo aviso de cobertura de nomina en el resumen de costos/gastos: numero de meses con funcionarios, nombres faltantes, versiones por mes y acceso directo a workspace=copy. No cuenta una version vacia como mes con funcionarios ni confunde cobertura con completitud del calculo. La academia y los metodos manuales no se modifican. Prueba de siete casos de cobertura, vacios y aislamiento por grupo aprobada; vistas PHP sin errores de sintaxis.

## 39) Edicion y eliminacion visibles de conceptos

- Cada concepto manual editable muestra Editar concepto y Eliminar concepto en su encabezado, incluso estando cerrado. Editar abre los campos; Guardar cuenta conserva la revision y actualiza la matriz. La eliminacion se confirma dentro de la propuesta y permite Deshacer eliminacion antes de guardar; no borra revisiones del historial.
- Si se elimina el unico concepto, el aviso y el boton explican que guardar dejara cero en los doce meses. Esa confirmacion activa el cero explicito existente (no_budget), evitando propuestas vacias imposibles de guardar. Agregar concepto sigue disponible y desactiva ese estado al comenzar un concepto nuevo. Las versiones historicas muestran un aviso y enlace Editar version vigente, sin permitir modificar el pasado. Las cuentas vinculadas a nomina mantienen su origen propio.
- Verificacion: 12 comprobaciones HTTP de creacion de dos conceptos, edicion, eliminacion parcial y final, comentarios, historial y resumen anual. Prueba de interfaz en base aislada: botones visibles con tarjetas cerradas, edicion 1000 a 1500, total actualizado a 42.000, eliminar/deshacer, confirmar ultimo concepto y recarga con doce ceros guardados. Ningun concepto real de produccion se edito ni elimino durante las pruebas.

## 40) Facturacion 13802001 · primera etapa de pronosticos sin estacionalidad

- El usuario autoriza crear el modulo y difiere expresamente la estacionalidad. Nueva ruta /finanzas/presupuesto-gestion/variables/ingresos/facturacion, accesible desde Presupuestos de Ingresos. Anio base seleccionable (2026 por defecto), cuatro anios de historicos mensuales (2023 a 2026 en ese caso) y proyeccion del siguiente anio. Se trata de facturacion mensual de actividad: no se lee el saldo contable de cartera 13802001 como ingreso ni se insertan proyecciones en cuentas 4 automaticamente. Su vinculacion futura al presupuesto de ingresos debe definirse expresamente.
- Cuatro pestanas: historicos por anio, pronosticos/seleccion, academia e historial. Valores COP con formato, tipo real/estimado y observaciones por mes; fuente/fundamento y observaciones generales. Noviembre puede ingresarse manualmente; diciembre vacio se estima desde noviembre con metodo elegido, manteniendose como cierre calculado en el resultado y sin convertirse en historico real. Si noviembre falta, no se salta ese hueco. Un diciembre ingresado real o estimado sustituye el calculado.
- Carga manual o CSV UTF-8 de hasta 1 MB, plantilla con columnas anio;mes;valor;tipo;observaciones, vista previa con cambios antes de aplicar a la propuesta, y guardado explicito posterior. Duplicados, meses fuera de ventana y formatos invalidos se rechazan. Reemplazar valores existentes requiere opcion expresa. No hay carga automatica desde auditorias o balances de significado distinto. Los datos de prueba se mantuvieron en base local; el modulo publicado comienza sin historicos de facturacion inventados.
- BillingForecastService implementa ultimo valor, media de muestra continua, media fija de ultimos tres meses, deriva, tendencia lineal por minimos cuadrados, suavizamiento simple con alfa declarado y crecimiento del analista. No hay indices por mes, modelos estacionales ni repeticion del mismo mes del anio anterior. Crecimiento del analista: total completo del anio base x (1+porcentaje/100), distribuido uniformemente en doce meses, con ajuste de centavos en diciembre.
- Validacion retrospectiva de un paso: cada mes real usa exclusivamente meses reales anteriores consecutivos, minimo doce para comparar todos los candidatos en las mismas fechas. Se muestran las ultimas doce pruebas elegibles, RMSE en COP, MAE en COP y WAPE (no definido si su base es cero). Se recomienda menor RMSE estadistico solo con al menos seis pruebas. Estimaciones y huecos interrumpen muestras reales. El parametro actual del analista se muestra como escenario retrospectivo y queda fuera de la recomendacion automatica. Es error mensual retrospectivo, no precision garantizada del presupuesto anual; sin intervalos de confianza.
- Academia con definicion, bases, formulas, ejemplos y limites para cada metodo, efecto de alfa, crecimiento, cierre y datos faltantes. Fuentes primarias de los autores Hyndman/Athanasopoulos consultadas el 3 de diciembre de 2026: https://otexts.com/fpp3/toolbox.html y https://otexts.com/fpp3/exponential-smoothing.html. Los pronosticos negativos se acotan a cero y se explica; los ajustes historicos negativos se conservan con observacion justificativa.
- BillingForecastRepository guarda versiones en finanzas_facturacion_pronosticos por area, cuenta y anio base, con parametros/datos y resultado congelado. Guardar historicos y supuestos crea trabajo; Guardar presupuesto seleccionado requiere doce importes calculados y fundamento, y conserva por separado la ultima seleccion adoptada. Bloqueo por ambito y version esperada evitan sobreescrituras concurrentes; CSRF y destino financiero verificados. Historicos solo lectura, recalculo y previsualizacion no escriben datos.
- Verificacion: 42 comprobaciones independientes de formulas, cierre, crecimiento, ausencia/cero, estimados, errores sin fuga temporal, minima muestra y CSV; 21 HTTP de calculo, importacion sin reemplazo implicito, guardado/adopcion, recarga, historia, conflicto, CSRF y anios aislados. Pruebas de interfaz local con datos sinteticos de 2055 y noviembre de 2026: seleccion adoptada persiste, crecimiento 12 % se aplica una vez y recarga mantiene comentarios; recalculo en vivo verificado. Pruebas HTTP anteriores de presupuesto y cobertura de nomina aprobadas. Publicacion por commit/push a main, sin ingresar al panel de Hostinger.

### Fuente histórica 1380 / 13802001 en pronósticos

Una propuesta nueva de facturación consulta los resultados mensuales existentes mediante IndicatorPeriodSourceRepository (misma fuente contable de análisis), exclusivamente para 13802001 y el área financiera. Conserva cero registrado, omite NULL y ausencias vigentes, y no suma padres ni otras subcuentas. El botón de traer meses faltantes completa solamente vacíos y bloquea mezclar facturación manual con saldos. Importar o consultar no guarda: Guardar históricos y supuestos crea una versión con valores, origen por mes y fundamento.

La propuesta importada declara basis=balance: muestra cierre de diciembre en vez de sumar saldos como facturación anual. Crecimiento del analista aplica una vez al cierre base y mantiene el escenario de saldo mensual; academia específica. Propuestas manuales anteriores conservan basis=billing y cálculo anual existente. No modifica históricos contables ni presupuestos adoptados.

Validación: billing_account_history_test.php (opcional CARTERA_TEST_DB_CONFIG aislada para fuente SQL y persistencia), billing_forecast_test.php y billing_forecast_http_test.mjs.

La fuente BillingAccountHistoryRepository añade cierres de finanzas_balance_detalle (MVC o legacy, sin duplicados legacy), solo en diciembre de años anteriores y sin pisar dato mensual. Respeta corte MAX(mes) de reemplazos confirmados para dejar pendientes ceros posteriores al corte; no convierte un cierre anual en doce datos mensuales.

### Históricos operativos de facturación mensual para pronósticos

BillingMonthlyHistoryRepository utiliza IndicadoresFinancierosRepository::monthlyCollectionBase, la fuente existente de Valor facturado en el mes, tomando exclusivamente facturacion_arrendatarios_resultado con presencia confirmada en el área financiera. Consulta los cuatro años completos; conserva ceros registrados, ausencias y procedencia por mes. Evita sumar presupuesto, saldo de cartera, total alternativo y nuevos negocios; la consulta canónica prioriza fila general sobre funcionarios y última revisión por indicador/funcionario.

Una propuesta nueva se precarga con esta serie de facturación, sin saldos contables. El botón Traer facturación mensual de los cuatro años prepara una vista previa: en propuestas billing completa solo vacíos; al cambiar desde balance reconstruye la propuesta con datos de facturación, conservando la versión anterior de saldos en el historial. Aplicar todavía no guarda. Guardar históricos y supuestos persiste la nueva versión, con protección de concurrencia. Se conserva la consulta de saldos como referencia separada en acordeón. La academia describe fuente, prioridades, exclusiones y alcance.

Validación: billing_monthly_history_test.php (fórmulas/cobertura y migración; con CARTERA_TEST_DB_CONFIG, fuente SQL aislada), billing_forecast_test.php y billing_forecast_http_test.mjs (consulta sin escritura y guardado persistente).

### Crecimiento interanual, pronóstico y metas comerciales

El cálculo de facturación devuelve por método el crecimiento implícito respecto del año base completo y la diferencia anual en COP. La vista de pronósticos compara totales históricos completos y señala meses estimados; no calcula porcentajes sobre años incompletos ni bases no positivas. Incluye escenarios 25 %, 30 % y porcentaje del analista, con total anual, promedio mensual y diferencia en pesos y puntos porcentuales frente a tendencia. Las metas se aplican al año base, sin recargar el porcentaje sobre el pronóstico. Los botones comparan metas sin cambiar el método seleccionado. Para adoptar una meta se elige analyst y se guarda la selección.

La academia distingue pronóstico validado y objetivo comercial, alcance nominal de facturación y ausencia de estacionalidad. Noviembre ingresado activa diciembre estimado y luego doce meses del año siguiente con los métodos configurados. Recalcular no guarda; cada versión conserva parámetros, observaciones y resultados. GET de la versión vigente recalcula métricas actuales sin escribir; las versiones históricas conservan su cálculo guardado.

Validación: tests/billing_growth_test.php (13 comprobaciones de cierre automático, año base, metas, brecha y casos sin base), pruebas de facturación HTTP y fórmulas existentes.

### Comparación de cada modelo con la meta vigente

Cada método devuelve gap_to_analyst = meta anual del analista − total anual del método, y gap_to_analyst_pp = porcentaje del analista − crecimiento implícito del método. Positivo indica esfuerzo adicional para alcanzar la meta; no se confunde con RMSE. La tabla muestra ambos valores y el porcentaje vigente en la cabecera. El cálculo identifica cuántos meses base son reales/estimados y si el cierre es provisional o contiene doce meses reales.

Al traer históricos, se propone reemplazar estimaciones por reales cargados; nunca se pisan reales existentes. Un cero del año base marcado como pendiente, o frente a un valor estimado, exige confirmación manual y no se convierte silenciosamente en cierre real. La incorporación del diciembre real actualiza la base histórica; el presupuesto futuro continúa siendo una proyección.

### Inflación y crecimiento real

BillingInflationService normaliza referencias por año (base−3 hasta base+1), con porcentaje nullable, condición assumption/observed y fuente/observaciones. No se precarga una tasa futura ni se convierte vacío a cero. La inflación debe ser mayor que −100 % y no mayor a 1.000 %. Versiones anteriores reciben referencias pendientes.

Crecimiento real = [(1 + nominal/100)/(1 + inflación/100) − 1] × 100. Se aplica la tasa del año proyectado a todos los modelos y metas, y la tasa de cada año en las comparaciones históricas. La meta nominal conserva su porcentaje; el equivalente real de la meta se muestra aun si falta la base anual completa, mientras los modelos requieren su crecimiento nominal calculable. El importe deflactado usa precios del año base. Tasas, fuentes y resultados se conservan en cada versión. RMSE y presupuestos permanecen nominales.

La academia explica IPC promedio anual frente a diciembre/diciembre, limitación del IPC como referencia general para facturación, hipótesis futura frente a dato observado, ejemplo 25 % nominal y 5 % hipotético = 19,05 % real, y diferencia entre meta nominal y real. No usa el IPC de aumentos de nómina como deflactor automático. Validación: billing_inflation_test.php y persistencia en billing_forecast_http_test.mjs.

### Participación mensual y señales de crecimiento real

BillingSeasonalityService usa años completos reales no negativos y de total positivo, del rango base−3 a base. Participación mensual = importe mes / total año; promedio simple por año produce los doce pesos. Guarda allocation_mode model/seasonal y devuelve budget_months aparte de months originales. La distribución usa restos mayores en centavos, conserva total anual y no altera RMSE/MAE/WAPE ni se presenta como modelo estacional validado. Vista separada Participación mensual muestra porcentajes por año, pesos, años excluidos y pronóstico original. Al adoptar se exigen doce importes presupuestales calculables.

BillingGrowthSignalService aplica semáforo exclusivamente al crecimiento real: >2 % verde; (0,2] amarillo; 0 rojo; negativo rojo intenso con alerta de pérdida de valor real de facturación; sin base o inflación pendiente gris. La academia distingue poder adquisitivo de facturación y valoración económica total de la empresa. Los indicadores muestran sus nombres explicados y ejemplos en la tabla, además de academia. Validación: billing_seasonality_test.php y persistencia HTTP.

### Cierre provisional con diez meses reales

close_mode=last_two habilita noviembre/diciembre faltantes; december_only conserva la regla anterior. Los dos horizontes se calculan directamente desde el último tramo continuo disponible del año base, sin comprimir fechas ni reajustar el modelo con noviembre generado. Con enero–octubre, h=1 para noviembre y h=2 para diciembre. El cálculo no rellena huecos anteriores a noviembre ni usa diciembre para estimar noviembre.

closing_estimates conserva los importes y fundamento por fecha en el resultado versionado, sin escribirlos como históricos reales. La vista distingue ambos meses y muestra diez reales + dos estimados. El año base completo provisional habilita totales, crecimiento, presupuesto mensual y metas; los errores históricos y el perfil estacional siguen usando solo reales. Cuando llega noviembre real, se recalcula únicamente diciembre; con ambos reales desaparecen las estimaciones. Inflación se mantiene por año: corregir 2026 no asigna automáticamente una tasa a 2027. Validación: billing_provisional_close_test.php y persistencia HTTP del alcance y etiquetas.

### Guardar inflación junto a sus campos

La tabla de inflación incorpora Guardar inflación y supuestos (misma versión completa y validación de concurrencia). El mensaje local distingue cambios sin guardar, guardando y confirmación leída del servidor con número de versión. return_tab permite volver a Pronósticos después del POST y de la recarga; se valida contra los cinco apartados permitidos. Se indica qué versión fue cargada incluso sin mensaje de guardado, para distinguir pestañas antiguas. Consulta y recálculo siguen sin escribir. Validación HTTP de persistencia, confirmación y pestaña de retorno.

### Fuente financiera, plantilla y reinicio de los dos últimos meses

La plantilla histórica cambia únicamente sus columnas de área a 1 / Gestión Financiera; conserva las otras 10 columnas de sus 432 filas (años 2022–2025). La descarga mensual FinancialMonthlyTemplateService entrega nueve indicadores del catálogo, período seleccionado y Gestión Financiera, con presupuesto y resultado vacíos. El importador ignora resultado vacío, conserva cero explícito y fuerza el destino financiero aunque un archivo antiguo indique otra área. Valor facturado en el mes también fija el área financiera, igual que pronósticos y cargas. El indicador Facturación Arrendatarios mantiene su nombre porque identifica el concepto, no una gestión alternativa.

BillingClosingResetRepository respalda íntegramente fuentes de ingresos de noviembre/diciembre del año y área financieros y la propuesta previa; no toca saldos, recaudos, nómina, gastos, otros años ni otras gestiones. El reinicio retira esas filas, crea una versión con ambos meses pendientes y desactiva la estimación de noviembre. Se ejecuta en transacción con el mismo bloqueo por período y control de versión que guardados. Restaurar último reinicio recupera fuente y propuesta en una nueva versión, siempre que no exista ya una nueva carga de ingresos. Se conserva así una recuperación normal en el propio módulo.

Validación: billing_financial_scope_test.php comprueba plantilla mensual, importación vacía/cero, destino financiero, alcance de reinicio, concurrencia y restauración; comparación tipada de plantilla histórica conserva importes/fechas; prueba HTTP de área financiera.

### Año base manual

close_mode=manual desactiva toda estimación automática del año base. El analista puede ir directamente a diciembre con Diligenciar diciembre, ingresar su importe en Históricos mensuales y clasificarlo real/estimado manual. Los modelos de presupuesto del año siguiente siguen funcionando cuando la referencia anual está completa. No escribe ni modifica presupuesto 2026 en las tablas fuente.


## ICA de Cartagena (diciembre de 2026)

- Ruta: `/finanzas/presupuesto-gestion/variables/costos-gastos/ica-cartagena`. Acceso desde Costos y Gastos y desde el análisis de 51150505.
- Reutiliza `BudgetAccountAnalysisRepository`: configuración `cartagena_ica` en el plan de la cuenta; no crea otra tabla ni modifica declaraciones o movimientos reales. El historial anterior se conserva.
- `CartagenaIcaService` calcula el gasto propio mensual sobre ingresos de detalle de clase 4 y lo integra en la matriz mediante `BudgetAccountAnalysisService`. No usa la referencia de facturación 13802001 ni suma anticipos como gasto. Las bases vinculadas se recalculan con el presupuesto vigente de ingresos.
- `CartagenaIcaFormService` proyecta los renglones 8–25 del formulario aportado, conserva bases exactas y aproxima al millar; avisos se separa de la autorretención de ICA más bomberil. Los vencimientos se incorporan con soporte de la vigencia, sin copiar fechas de otro año.
- Fuentes y alcance en `partials/ica_academia.php`: Decreto 0810 de 2023, Decreto 1339 de 2024 y modificación del Decreto 1630 de 2024. Clasificación y depuración pendientes mantienen el resultado parcial.
- Pruebas: `tests/cartagena_ica_test.php` y `tests/cartagena_ica_http_test.mjs` (HTTP solo contra la base aislada; `cartagena_ica_fixture.php` la prepara). No guardar datos reales de prueba en producción.
