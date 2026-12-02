<?php
declare(strict_types=1);
namespace App\Services;

use RuntimeException;

/** Prepara resultados de un año completo; no guarda ni reclasifica cuentas. */
final class ResultadoYearReplacementService
{
  public function prepare(array $parsed, int $areaId, int $year): array
  {
    if ($areaId <= 0 || $year < 2000 || $year > 2100) throw new RuntimeException('Selecciona una gestion y un unico año valido para reemplazar el PYG.');
    $issues=array_filter((array)($parsed['meta']['issues']??[]), static fn(array $issue): bool =>
      !str_starts_with((string)($issue['reason']??''),'Excluida por los filtros de anio o prefijo.'));
    if (!empty($parsed['meta']['invalid_numeric_cells']) || $issues!==[]) {
      throw new RuntimeException('El archivo tiene importes invalidos, cuentas repetidas o filas pendientes de revisar. No se habilita el reemplazo.');
    }
    foreach ((array)($parsed['meta']['areas_in_file'] ?? []) as $area) {
      if ((int)$area !== $areaId) throw new RuntimeException('La gestion del archivo no coincide con el destino.');
    }
    $monthly = []; $names = [];
    foreach ((array)($parsed['records'] ?? []) as $record) {
      $code = (string)$record['cuenta_aux'];
      if ((int)$record['anio'] !== $year || !in_array(substr($code,0,1), ['4','5','6','7'], true)) continue;
      if (!preg_match('/^[4567]\d{0,19}$/', $code)) throw new RuntimeException('Codigo de cuenta PYG no valido: '.$code);
      $names[$code] = (string)$record['nombre'];
      for ($month=1; $month<=12; $month++) {
        if (empty($record['meses_presentes'][$month])) continue;
        $value = $record['meses'][$month] ?? null;
        if (!is_numeric($value) || !is_finite((float)$value)) throw new RuntimeException('Saldo no valido en '.$code.'.');
        if (isset($monthly[$month][$code])) throw new RuntimeException('Cuenta repetida en el mismo mes: '.$code);
        $monthly[$month][$code] = round((float)$value,2);
      }
    }
    $values=[]; $months=[]; $service=new BalanceChartService(); $cells=0;
    foreach ($monthly as $month=>$data) {
      $leaves=$service->leafValues($data); $groups=['4'=>0.0,'5'=>0.0,'6'=>0.0,'7'=>0.0];
      foreach ($leaves as $code=>$value) {
        $values[$code][$month]=$value; $groups[substr((string)$code,0,1)]+=$value; $cells++;
      }
      foreach ($groups as $class=>$amount) {
        if (array_key_exists($class,$data) && abs($data[$class]-$amount)>0.01) {
          throw new RuntimeException('El total de la clase '.$class.' no coincide con su detalle en el mes '.$month.'.');
        }
      }
      $months[$month]=['month'=>$month,'accounts'=>count($leaves),'income'=>$groups['4'],
        'expenses'=>$groups['5']+$groups['6']+$groups['7'], 'net'=>$groups['4']-$groups['5']-$groups['6']-$groups['7']];
    }
    if ($values===[] || $cells>240000) throw new RuntimeException('No hay resultados PYG reconocidos para el año seleccionado o se supera el limite de carga.');
    ksort($values); ksort($months);
    return ['area_id'=>$areaId,'year'=>$year,'values'=>$values,'names'=>$names,'months'=>$months,
      'accounts'=>count($values),'cells'=>$cells,'classes'=>['4','5','6','7']];
  }
}
