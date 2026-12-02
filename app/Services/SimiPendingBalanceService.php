<?php
declare(strict_types=1);
namespace App\Services;

use RuntimeException;

/** Recepción y comparación en memoria. Nunca completa patrimonio ni persiste saldos. */
final class SimiPendingBalanceService
{
    public const MAX_BYTES = 4194304;

    public function inspect(string $path, string $extension, string $sheet = ''): array
    {
        return $this->fromWorkbook($this->readWorkbook($path, $extension), $sheet);
    }

    public function readWorkbook(string $path, string $extension): array
    {
        if (!is_file($path) || filesize($path) > self::MAX_BYTES) throw new RuntimeException('El archivo debe existir y pesar como máximo 4 MB.');
        if (strtolower($extension) === 'xls') {
            require_once dirname(__DIR__).'/Support/Vendor/SimpleXLS/SimpleXLS.php';
            $xls = \Shuchkin\SimpleXLS::parseFile($path);
            if (!$xls) throw new RuntimeException('No se pudo leer el XLS original. Comprueba que sea una exportación Excel de SIMI sin contraseña.');
            $book = [];
            foreach ($xls->sheetNames() as $index => $name) {
                if (count($book) >= 10) throw new RuntimeException('El archivo contiene demasiadas hojas.');
                $book[$name] = array_map(static function(array $row): array {
                    if (count($row) > 64) throw new RuntimeException('La hoja supera 64 columnas.');
                    // En esta versión del lector BIFF el metadato raw=0 se omite;
                    // t=n sigue distinguiendo el cero numérico de una celda vacía.
                    $values = array_map(static fn(array $cell) => ($cell['t'] ?? '') === 'n'
                        ? ($cell['raw'] ?? 0) : ($cell['value'] ?? ''), $row);
                    return array_combine(range(1, count($values)), $values);
                }, $xls->rowsEx($index, 5001));
            }
        } elseif (strtolower($extension) === 'xlsx') {
            $book = XlsxReaderService::readUploadedSheets($path);
        } else throw new RuntimeException('Adjunta el original XLS o XLSX de SIMI.');
        return $book;
    }

