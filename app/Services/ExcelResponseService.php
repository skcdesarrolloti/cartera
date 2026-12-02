<?php

declare(strict_types=1);

namespace App\Services;

final class ExcelResponseService
{
  public static function download(string $fileName, array $headers, array $rows, int $maxRows = 100000): void
  {
    $safeName = preg_replace('/[^A-Za-z0-9_\-.]+/', '_', $fileName) ?? 'export.xls';
    if (!str_ends_with(strtolower($safeName), '.xls')) {
      $safeName .= '.xls';
    }
    if ($maxRows <= 0) {
      $maxRows = 100000;
    }
    if ($maxRows > 200000) {
      $maxRows = 200000;
    }
    if (count($rows) > $maxRows) {
      $rows = array_slice($rows, 0, $maxRows);
    }

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

    echo "\xEF\xBB\xBF";
    echo '<table border="1"><thead><tr>';
    foreach ($headers as $header) {
      echo '<th>' . $h((string)$header) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
      echo '<tr>';
      foreach ($row as $cell) {
        echo '<td>' . $h((string)$cell) . '</td>';
      }
      echo '</tr>';
    }
    echo '</tbody></table>';
  }
}

