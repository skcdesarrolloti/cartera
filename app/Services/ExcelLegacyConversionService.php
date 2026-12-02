<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class ExcelLegacyConversionService
{
  public static function toXlsxIfNeeded(string $filePath, string $extension): array
  {
    $normalizedExt = strtolower(trim($extension));
    if ($normalizedExt !== 'xls') {
      return [
        'path' => $filePath,
        'extension' => $normalizedExt,
        'cleanup' => false,
      ];
    }

    if (!is_file($filePath)) {
      throw new RuntimeException('No se encontro el archivo XLS para convertir.');
    }

    $tempBase = tempnam(sys_get_temp_dir(), 'xls2xlsx_');
    if (!is_string($tempBase) || $tempBase === '') {
      throw new RuntimeException('No se pudo crear archivo temporal para conversion XLS.');
    }
    @unlink($tempBase);
    $xlsxPath = $tempBase . '.xlsx';

    $converted = false;
    $converted = self::convertViaLibreOffice($filePath, $xlsxPath);
    if (!$converted && PHP_OS_FAMILY === 'Windows' && class_exists('COM')) {
      $converted = self::convertViaPhpCom($filePath, $xlsxPath);
    }
    if (!$converted && PHP_OS_FAMILY === 'Windows') {
      $converted = self::convertViaPowerShell($filePath, $xlsxPath);
    }
    if (!$converted) {
      @unlink($xlsxPath);
      throw new RuntimeException('No fue posible convertir el archivo XLS en el servidor. Intenta subir el archivo en XLSX o CSV.');
    }

    if (!is_file($xlsxPath)) {
      throw new RuntimeException('La conversion XLS no genero un archivo XLSX valido.');
    }

    return [
      'path' => $xlsxPath,
      'extension' => 'xlsx',
      'cleanup' => true,
    ];
  }

  private static function convertViaPhpCom(string $inputPath, string $outputPath): bool
  {
    $excel = null;
    $workbook = null;
    try {
      $excel = new \COM('Excel.Application');
      $excel->Visible = false;
      $excel->DisplayAlerts = false;
      $workbook = $excel->Workbooks->Open($inputPath);
      $xlOpenXMLWorkbook = 51; // xlsx
      $workbook->SaveAs($outputPath, $xlOpenXMLWorkbook);
      $workbook->Close(false);
      $excel->Quit();
      return is_file($outputPath);
    } catch (\Throwable) {
      return false;
    } finally {
      if (is_object($workbook)) {
        try {
          $workbook->Close(false);
        } catch (\Throwable) {
        }
      }
      if (is_object($excel)) {
        try {
          $excel->Quit();
        } catch (\Throwable) {
        }
      }
      if (function_exists('com_release')) {
        if (is_object($workbook)) {
          @\com_release($workbook);
        }
        if (is_object($excel)) {
          @\com_release($excel);
        }
      }
    }
  }

  private static function convertViaPowerShell(string $inputPath, string $outputPath): bool
  {
    $scriptPath = tempnam(sys_get_temp_dir(), 'xls2xlsx_ps1_');
    if (!is_string($scriptPath) || $scriptPath === '') {
      return false;
    }
    $psPath = $scriptPath . '.ps1';
    @unlink($scriptPath);
    $script = <<<'PS1'
param(
  [Parameter(Mandatory=$true)][string]$InputPath,
  [Parameter(Mandatory=$true)][string]$OutputPath
)
$excel = $null
$workbook = $null
try {
  $excel = New-Object -ComObject Excel.Application
  $excel.Visible = $false
  $excel.DisplayAlerts = $false
  $workbook = $excel.Workbooks.Open($InputPath)
  $workbook.SaveAs($OutputPath, 51)
  $workbook.Close($false)
  $excel.Quit()
  exit 0
} catch {
  try { if ($workbook -ne $null) { $workbook.Close($false) } } catch {}
  try { if ($excel -ne $null) { $excel.Quit() } } catch {}
  exit 1
}
PS1;
    file_put_contents($psPath, $script);
    $command = 'powershell -NoProfile -ExecutionPolicy Bypass -File '
      . escapeshellarg($psPath)
      . ' -InputPath ' . escapeshellarg($inputPath)
      . ' -OutputPath ' . escapeshellarg($outputPath);
    $output = [];
    $exitCode = 1;
    @exec($command, $output, $exitCode);
    @unlink($psPath);
    return $exitCode === 0 && is_file($outputPath);
  }

  private static function convertViaLibreOffice(string $inputPath, string $outputPath): bool
  {
    $soffice = self::resolveSofficeBinary();
    if ($soffice === '') {
      return false;
    }

    $outputDir = dirname($outputPath);
    if (!is_dir($outputDir)) {
      return false;
    }

    $command = escapeshellarg($soffice)
      . ' --headless --convert-to xlsx --outdir '
      . escapeshellarg($outputDir) . ' '
      . escapeshellarg($inputPath);
    $lines = [];
    $exitCode = 1;
    @exec($command, $lines, $exitCode);
    if ($exitCode !== 0) {
      return false;
    }

    $convertedPath = $outputDir . DIRECTORY_SEPARATOR . pathinfo($inputPath, PATHINFO_FILENAME) . '.xlsx';
    if (!is_file($convertedPath)) {
      return false;
    }
    if (strtolower(realpath($convertedPath) ?: '') !== strtolower(realpath($outputPath) ?: '')) {
      @copy($convertedPath, $outputPath);
      @unlink($convertedPath);
    }
    return is_file($outputPath);
  }

  private static function resolveSofficeBinary(): string
  {
    $candidates = [
      'soffice',
      'libreoffice',
      'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
      'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
    ];
    foreach ($candidates as $candidate) {
      if (str_contains($candidate, '\\')) {
        if (is_file($candidate)) {
          return $candidate;
        }
        continue;
      }
      $check = stripos(PHP_OS_FAMILY, 'Windows') === 0
        ? 'where ' . escapeshellarg($candidate)
        : 'command -v ' . escapeshellarg($candidate);
      $out = [];
      $code = 1;
      @exec($check, $out, $code);
      if ($code === 0) {
        return $candidate;
      }
    }
    return '';
  }
}
