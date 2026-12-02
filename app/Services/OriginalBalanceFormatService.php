<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Adapta en memoria exportaciones contables; no lee rutas ni persiste archivos. */
final class OriginalBalanceFormatService
{
  public function adapt(array $workbook): array
  {
    $result = ['workbook' => [], 'formats' => []];
    foreach ($workbook as $sheet => $rows) {
      try {
        $one = $this->adaptSheets([$sheet => $rows]);
        $result['workbook'][$sheet] = $one['workbook'][$sheet];
        $result['formats'] += $one['formats'];
      } catch (RuntimeException $e) {
        $result['workbook'][$sheet] = $rows;
        $result['formats'][$sheet] = ['error' => $e->getMessage()];
      }
    }
    return $result;
  }

  private function adaptSheets(array $workbook): array
  {
    $adapted = $workbook;
    $formats = [];
    foreach ($workbook as $sheet => $sourceRows) {
      if (!is_array($sourceRows)) {
        continue;
      }
      $rows = array_values($sourceRows);
      foreach (array_slice($rows, 0, 40, true) as $headerIndex => $header) {
        if (!is_array($header)) {
          continue;
        }
        $nameColumn = null;
        $accountColumn = null;
        foreach ($header as $column => $label) {
          $label = $this->normalize((string)$label);
          if ($label === 'cuenta') {
            $accountColumn = (int)$column;
          }
          if (in_array($label, ['nombre', 'concepto', 'descripcion'], true)) {
            $nameColumn = (int)$column;
          }
        }
        // Una plantilla con Cuenta/Nombre contiguos ya usa el formato normal.
        if ($accountColumn === null || $nameColumn === null || $nameColumn - $accountColumn < 2) {
          continue;
        }
        $actualColumns = [];
        foreach ($header as $column => $label) {
          if ($this->normalize((string)$label) === 'saldo actual') {
            $actualColumns[] = (int)$column;
          }
        }
        $cutoff = null;
        if ($actualColumns !== []) {
          $cutoff = $this->cutoffFromMovementHeader(array_slice($rows, 0, $headerIndex + 1));
          if ($cutoff === null) {
            throw new RuntimeException('Hoja "' . $sheet . '": se encontro Saldo Actual, pero no una fecha final unica en el encabezado de movimiento. No se puede asignar mes o anio por suposicion.');
          }
        }
        $columns = [];
        if ($cutoff !== null) {
          // Los movimientos y el saldo anterior no son saldos mensuales del corte.
          $columns[$actualColumns[0]] = $this->monthName($cutoff['month']) . ' de ' . $cutoff['year'];
        } else {
          foreach ($header as $column => $label) {
            if ((int)$column > $nameColumn && trim((string)$label) !== '') {
              $columns[(int)$column] = (string)$label;
            }
          }
        }
        if ($columns === []) {
          continue;
        }
        $output = [array_combine(range(1, 2 + count($columns)), ['cuenta_aux', 'nombre', ...array_values($columns)])];
        foreach (array_slice($rows, $headerIndex + 1, null, true) as $rowIndex => $row) {
          if (!is_array($row) || !array_filter($row, static fn($value): bool => trim((string)$value) !== '')) {
            continue;
          }
          $codes = [];
          for ($column = $accountColumn; $column < $nameColumn; $column++) {
            $value = trim((string)($row[$column] ?? ''));
            if (preg_match('/^\d{1,20}$/', $value) === 1) {
              $codes[$value] = true;
            } elseif ($value !== '' && $value !== '-') {
              throw new RuntimeException('Hoja "' . $sheet . '", fila leida ' . ($rowIndex + 1) . ': contenido no reconocido en las columnas de cuenta. Revisa el formato original.');
            }
          }
          if (count($codes) > 1) {
            throw new RuntimeException('Hoja "' . $sheet . '", fila leida ' . ($rowIndex + 1) . ': varias cuentas en la misma fila. No se eligio ninguna automaticamente.');
          }
          $code = $codes === [] ? '' : (string)array_key_first($codes);
          if ($cutoff !== null && count($actualColumns) > 1) {
            $filled = [];
            foreach ($actualColumns as $column) {
              $value = trim((string)($row[$column] ?? ''));
              if ($value !== '') {
                $filled[$value] = true;
              }
            }
            if (count($filled) > 1) {
              throw new RuntimeException('Hoja "' . $sheet . '", fila leida ' . ($rowIndex + 1) . ': las columnas Saldo Actual contienen valores diferentes.');
            }
            $values = [$filled === [] ? '' : (string)array_key_first($filled)];
          } else {
            $values = array_map(static fn($column): string => (string)($row[$column] ?? ''), array_keys($columns));
          }
          $cells = [$code, (string)($row[$nameColumn] ?? ''), ...$values];
          $output[] = array_combine(range(1, count($cells)), $cells);
        }
        $adapted[$sheet] = $output;
        $formats[(string)$sheet] = ['format' => $cutoff !== null ? 'Balance de prueba con saldo actual' : 'Balance con cuenta distribuida en columnas',
          'cutoff' => $cutoff, 'source_header_row' => $headerIndex + 1];
        break;
      }
    }
    return ['workbook' => $adapted, 'formats' => $formats];
  }

  private function cutoffFromMovementHeader(array $rows): ?array
  {
    $dates = [];
    foreach ($rows as $row) {
      foreach ((array)$row as $cell) {
        $text = $this->normalize((string)$cell);
        if (!str_contains($text, 'movimiento')) {
          continue;
        }
        preg_match_all('/\b(\d{1,2})[\/-](\d{1,2})[\/-](20\d{2})\b/', $text, $matches, PREG_SET_ORDER);
        if (count($matches) < 2) {
          continue;
        }
        $start = $matches[0];
        $end = $matches[count($matches) - 1];
        if (!checkdate((int)$start[2], (int)$start[1], (int)$start[3]) || !checkdate((int)$end[2], (int)$end[1], (int)$end[3])) {
          throw new RuntimeException('El encabezado de movimiento contiene una fecha no valida.');
        }
        $endIso = sprintf('%04d-%02d-%02d', $end[3], $end[2], $end[1]);
        $startIso = sprintf('%04d-%02d-%02d', $start[3], $start[2], $start[1]);
        if ($startIso > $endIso) {
          throw new RuntimeException('La fecha inicial del movimiento es posterior a su fecha final.');
        }
        $dates[$endIso] = ['year' => (int)$end[3], 'month' => (int)$end[2], 'day' => (int)$end[1]];
      }
    }
    return count($dates) === 1 ? array_values($dates)[0] : null;
  }

  private function normalize(string $text): string
  {
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    return trim(strtolower(preg_replace('/\s+/', ' ', is_string($ascii) ? $ascii : $text) ?? $text));
  }

  private function monthName(int $month): string
  {
    return [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
      7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'][$month];
  }
}
