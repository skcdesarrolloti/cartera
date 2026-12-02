<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Request;

final class AreaLockContextService
{
    /**
     * @return array<string, mixed>
     */
    public function normalizeQuery(Request $request): array
    {
        $query = $request->allQuery();
        $areaId = $this->extractAreaId($query);

        $lockArea = trim((string)($query['lock_area'] ?? '')) === '1';
        if ($lockArea && $areaId !== null) {
            $areaText = (string)$areaId;
            $query['area_id'] = $areaText;
            $query['default_area_id'] = $areaText;
            $query['auto_area_id'] = $areaText;

            if (trim((string)($query['safe'] ?? '')) === '') {
                $query['safe'] = '1';
            }
        } elseif ($areaId !== null && trim((string)($query['area_id'] ?? '')) === '') {
            $query['area_id'] = (string)$areaId;
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $query
     */
    private function extractAreaId(array $query): ?int
    {
        foreach (['area_id', 'default_area_id', 'auto_area_id'] as $key) {
            if (!isset($query[$key])) {
                continue;
            }

            $value = trim((string)$query[$key]);
            if ($value === '' || preg_match('/^\d+$/', $value) !== 1) {
                continue;
            }

            $areaId = (int)$value;
            if ($areaId >= 0) {
                return $areaId;
            }
        }

        return null;
    }
}
