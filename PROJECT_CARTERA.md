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
- Bootstrap 5.3.3 (CDN)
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
