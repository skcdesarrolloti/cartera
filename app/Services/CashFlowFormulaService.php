<?php

declare(strict_types=1);

namespace App\Services;

final class CashFlowFormulaService
{
  /** Solo exclusion contable identificada; otros movimientos sin efectivo requieren soporte. */
  public const INVESTMENT_NON_CASH_PREFIXES = ['1592'];

  /** Reconstrucción por devengo; no acredita pagos bancarios ni cambia saldos. */
  public static function estimatedOperatingPayments(
    float $operatingExpenses,
    float $nonOperatingExpenses,
    float $depreciation,
    float $inventoryChange,
    float $payablesChange
  ): float {
    return $operatingExpenses + $nonOperatingExpenses - $depreciation
      + $inventoryChange - $payablesChange;
  }

  public static function estimatedInvestment(float $netAssetChange, float $nonCashAssetChange): float
  {
    // El aumento del activo elegible es un uso estimado, no un ingreso de caja.
    return -($netAssetChange - $nonCashAssetChange);
  }
}
