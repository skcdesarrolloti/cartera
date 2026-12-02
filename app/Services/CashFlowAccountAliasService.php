<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Compatibilidad de lectura entre el codigo original y su relleno historico. */
final class CashFlowAccountAliasService
{
  public function normalizeSnapshot(array $values): array
  {
    // No recortar ceros de otras cuentas: pueden identificar auxiliares reales.
    if (!array_key_exists('28051500', $values)) {
      return $values;
    }
    $aliasValue = $values['28051500'];
    if (!array_key_exists('280515', $values) || $values['280515'] === null) {
      $values['280515'] = $aliasValue;
    } elseif ($aliasValue !== null) {
      $canonical = (float)$values['280515'];
      $alias = (float)$aliasValue;
      if (abs($canonical - $alias) > 0.000001) {
        if (abs($canonical) <= 0.000001) {
          // Las cargas antiguas pueden dejar un cero de catalogo junto al saldo.
          $values['280515'] = $aliasValue;
        } elseif (abs($alias) > 0.000001) {
          throw new RuntimeException(
            'No se puede calcular el flujo: 280515 y 28051500 tienen saldos distintos en el mismo corte. Revise ambas representaciones; no se sumaron ni se ajustaron datos.'
          );
        }
      }
    }
    unset($values['28051500']);
    return $values;
  }
}
