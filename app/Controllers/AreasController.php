<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Services\AreaService;
use Throwable;

final class AreasController
{
  public function __construct(
    private Request $request,
    private AreaService $areaService
  ) {}

  public function handle(): void
  {
    try {
      $this->areaService->ensureSchema();
    } catch (Throwable $e) {
      http_response_code(500);
      header('Content-Type: text/plain; charset=utf-8');
      echo 'No fue posible inicializar el modulo de areas.';
      return;
    }

    if ($this->request->method() === 'POST') {
      $this->handlePost();
      return;
    }

    $this->renderPage();
  }

  private function handlePost(): void
  {
    $action = trim((string)$this->request->post('action', ''));
    $messages = [];
    $errors = [];
    $response = ['ok' => false, 'action' => $action];

    try {
      if ($action === 'crear_area') {
        $nombre = (string)$this->request->post('area_nombre', '');
        $id = $this->areaService->createArea($nombre);
        $messages[] = 'Area creada correctamente.';
        $response['area'] = $this->areaService->getArea($id);
      } elseif ($action === 'actualizar_area') {
        $id = (int)$this->request->post('area_id', 0);
        $nombre = (string)$this->request->post('area_nombre', '');
        $this->areaService->updateArea($id, $nombre);
        $messages[] = 'Area actualizada correctamente.';
        $response['area'] = $this->areaService->getArea($id);
      } elseif ($action === 'eliminar_area') {
        $id = (int)$this->request->post('area_id', 0);
        $this->areaService->deleteArea($id);
        $messages[] = 'Area eliminada correctamente.';
        $response['deleted_id'] = $id;
      } elseif ($action === 'desactivar_area') {
        $id = (int)$this->request->post('area_id', 0);
        $this->areaService->setAreaActive($id, false);
        $messages[] = 'Area desactivada correctamente.';
        $response['updated_id'] = $id;
      } elseif ($action === 'activar_area') {
        $id = (int)$this->request->post('area_id', 0);
        $this->areaService->setAreaActive($id, true);
        $messages[] = 'Area activada correctamente.';
        $response['updated_id'] = $id;
      } else {
        $errors[] = 'Accion no valida.';
      }
    } catch (Throwable $e) {
      $errors[] = $e->getMessage();
    }

    if ($this->isAjaxRequest()) {
      if ($errors === []) {
        $response['ok'] = true;
        $response['message'] = (string)($messages[0] ?? 'Operacion realizada correctamente.');
        $response['areas'] = $this->areaService->listAreas(true);
        $this->jsonResponse(200, $response);
        return;
      }
      $response['ok'] = false;
      $response['error'] = (string)($errors[0] ?? 'No fue posible procesar la operacion.');
      $this->jsonResponse(422, $response);
      return;
    }

    $this->setFlash('areas_messages', $messages);
    $this->setFlash('areas_errors', $errors);

    header('Location: ' . $this->adminAreasUrl(), true, 302);
  }

  private function renderPage(): void
  {
    $messages = $this->consumeFlash('areas_messages');
    $errors = $this->consumeFlash('areas_errors');

    $areas = $this->areaService->listAreas(true);
    $activeAreas = $this->areaService->listAreas();
    $editAreaId = (int)$this->request->query('edit_area', 0);
    if ($editAreaId <= 0) {
      $editAreaId = (int)$this->request->query('edit', 0);
    }

    $editingArea = $editAreaId > 0 ? $this->areaService->getArea($editAreaId) : null;
    $defaultAreaId = $this->resolveDefaultAreaId($activeAreas);
    $adminAreasActionUrl = $this->adminAreasPostUrl();
    $sidebarSections = (new DashboardSidebarMenuBuilder())->build(
      max(1900, min(2200, (int)$this->request->query('anio', (int)date('Y')))),
      max(0, min(12, (int)$this->request->query('mes', 0))),
      max(1, (int)$this->request->query('area_id', $defaultAreaId)),
      0,
      '',
      'informe_anio',
      '', '', '',
      $this->request->query('income_profile','niif')==='gerencial'?'gerencial':'niif',
      \App\Services\FinancialAreaScopeService::forcedAreaId($activeAreas)
    );
    foreach ($sidebarSections as &$section) {
      foreach ($section['entries'] as &$entry) {
        if (($entry['kind'] ?? '') !== 'link') {
          continue;
        }
        $entry['active'] = str_starts_with((string)($entry['href'] ?? ''), '/admin/areas?');
      }
      unset($entry);
    }
    unset($section);

    require dirname(__DIR__) . '/Views/admin/areas/index.php';
  }

  /**
   * @param array<int, array{id:int, nombre:string, activo?:int}> $areas
   */
  private function resolveDefaultAreaId(array $areas): int
  {
    $queryArea = (int)$this->request->query('area_id', 0);
    if ($queryArea > 0) {
      return $queryArea;
    }

    if ($areas !== []) {
      return (int)$areas[0]['id'];
    }

    return 0;
  }

  /**
   * @param array<int, string> $messages
   */
  private function setFlash(string $key, array $messages): void
  {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      return;
    }
    $_SESSION[$key] = $messages;
  }

  /**
   * @return array<int, string>
   */
  private function consumeFlash(string $key): array
  {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      return [];
    }

    $values = $_SESSION[$key] ?? [];
    unset($_SESSION[$key]);

    if (!is_array($values)) {
      return [];
    }

    return array_values(array_filter(array_map(static fn($v): string => (string)$v, $values)));
  }

  private function adminAreasUrl(): string
  {
    $scriptName = (string)$this->request->server('SCRIPT_NAME', '/index.php');
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if (str_ends_with($basePath, '/admin')) {
      $basePath = substr($basePath, 0, -6);
    }
    if ($basePath === '.' || $basePath === '/' || $basePath === false) {
      $basePath = '';
    }
    return ($basePath !== '' ? $basePath : '') . '/admin/areas';
  }

  private function adminAreasPostUrl(): string
  {
    $scriptName = (string)$this->request->server('SCRIPT_NAME', '/index.php');
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if (str_ends_with($basePath, '/admin')) {
      $basePath = substr($basePath, 0, -6);
    }
    if ($basePath === '.' || $basePath === '/' || $basePath === false) {
      $basePath = '';
    }
    return ($basePath !== '' ? $basePath : '') . '/index.php?open=areas';
  }

  private function isAjaxRequest(): bool
  {
    $requestedWith = strtolower(trim((string)$this->request->server('HTTP_X_REQUESTED_WITH', '')));
    if ($requestedWith === 'xmlhttprequest') {
      return true;
    }
    $accept = strtolower((string)$this->request->server('HTTP_ACCEPT', ''));
    return str_contains($accept, 'application/json');
  }

  private function jsonResponse(int $status, array $payload): void
  {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  }
}
