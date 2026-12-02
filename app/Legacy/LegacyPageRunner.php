<?php

declare(strict_types=1);

namespace App\Legacy;

use RuntimeException;

final class LegacyPageRunner
{
    private string $legacyDirectory;

    public function __construct(?string $legacyDirectory = null)
    {
        $this->legacyDirectory = $legacyDirectory ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'legacy';
    }

    /**
     * @param array<string, mixed> $queryOverrides
     */
    public function run(string $legacyFile, array $queryOverrides = []): void
    {
        $legacyPath = $this->resolveLegacyPath($legacyFile);

        $originalGet = $_GET;
        $originalRequest = $_REQUEST;

        if ($queryOverrides !== []) {
            $_GET = array_merge($_GET, $queryOverrides);
            $_REQUEST = array_merge($_REQUEST, $queryOverrides);
        }

        require $legacyPath;

        $_GET = $originalGet;
        $_REQUEST = $originalRequest;
    }

    private function resolveLegacyPath(string $legacyFile): string
    {
        $safeRelative = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $legacyFile);
        $safeRelative = ltrim($safeRelative, DIRECTORY_SEPARATOR);
        $candidatePath = $this->legacyDirectory . DIRECTORY_SEPARATOR . $safeRelative;

        $realLegacyDir = realpath($this->legacyDirectory);
        $realCandidate = realpath($candidatePath);
        if ($realLegacyDir === false || $realCandidate === false) {
            throw new RuntimeException('No fue posible resolver el archivo legacy: ' . $legacyFile);
        }

        $expectedPrefix = rtrim($realLegacyDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($realCandidate, $expectedPrefix)) {
            throw new RuntimeException('Intento de acceso fuera de public/legacy: ' . $legacyFile);
        }

        return $realCandidate;
    }
}
