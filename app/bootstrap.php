<?php

declare(strict_types=1);

$request = require __DIR__ . '/bootstrap_http.php';

$router = new \App\Routing\Router();
$controllerFactory = new \App\Factories\ControllerFactory(
  $request
);
$areasControllerFactory = static function () use ($request): \App\Controllers\AreasController {
  $areaRepository = new \App\Repositories\AreaRepository(\App\Infrastructure\Database::connection());
  $areaService = new \App\Services\AreaService($areaRepository);
  return new \App\Controllers\AreasController($request, $areaService);
};

$homeController = new \App\Controllers\HomeController($request);

$router->get('/', [$homeController, 'handle']);
$router->get('/index.php', static function () use ($request, $homeController, $areasControllerFactory): void {
  if ((string)$request->query('open', '') === 'areas') {
    $areasControllerFactory()->handle();
    return;
  }
  $homeController->handle();
});
$router->post('/index.php', static function () use ($request, $homeController, $areasControllerFactory): void {
  if ((string)$request->query('open', '') === 'areas') {
    $areasControllerFactory()->handle();
    return;
  }
  $homeController->handle();
});
$router->get('/admin/areas', static function () use ($areasControllerFactory): void {
  $areasControllerFactory()->handle();
});
$router->post('/admin/areas', static function () use ($areasControllerFactory): void {
  $areasControllerFactory()->handle();
});
$router->get('/admin', static function (): void {
  header('Location: finanzas/dashboard', true, 302);
});
$router->post('/admin', static function () use ($areasControllerFactory): void {
  $areasControllerFactory()->handle();
});
$router->get('/admin/index.php', static function (): void {
  header('Location: finanzas/dashboard', true, 302);
});
$router->post('/admin/index.php', static function () use ($areasControllerFactory): void {
  $areasControllerFactory()->handle();
});
$router->get('/finanzas', static function (): void {
  header('Location: finanzas/dashboard', true, 302);
});
$router->get('/finanzas/', static function (): void {
  header('Location: finanzas/dashboard', true, 302);
});

