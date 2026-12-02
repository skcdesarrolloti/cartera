<?php

declare(strict_types=1);

namespace App\Services;

final class CsvResponseService
{
  public static function download(string $fileName, array $headers, array $rows, int $maxRows = 20000): void
  {
    $safeName = preg_replace('/[^A-Za-z0-9_\-.]+/', '_', $fileName) ?? 'export.csv';
    if (!str_ends_with(strtolower($safeName), '.csv')) {
      $safeName .= '.csv';
    }
    if ($maxRows <= 0) {
      $maxRows = 20000;
    }
    if ($maxRows > 100000) {
      $maxRows = 100000;
    }
    $sourceCount = count($rows);
    if ($sourceCount > $maxRows) {
      $rows = array_slice($rows, 0, $maxRows);
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
    header('X-Export-Row-Limit: ' . (string)$maxRows);
    header('X-Export-Row-Count: ' . (string)count($rows));
    header('X-Export-Truncated: ' . ($sourceCount > $maxRows ? '1' : '0'));
    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');
    if ($out === false) {
      return;
    }

    fputcsv($out, $headers, ';');
    foreach ($rows as $row) {
      fputcsv($out, $row, ';');
    }
    fclose($out);
  }
}
