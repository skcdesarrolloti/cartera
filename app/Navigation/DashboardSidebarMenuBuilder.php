<?php

declare(strict_types=1);

namespace App\Navigation;

final class DashboardSidebarMenuBuilder
{
  /** @return array<int, array{title: string, entries: array<int, array<string, mixed>>}> */
  public function build(int $anio, int $mes, int $areaId, int $funcionarioId, string $indicador, string $view, string $cuentaMayor = '', string $cuentaAux = '', string $cuentaNombre = '', string $incomeProfile = 'niif', int $financialAreaId = 1, int $budgetYear = 2027): array
  {
    $context = ['area_id' => max(1, $areaId), 'anio' => $anio, 'mes' => max(0, min(12, $mes)), 'anio_comparar' => max(1900, $anio - 1), 'income_profile'=>$incomeProfile==='gerencial'?'gerencial':'niif'];
    $link = static function (string $label, string $path, array $params = []) use ($context): array {
      return ['kind' => 'link', 'label' => $label, 'variant' => 'sub',
        'href' => $path . '?' . http_build_query(array_replace($context, $params), '', '&', PHP_QUERY_RFC3986)];
    };
    $financial = static function (string $label, string $module) use ($link, $mes, $areaId): array {
      // Todo el año corresponde a diciembre, nunca al mes del reloj del servidor.
      return $link($label, '/finanzas/estados-financieros', [
        'modulo' => $module, 'mes' => $mes > 0 ? min(12, $mes) : 12, 'recaudos_area_id' => max(1, $areaId),
      ]);
    };
    return [
      ['title' => 'INICIO', 'entries' => [
        $link('Resumen ejecutivo', '/finanzas/dashboard', [
          'funcionario_id' => $funcionarioId, 'indicador' => $indicador, 'view' => $view,
          'cuenta_mayor' => $cuentaMayor, 'cuenta_aux' => $cuentaAux, 'cuenta_nombre' => $cuentaNombre,
        ]),
      ]],
      ['title' => 'CONFIGURACIÓN FINANCIERA', 'entries' => [
        array_replace($link('Matriz de cuentas NIIF/Gerencial', '/finanzas/config/cuentas-perfil', ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId)]), ['variant'=>'config-essential']),
        $link('Indicadores: fórmulas, variables y umbrales', '/finanzas/indicadores', ['view'=>'hoja','area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId)]),
        $link('Gestiones y áreas', '/admin/areas'),
      ]],
      ['title' => 'ESTADOS E INDICADORES', 'entries' => [
        $financial('Estado de situación financiera', 'balance'),
        $financial('Estado de resultados', 'resultado'),
        $financial('Cambios en el patrimonio', 'patrimonio'),
        $financial('Flujo de caja', 'flujo_caja'),
        $financial('Notas a los estados financieros', 'notas'),
        $financial('Indicadores financieros', 'indicadores'),
        $link('GRI · informe de sostenibilidad', '/finanzas/gri-economico', ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId),'mes'=>$mes>0?min(12,$mes):12]),
        $financial('Distribución de utilidades', 'dividendos'),
      ]],
      ['title' => 'PRESUPUESTOS', 'entries' => [
        $link('Presupuesto y gestión', '/finanzas/presupuesto-gestion', ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId),'mes'=>$mes>0?min(12,$mes):12,'presupuesto_anio'=>$budgetYear]),
        ['kind' => 'group', 'label' => 'Variables del presupuesto',
          'href' => $link('', \App\Support\BudgetWorkspace::PATH, ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId),'mes'=>$mes>0?min(12,$mes):12,'presupuesto_anio'=>$budgetYear])['href'],
          'entries' => [...array_map(
            static fn(string $key): array => $link(\App\Support\BudgetWorkspace::CATEGORIES[$key]['title'], \App\Support\BudgetWorkspace::PATH . '/' . $key, ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId),'mes'=>$mes>0?min(12,$mes):12,'presupuesto_anio'=>$budgetYear]),
            array_keys(\App\Support\BudgetWorkspace::CATEGORIES)
          )],
        ],
        $link('Presupuesto de nómina · 5105', \App\Support\BudgetWorkspace::PATH.'/costos-gastos/nomina', ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId),'anio'=>$budgetYear,'mes'=>1,'presupuesto_anio'=>$budgetYear]),
        $link('Histórico de tasas · consultores', \App\Controllers\BusinessAdvisorAllocationController::PATH, ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$areaId),'base_year'=>$budgetYear-1,'presupuesto_anio'=>$budgetYear,'tab'=>'tasas']),
        $link('Presupuesto de cartera y recaudo', \App\Controllers\RoleCollectionBudgetController::PATH, ['area_id'=>max(1,$financialAreaId),'recaudos_area_id'=>max(1,$financialAreaId),'presupuesto_anio'=>$budgetYear]),
        $link('Actualizar dashboards', \App\Controllers\DashboardBudgetSyncController::PATH, ['area_id'=>max(1,$financialAreaId),'presupuesto_anio'=>2027]),
        ...(\App\Support\BudgetWorkspace::PREVIOUS_PLANNING_ENABLED ? [$link('Presupuesto y metas', '/finanzas/presupuesto-metas', ['area_id'=>max(1,$financialAreaId),'mes'=>$mes>0?min(12,$mes):12])] : []),
      ]],
      ['title' => 'PLANEACIÓN FINANCIERA', 'entries' => [
        $link('Financiación y costo de capital', '/finanzas/analisis/control-deuda'),
        $link('Decisiones gerenciales', '/finanzas/config/matriz-maestra', ['vista_tipo' => 'reco', 'ind_foco' => 'todos']),
        $link('Capital óptimo', '/finanzas/analisis/capital-optimo'),
      ]],
      ['title' => 'SEGUIMIENTO DE LOS OBJETIVOS ESTRATÉGICOS', 'entries' => [
        ['kind'=>'intelligence','label'=>'Inteligencia inmobiliaria','entries'=>[
          ['label'=>'Mercadeo y demanda','entries'=>[
            $link('Inteligencia de demanda', \App\Controllers\RentalDemandController::PATH, ['view'=>'evolucion']),
            $link('Inteligencia de precios', \App\Controllers\RentalDemandController::PATH, ['view'=>'precios']),
          ]],
          ['label'=>'Inventario','planned'=>['Calidad del inventario','Rotación inmobiliaria','Composición del portafolio']],
          ['label'=>'Propietarios y competencia','planned'=>['Fidelización de propietarios','Inteligencia competitiva']],
          ['label'=>'Mercadeo','planned'=>['Rentabilidad del mercadeo'],'entries'=>[
            $link('Plan de mercadeo', \App\Controllers\AdvisorReviewController::PATH, ['view'=>'marketing','year'=>2027]),
          ]],
        ]],
        $link('Gestión y desempeño comercial', \App\Controllers\AdvisorReviewController::PATH, ['view'=>'month']),
        $link('Objetivos estratégicos', \App\Controllers\StrategicObjectivesController::PATH, ['area_id'=>max(1,$financialAreaId),'presupuesto_anio'=>$budgetYear]),
      ]],
      ['title' => 'CARTERA Y RECAUDOS', 'entries' => [
        $link('Auditoría de facturación', '/finanzas/servicios-arrendatario/auditoria-facturacion', ['mes' => $mes > 0 ? min(12, $mes) : 12]),
        $link('Gestión a la copropiedad', '/finanzas/recaudos/copropiedades'),
        $link('Indicadores de cobranza', '/finanzas/recaudos/indicadores-cobranza'),
        $link('Recaudos por fecha', '/finanzas/recaudos/por-fecha'),
        $link('Recaudos totales', '/finanzas/recaudos/totales'),
        $link('Préstamos a propietarios', '/finanzas/recaudos/prestamos-propietarios'),
        $link('Saldo de cartera por mes', '/finanzas/recaudos/saldo-cartera'),
        $link('Valor facturado en el mes', '/finanzas/recaudos/facturado-mes'),
        $link('Incumplimiento de contrato', '/finanzas/recaudos/incumplimiento-contrato'),
        $link('Recobros a las afianzadoras', '/finanzas/recaudos/recobros-afianzadoras'),
      ]],
      ['title' => 'INTEGRACIONES', 'entries' => [
        $link('Documentación de APIs', \App\Controllers\ApiDocsController::PATH),
      ]],
      ['title' => 'CARGA Y VALIDACIÓN DE DATOS', 'entries' => [
        $link('Subir balance comparativo', '/finanzas/subidas/otros-indicadores'),
        $link('Cargar originales SIMI · Balance y P&G', '/finanzas/sync/4142-excel'),
        $link('Subir otros indicadores mensuales', '/finanzas/subidas/otros-indicadores-mensual'),
        $link('Validar cuentas de ingresos', '/finanzas/analisis/cuentas', ['tipo' => 'ingresos']),
        $link('Validar cuentas de gastos', '/finanzas/analisis/cuentas', ['tipo' => 'gastos']),
        $link('Validar cuentas de balance', '/finanzas/analisis/cuentas', ['tipo' => 'balance']),
        $link('Validar balance mensual', '/finanzas/analisis/cuentas', ['tipo' => 'balance_mensual']),
      ]],
    ];
  }
}
