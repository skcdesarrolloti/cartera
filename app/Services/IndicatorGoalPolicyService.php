<?php
declare(strict_types=1);
namespace App\Services;

/** Primera etapa acordada: mismas metas y planes; resultados propios de cada perfil. */
final class IndicatorGoalPolicyService
{
  public static function storageProfile(string $requested): string { return 'gerencial'; }
}
