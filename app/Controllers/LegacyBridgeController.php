<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Legacy\LegacyPageRunner;
use App\Services\AreaLockContextService;

abstract class LegacyBridgeController
{
    public function __construct(
        protected Request $request,
        protected LegacyPageRunner $legacyRunner,
        protected AreaLockContextService $areaLockContextService
    ) {
    }

    public function handle(): void
    {
        $query = $this->areaLockContextService->normalizeQuery($this->request);
        $this->legacyRunner->run($this->legacyFile(), $query);
    }

    abstract protected function legacyFile(): string;
}

