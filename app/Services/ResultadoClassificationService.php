<?php
declare(strict_types=1);

namespace App\Services;

/** Clasificacion compartida de la matriz de cuentas; no modifica el codigo ni su saldo. */
final class ResultadoClassificationService
{
  public const GROUPS = [
    'ING_OP' => '41', 'ING_NO_OP' => '42',
    'GASTO_OP' => '51', 'GASTO_NO_OP' => '53',
  ];

  public function categoryWarning(string $code, string $classification): string
  {
    $first=substr($code,0,1);$category=strtoupper(trim($classification));
    if(($first==='4'&&str_starts_with($category,'GASTO_'))||(in_array($first,['5','6','7'],true)&&str_starts_with($category,'ING_'))){
      return 'Categoría '.$category.' incompatible con la naturaleza de la cuenta '.$code.'. El cálculo conserva su naturaleza de '.($first==='4'?'ingreso':'costo o gasto').'; revisa la categoría guardada.';
    }
    return '';
  }

  public function effectiveCode(string $code, string $classification): string
  {
    if (!in_array(substr($code, 0, 1), ['4','5','6','7'], true)) return $code;
    // La matriz antigua etiqueta impuestos como GASTO_OP por defecto. Es una etiqueta
    // generica: 54 y el fallback 59 conservan su rubro propio, no son gastos operacionales.
    if (in_array(substr($code, 0, 2), ['54','59'], true)) return $code;
    $classification = strtoupper(trim($classification));
    // Reclasificar operación/no operación nunca transforma ingresos en gastos ni viceversa.
    if ($this->categoryWarning($code,$classification)!=='') return $code;
    $target = self::GROUPS[$classification] ?? null;
    if ($target === null) return $code;
    if ($classification === 'GASTO_OP' && in_array(substr($code, 0, 1), ['6','7'], true)) return $code;
    return str_starts_with($code, $target) ? $code : $target;
  }

}
