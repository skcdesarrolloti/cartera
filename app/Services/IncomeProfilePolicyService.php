<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Request;
use App\Repositories\IncomeProfileConfigRepository;

final class IncomeProfilePolicyService
{
  public function __construct(private IncomeProfileConfigRepository $repository) {}

  /**
   * @return array{
   *   area_id: int,
   *   selected_profile: string,
   *   default_profile: string,
   *   requested_profile: ?string,
   *   is_locked: bool,
   *   source: string,
   *   updated_by: string,
   *   updated_at: string
   * }
   */
  public function resolveProfile(Request $request, int $areaId, string $fallbackProfile = 'gerencial'): array
  {
    $config = $this->repository->getByArea($areaId, $fallbackProfile, true);
    $defaultProfile = $this->normalizeProfile((string)($config['default_profile'] ?? $fallbackProfile), $fallbackProfile);
    // El perfil se elige en cada consulta. La política antigua se conserva, sin imponer su bloqueo.
    $isLocked = false;
    $requestedProfile = $this->extractRequestedProfile($request);

    $source = 'default';
    if ($requestedProfile !== null) {
      $selectedProfile = $requestedProfile;
      $source = 'request';
    } else {
      $selectedProfile = $defaultProfile;
    }

    return [
      'area_id' => max(0, (int)($config['area_id'] ?? $areaId)),
      'selected_profile' => $selectedProfile,
      'default_profile' => $defaultProfile,
      'requested_profile' => $requestedProfile,
      'is_locked' => $isLocked,
      'source' => $source,
      'updated_by' => trim((string)($config['updated_by'] ?? 'sistema')),
      'updated_at' => trim((string)($config['updated_at'] ?? '')),
    ];
  }

  private function extractRequestedProfile(Request $request): ?string
  {
    $post = $request->allPost();
    if (array_key_exists('income_profile', $post)) {
      $candidate = $this->normalizeProfile((string)$post['income_profile'], '');
      return $candidate !== '' ? $candidate : null;
    }

    $query = $request->allQuery();
    if (array_key_exists('income_profile', $query)) {
      $candidate = $this->normalizeProfile((string)$query['income_profile'], '');
      return $candidate !== '' ? $candidate : null;
    }

    return null;
  }

  private function normalizeProfile(string $profile, string $fallback): string
  {
    $normalized = strtolower(trim($profile));
    if ($normalized === 'niif') {
      return 'niif';
    }
    if ($normalized === 'gerencial') {
      return 'gerencial';
    }
    if (strtolower(trim($fallback)) === 'niif') {
      return 'niif';
    }
    return $fallback === '' ? '' : 'gerencial';
  }
}
