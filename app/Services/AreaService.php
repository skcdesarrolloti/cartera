<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AreaRepository;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class AreaService
{
    public function __construct(private AreaRepository $areas)
    {
    }

    public function ensureSchema(): void
    {
        $this->areas->ensureTable();
    }

    /**
     * @return array<int, array{id:int, nombre:string, activo:int}>
     */
    public function listAreas(bool $includeInactive = false): array
    {
        if ($includeInactive) {
            return $this->areas->allWithStatus();
        }
        return $this->areas->all();
    }

    /**
     * @return array{id:int, nombre:string, activo:int}|null
     */
    public function getArea(int $id): ?array
    {
        return $this->areas->find($id);
    }

    public function createArea(string $nombre): int
    {
        $clean = $this->normalizeName($nombre);
        try {
            return $this->areas->create($clean);
        } catch (Throwable $e) {
            $this->rethrowUserFriendly($e, 'No se pudo crear el area.');
        }

        throw new RuntimeException('No se pudo crear el area.');
    }

    public function updateArea(int $id, string $nombre): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID de area invalido.');
        }

        $clean = $this->normalizeName($nombre);
        try {
            $existing = $this->areas->find($id);
            if ($existing === null) {
                throw new InvalidArgumentException('El area seleccionada no existe.');
            }
            $this->areas->update($id, $clean);
        } catch (Throwable $e) {
            $this->rethrowUserFriendly($e, 'No se pudo actualizar el area.');
        }
    }

    /**
     * @return array<string,int>
     */
    public function getDeleteDependencies(int $id): array
    {
        if ($id <= 0) {
            return [];
        }
        return $this->areas->dependencyBreakdown($id);
    }

    public function deleteArea(int $id): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID de area invalido.');
        }

        $existing = $this->areas->find($id);
        if ($existing === null) {
            throw new InvalidArgumentException('El area seleccionada no existe.');
        }

        $deps = $this->areas->dependencyBreakdown($id);
        if ($deps !== []) {
            $parts = [];
            foreach ($deps as $table => $count) {
                $parts[] = $table . ' (' . $count . ')';
            }
            throw new InvalidArgumentException(
                'No se puede eliminar el area porque tiene registros relacionados en: ' . implode(', ', $parts) . '.'
            );
        }

        try {
            $deleted = $this->areas->delete($id);
            if (!$deleted) {
                throw new RuntimeException('No se pudo eliminar el area.');
            }
        } catch (Throwable $e) {
            $this->rethrowUserFriendly($e, 'No se pudo eliminar el area.');
        }
    }

    public function setAreaActive(int $id, bool $active): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID de area invalido.');
        }
        $existing = $this->areas->find($id);
        if ($existing === null) {
            throw new InvalidArgumentException('El area seleccionada no existe.');
        }
        $current = (int)($existing['activo'] ?? 1) === 1;
        if ($current === $active) {
            return;
        }
        $updated = $this->areas->updateActive($id, $active);
        if (!$updated) {
            throw new RuntimeException($active ? 'No se pudo activar el area.' : 'No se pudo desactivar el area.');
        }
    }

    private function normalizeName(string $nombre): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        if ($name === '') {
            throw new InvalidArgumentException('Nombre de area obligatorio.');
        }
        if (mb_strlen($name, 'UTF-8') > 160) {
            throw new InvalidArgumentException('El nombre del area no puede superar 160 caracteres.');
        }
        return $name;
    }

    private function rethrowUserFriendly(Throwable $e, string $fallback): never
    {
        $message = $e->getMessage();
        if (str_contains($message, 'Duplicate entry')) {
            throw new InvalidArgumentException('Ya existe un area con ese nombre.');
        }

        throw new RuntimeException($fallback);
    }
}
