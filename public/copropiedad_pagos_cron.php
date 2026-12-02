<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/autoload.php';

use App\Infrastructure\Database;
use App\Repositories\CopropiedadPagosRepository;
use App\Services\SmtpMailerService;

header('Content-Type: text/plain; charset=utf-8');

$db = Database::connection();
$repository = new CopropiedadPagosRepository($db);
$repository->ensureSchema();

$areas = $repository->dueAutoSchedulerAreas(200);
$totalAreas = 0;
$totalSent = 0;
$totalFailed = 0;

foreach ($areas as $areaRow) {
  $areaId = (int)($areaRow['area_id'] ?? 0);
  if ($areaId <= 0) {
    continue;
  }
  $smtpConfig = $repository->smtpConfig($areaId);
  if ((int)($smtpConfig['enabled'] ?? 0) !== 1 || (int)($smtpConfig['auto_enabled'] ?? 0) !== 1) {
    continue;
  }

  $totalAreas++;
  $batchLimit = max(1, min(100, (int)($smtpConfig['auto_batch_limit'] ?? 10)));
  $intervalMinutes = max(1, min(240, (int)($smtpConfig['auto_interval_minutes'] ?? 5)));
  $dueRows = $repository->dueEmailRowsAnyPeriod($areaId, $batchLimit);

  $sent = 0;
  $failed = 0;
  foreach ($dueRows as $row) {
    $id = (int)($row['id'] ?? 0);
    if ($id <= 0) {
      continue;
    }
    try {
      SmtpMailerService::send(
        $smtpConfig,
        trim((string)($row['to_email'] ?? '')),
        trim((string)($row['subject'] ?? 'Notificacion de pago')),
        trim((string)($row['message_text'] ?? ''))
      );
      $repository->markEmailSent($id);
      $sent++;
    } catch (\Throwable $e) {
      $repository->markEmailError($id, $e->getMessage());
      $failed++;
    }
  }

  $repository->markAutoSchedulerRun($areaId, $intervalMinutes);
  $totalSent += $sent;
  $totalFailed += $failed;
}

echo 'areas=' . $totalAreas . '; enviados=' . $totalSent . '; fallidos=' . $totalFailed . PHP_EOL;