    public function fromWorkbook(array $book, string $sheet = ''): array
    {
        if (count($book) > 10 || $book === []) throw new RuntimeException('No se encontraron hojas válidas.');
        $names = array_map('strval', array_keys($book));
        if ($sheet === '') {
            if (count($book) !== 1) throw new RuntimeException('Hay varias hojas. Escribe el nombre exacto de la hoja SIMI que deseas revisar.');
            $sheet = $names[0];
        }
        if (!isset($book[$sheet])) throw new RuntimeException('La hoja indicada no existe en el archivo.');
        if (count($book[$sheet]) > 5000) throw new RuntimeException('La hoja supera 5.000 filas; divide la exportación.');
        $adapted = (new OriginalBalanceFormatService())->adapt([$sheet => $book[$sheet]]);
        $format = $adapted['formats'][$sheet] ?? [];
        if (isset($format['error'])) throw new RuntimeException($format['error']);
        if (($format['format'] ?? '') !== 'Balance con cuenta distribuida en columnas') {
            throw new RuntimeException('No se reconoció el balance original SIMI con Cuenta, Nombre y meses con año. No se infieren fechas.');
        }
        $rows = $adapted['workbook'][$sheet];
        $header = array_shift($rows); $columns = []; $periods = [];
        $months = ['enero'=>1,'febrero'=>2,'marzo'=>3,'abril'=>4,'mayo'=>5,'junio'=>6,'julio'=>7,'agosto'=>8,'septiembre'=>9,'setiembre'=>9,'octubre'=>10,'noviembre'=>11,'diciembre'=>12];
        foreach ($header as $column => $label) {
            if ($column < 3) continue;
            if (!preg_match('/^([a-z]+)\s+de\s+(20\d{2})$/i', trim((string)$label), $match) || !isset($months[strtolower($match[1])])) {
                throw new RuntimeException('Los encabezados deben identificar mes y año, por ejemplo Octubre de 2026.');
            }
            $year = (int)$match[2]; $month = $months[strtolower($match[1])]; $key = sprintf('%04d-%02d', $year, $month);
            if (isset($periods[$key])) throw new RuntimeException('Hay un mes repetido en el encabezado.');
            $columns[$column] = $key; $periods[$key] = ['year'=>$year,'month'=>$month];
        }
        if ($periods === [] || count($periods) > 24) throw new RuntimeException('No se reconocieron entre uno y 24 meses.');
        $accounts = [];
        foreach ($rows as $offset => $row) {
            $code = trim((string)($row[1] ?? '')); $name = trim((string)($row[2] ?? ''));
            if ($code === '' && $name === '') continue;
            if (!preg_match('/^[123]\d{0,19}$/', $code)) throw new RuntimeException('Cuenta no válida para balance: '.$code.'. Solo se reciben clases 1, 2 y 3.');
            if (isset($accounts[$code])) throw new RuntimeException('Cuenta repetida en el archivo: '.$code.'. No se sumaron sus filas.');
            $values = [];
            foreach ($columns as $column => $key) {
                $value = trim((string)($row[$column] ?? ''));
                if ($value === '') { $values[$key] = null; continue; }
                if (!is_numeric($value) || !is_finite((float)$value) || abs((float)$value) > 1e14) throw new RuntimeException('Importe no válido en '.$code.' para '.$key.'.');
                $values[$key] = round((float)$value, 2);
            }
            $accounts[$code] = ['code'=>$code,'name'=>$name,'values'=>$values,'source_row'=>(int)($format['source_header_row'] ?? 0)+$offset+1];
        }
        if ($accounts === []) throw new RuntimeException('No se encontraron cuentas de balance.');
        foreach ($accounts as $code => &$account) {
            $account['kind'] = 'Detalle';
            foreach ($accounts as $other => $_) if ((string)$other !== (string)$code && str_starts_with((string)$other, (string)$code)) { $account['kind'] = 'Padre'; break; }
        }
        unset($account);
        ksort($accounts, SORT_STRING); ksort($periods, SORT_STRING);
        foreach ($periods as $key => &$period) {
            $totals = [1=>0.0,2=>0.0,3=>0.0]; $missing = 0; $details = 0; $parentDifferences = [];
            foreach ($accounts as $code => $account) {
                if ($account['kind'] !== 'Detalle') continue;
                $details++; $value = $account['values'][$key];
                if ($value === null) $missing++; else $totals[(int)substr((string)$code,0,1)] += $value;
            }
            foreach ([1,2,3] as $class) {
                if (!isset($accounts[$class]) || $accounts[$class]['values'][$key] === null) throw new RuntimeException('Falta el total de la clase '.$class.' en '.$key.'.');
                $delta = round($totals[$class]-$accounts[$class]['values'][$key],2);
                if (abs($delta) > 0.01) $parentDifferences[$class] = $delta;
            }
            $period += ['assets'=>round($totals[1],2),'liabilities'=>round($totals[2],2),'equity'=>round($totals[3],2),
                'difference'=>round($totals[1]-$totals[2]-$totals[3],2),'missing'=>$missing,'details'=>$details,
                'parent_differences'=>$parentDifferences,'status'=>'Pendiente de conciliar con P&G'];
        }
        unset($period);
        return ['version'=>1,'kind'=>'balance','sheet'=>$sheet,'format'=>$format,'periods'=>$periods,'accounts'=>$accounts,
            'status'=>'Pendiente de conciliar con P&G','note'=>'La diferencia no es una utilidad calculada. No se suma, reemplaza ni traslada la cuenta 36050501.'];
    }

    public function compare(array $draft, array $existing): array
    {
        $out = [];
        foreach ($draft['periods'] as $period => $cut) {
            foreach ($draft['accounts'] as $code => $account) {
                $key = $code.'|'.$cut['year'].'|'.$cut['month']; $old = $existing[$key] ?? null;
                $before = isset($old['resultado']) && is_numeric($old['resultado']) ? (float)$old['resultado'] : null;
                $value = $account['values'][$period];
                $out[] = ['period'=>$period,'code'=>(string)$code,'name'=>$account['name'],'kind'=>$account['kind'],'value'=>$value,'before'=>$before,
                    'delta'=>$before !== null && $value !== null ? round($value-$before,2) : null,
                    'state'=>$value === null ? 'Sin dato en original' : ($before === null ? 'Sin dato actual' : (abs($value-$before)>0.009?'Valor distinto':'Coincide'))];
            }
            foreach ($existing as $row) {
                $code = (string)$row['cuenta_aux'];
                $classes=($draft['kind']??'balance')==='pyg'?['4','5','6','7']:['1','2','3'];
                if ((int)$row['anio'] !== $cut['year'] || (int)$row['mes'] !== $cut['month'] || !in_array(substr($code,0,1),$classes,true) || isset($draft['accounts'][$code])) continue;
                $out[] = ['period'=>$period,'code'=>$code,'name'=>'Solo en datos actuales; revisar origen','kind'=>'Fuera del original','value'=>null,
                    'before'=>isset($row['resultado'])?(float)$row['resultado']:null,'delta'=>null,'state'=>'Solo en actual'];
            }
        }
        return $out;
    }
}
