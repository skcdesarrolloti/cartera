<?php
declare(strict_types=1);
namespace App\Services;

final class BalanceSnapshotAvailability
{
    /** Trailing zero placeholders are not a confirmed balance. Explicitly imported zeros remain valid. */
    public static function pending(array $values, int $month, int $lastConfirmedMonth, bool $confirmedCut): bool
    {
        if ($values === []) return true;
        if ($confirmedCut || $lastConfirmedMonth <= 0 || $month <= $lastConfirmedMonth) return false;
        foreach ($values as $value) if (abs((float)$value) > 0.000001) return false;
        return true;
    }
}