$controllerRouteMap = [
  \App\Controllers\RentalDemandController::class => [\App\Controllers\RentalDemandController::PATH],
  \App\Controllers\AdvisorReviewController::class => [\App\Controllers\AdvisorReviewController::PATH],
  \App\Controllers\ApiDocsController::class => [\App\Controllers\ApiDocsController::PATH],
  \App\Controllers\StrategicObjectivesController::class => [\App\Controllers\StrategicObjectivesController::PATH],
  \App\Controllers\DashboardBudgetSyncController::class => [\App\Controllers\DashboardBudgetSyncController::PATH],
  \App\Controllers\RoleCollectionBudgetController::class => [\App\Controllers\RoleCollectionBudgetController::PATH],
  \App\Controllers\SalesCommissionBudgetController::class => ['/finanzas/presupuesto-gestion/variables/ingresos/comisiones-ventas'],
  \App\Controllers\CartagenaIcaController::class => ['/finanzas/presupuesto-gestion/variables/costos-gastos/ica-cartagena'],
  \App\Controllers\PayrollUniformBudgetController::class => ['/finanzas/presupuesto-gestion/variables/costos-gastos/dotaciones'],
  \App\Controllers\BusinessMirrorController::class => ['/finanzas/presupuesto-gestion/variables/ingresos/negocios'],
  \App\Controllers\TravelBudgetController::class => ['/finanzas/presupuesto-gestion/variables/costos-gastos/viaticos'],
  \App\Controllers\InterestBudgetController::class => ['/finanzas/presupuesto-gestion/variables/financieros/intereses'],
  \App\Controllers\InvestmentBudgetController::class => ['/finanzas/presupuesto-gestion/variables/ingresos/inversiones'],
  \App\Controllers\BusinessMovementBudgetController::class => ['/finanzas/presupuesto-gestion/variables/ingresos/negocios/proyeccion'],
  \App\Controllers\BusinessAdvisorAllocationController::class => ['/finanzas/presupuesto-gestion/variables/ingresos/negocios/asesores'],
  \App\Controllers\BillingForecastController::class => ['/finanzas/presupuesto-gestion/variables/ingresos/facturacion'],
  \App\Controllers\MonthlyPayrollController::class => ['/finanzas/presupuesto-gestion/variables/costos-gastos/nomina'],
  \App\Controllers\BudgetVariablesController::class => [
    '/finanzas/presupuesto-gestion/variables',
    '/finanzas/presupuesto-gestion/variables/ingresos',
    '/finanzas/presupuesto-gestion/variables/costos-gastos',
    '/finanzas/presupuesto-gestion/variables/financieros',
  ],
  \App\Controllers\PayrollPlanningController::class => ['/finanzas/ayudas', '/finanzas/ayudas/nomina', '/nomina_planificacion.php'],
  \App\Controllers\BudgetPlanningController::class => ['/finanzas/presupuesto-metas', '/finanzas/presupuesto-gestion'],
  \App\Controllers\DashboardController::class => ['/dashboard_gerencial.php', '/finanzas/dashboard'],
  \App\Controllers\AnalisisFinancieroController::class => ['/analisis_financiero.php', '/finanzas/analisis'],
  \App\Controllers\EstadosFinancierosController::class => ['/estados_financieros.php', '/finanzas/estados-financieros'],
  \App\Controllers\GriEconomicoController::class => ['/finanzas/gri-economico'],
  \App\Controllers\AnalisisCuentasController::class => ['/analisis_cuentas.php', '/finanzas/analisis/cuentas'],
  \App\Controllers\IndicadoresFinancierosController::class => ['/indicadores_financieros.php', '/finanzas/indicadores'],
  \App\Controllers\CuentasIngresosController::class => ['/cuentas_ingresos.php', '/finanzas/cuentas/ingresos'],
  \App\Controllers\CuentasGastosController::class => ['/cuentas_gastos.php', '/finanzas/cuentas/gastos'],
  \App\Controllers\CuentasBalanceController::class => ['/cuentas_balance.php', '/finanzas/cuentas/balance'],
  \App\Controllers\Cuentas5105Controller::class => ['/cuentas_5105.php', '/finanzas/cuentas/5105'],
  \App\Controllers\CuentasCatalogoAdminController::class => ['/cuentas_catalogo_admin.php', '/finanzas/cuentas/catalogo'],
  \App\Controllers\ProyeccionesController::class => ['/proyecciones.php', '/finanzas/proyecciones'],
  \App\Controllers\KpisCargosController::class => ['/kpis_cargos.php', '/finanzas/kpis/cargos'],
  \App\Controllers\ReporteGastosAnioDetalleController::class => ['/reporte_gastos_anio_detalle.php', '/finanzas/reportes/gastos-anio'],
  \App\Controllers\ReporteIngresosAnioDetalleController::class => ['/reporte_ingresos_anio_detalle.php', '/finanzas/reportes/ingresos-anio'],
  \App\Controllers\MacroContextoController::class => ['/macro_contexto.php', '/finanzas/macro/contexto'],
  \App\Controllers\MacroAuditoriaFuentesController::class => ['/macro_auditoria_fuentes.php', '/finanzas/macro/auditoria-fuentes'],
  \App\Controllers\MacroDescargarCsvController::class => ['/macro_descargar_csv.php', '/finanzas/macro/descargar-csv'],
  \App\Controllers\SubidaOtrosIndicadoresController::class => ['/subida_otros_indicadores.php', '/finanzas/subidas/otros-indicadores'],
  \App\Controllers\SubidaOtrosIndicadoresMensualController::class => ['/subida_otros_indicadores_mensual.php', '/finanzas/subidas/otros-indicadores-mensual'],
  \App\Controllers\SubidaVariablesController::class => ['/subida_variables.php', '/finanzas/subidas/variables'],
  \App\Controllers\SubidasOperacionController::class => ['/subidas_operacion.php', '/finanzas/subidas/operacion'],
  \App\Controllers\Sync4142ExcelController::class => ['/sync_4142_excel.php', '/finanzas/sync/4142-excel'],
  \App\Controllers\PresupuestoParametricoController::class => ['/presupuesto_parametrico.php', '/finanzas/presupuesto-parametrico'],
  \App\Controllers\PerfilInformeConfigController::class => ['/perfil_informe_config.php', '/finanzas/config/perfil-informe'],
  \App\Controllers\CuentaPerfilConfigController::class => ['/cuenta_perfil_config.php', '/finanzas/config/cuentas-perfil'],
  \App\Controllers\MatrizMaestraPerfilController::class => ['/matriz_unificada.php', '/finanzas/config/matriz-maestra', '/finanzas/config/matriz-unificada'],
  \App\Controllers\VariablesSugeridasPdfController::class => ['/variables_sugeridas_pdf.php', '/finanzas/variables/sugeridas-pdf'],
  \App\Controllers\WaccCapmController::class => [
    '/finanzas/analisis/control-deuda',
    '/finanzas/analisis/wacc-capm',
  ],
  \App\Controllers\CapitalOptimoController::class => [
    '/finanzas/analisis/capital-optimo',
  ],
  \App\Controllers\WaccSupuestosApiController::class => [
    '/api/wacc/supuestos',
  ],
  \App\Controllers\CopropiedadPagosController::class => [
    '/copropiedad_pagos.php',
    '/finanzas/recaudos/copropiedades',
  ],
  \App\Controllers\AuditoriaFacturacionController::class => [
    '/auditoria_facturacion.php',
    '/finanzas/servicios-arrendatario/auditoria-facturacion',
  ],
  \App\Controllers\ModuloPlaceholderController::class => [
    '/finanzas/presupuestos/creditos-propietarios',
    '/finanzas/recaudos/por-fecha',
    '/finanzas/recaudos/totales',
    '/finanzas/recaudos/indicadores-cobranza',
    '/finanzas/recaudos/saldo-cartera',
    '/finanzas/recaudos/facturado-mes',
    '/finanzas/recaudos/incumplimiento-contrato',
    '/finanzas/recaudos/prestamos-propietarios',
    '/finanzas/recaudos/recobros-afianzadoras',
  ],
];

foreach ($controllerRouteMap as $controllerClass => $paths) {
  foreach ($paths as $path) {
    $router->get($path, static function () use ($controllerFactory, $controllerClass): void {
      $controllerFactory->create($controllerClass)->handle();
    });
    $router->post($path, static function () use ($controllerFactory, $controllerClass): void {
      $controllerFactory->create($controllerClass)->handle();
    });
  }
}

$pingControllerFactory = static function () use ($request): \App\Controllers\PingController {
  return new \App\Controllers\PingController($request);
};
$router->get('/ping.php', static function () use ($pingControllerFactory): void {
  $pingControllerFactory()->handle();
});
$router->get('/ping', static function () use ($pingControllerFactory): void {
  $pingControllerFactory()->handle();
});

return [$router, $request];
