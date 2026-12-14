<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

final class XlsxReaderService
{
  /** Lee exclusivamente el XLSX recibido, sin buscar scripts legacy fuera del modulo. */
  public static function readUploadedSheets(string $xlsxPath): array
  {
    if (!is_file($xlsxPath)) {
      throw new RuntimeException('No se encontro el archivo subido para validar.');
    }
    return self::readSheetsFromZip($xlsxPath);
  }

  /** Celdas tipadas y fórmulas identificadas: permite importar bases sin ejecutar el libro. */
  public static function readInputSheet(string $xlsxPath,string $wanted):array
  {
    if(!class_exists(ZipArchive::class)||!is_file($xlsxPath))throw new RuntimeException('No se puede leer el archivo XLSX.');
    $zip=new ZipArchive();if($zip->open($xlsxPath)!==true)throw new RuntimeException('XLSX inválido.');
    try{
      if($zip->numFiles>1000)throw new RuntimeException('El libro contiene demasiados componentes.');$size=0;for($i=0;$i<$zip->numFiles;$i++){$stat=$zip->statIndex($i);$size+=(int)$stat['size'];if($size>20000000)throw new RuntimeException('El libro descomprimido supera 20 MB.');}
      $map=self::resolveSheetMap($zip);$norm=static fn($v)=>strtolower((string)iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$v));$path=null;$name='';foreach($map as$n=>$p)if($norm($n)===$norm($wanted)){$path=$p;$name=$n;break;}if($path===null)throw new RuntimeException('Falta la hoja '.$wanted.'.');
      $xml=$zip->getFromName($path);if(!is_string($xml)||strlen($xml)>5000000)throw new RuntimeException('Hoja demasiado extensa.');$doc=self::safeXmlLoad($xml);if(!$doc)throw new RuntimeException('Hoja XLSX inválida.');$doc->registerXPathNamespace('a','http://schemas.openxmlformats.org/spreadsheetml/2006/main');$strings=self::loadSharedStrings($zip);$out=[];
      foreach($doc->xpath('//a:sheetData/a:row/a:c')as$c){$attrs=$c->attributes();$ref=(string)$attrs['r'];if(!preg_match('/^([A-Z]+)([1-9][0-9]*)$/D',$ref,$match))continue;if((int)$match[2]>2000)throw new RuntimeException('Máximo 2.000 filas en la hoja de entrada.');$type=(string)($attrs['t']??'');$raw=self::extractCellValue($c,$type,$strings);$c->registerXPathNamespace('a','http://schemas.openxmlformats.org/spreadsheetml/2006/main');$formula=$c->xpath('./a:f');$v=$raw;if(in_array($type,['','n'],true))$v=$raw===''?null:(is_numeric($raw)?(float)$raw:$raw);elseif($type==='b')$v=$raw==='1';$out[$ref]=['value'=>$v,'formula'=>$formula?'='.(string)$formula[0]:null];}
      return ['name'=>$name,'cells'=>$out];
    }finally{$zip->close();}
  }

  /**
   * @return array<mixed>
   */
  public static function readSheets(string $xlsxPath): array
  {
    if (!is_file($xlsxPath)) {
      throw new RuntimeException('No se encontro el archivo XLSX para lectura.');
    }

    if (self::ensureLegacyLibraryLoaded()) {
      $sheets = xlsxReadSheets($xlsxPath);
      if (is_array($sheets)) {
        return $sheets;
      }
    }

    return self::readSheetsFromZip($xlsxPath);
  }

  public static function ensureLegacyLibraryLoaded(): bool
  {
    if (function_exists('xlsxReadSheets')) {
      return true;
    }
    if (!defined('SYNC_4142_ALLOW_INCLUDE')) {
      define('SYNC_4142_ALLOW_INCLUDE', true);
    }

    foreach (self::legacyLibraryCandidates() as $candidate) {
      if (!is_file($candidate)) {
        continue;
      }
      require_once $candidate;
      if (function_exists('xlsxReadSheets')) {
        return true;
      }
    }

    return false;
  }

  public static function ensureSyncLibraryLoaded(): bool
  {
    if (function_exists('xlsxReadSheets') && function_exists('extractRecords')) {
      return true;
    }
    if (!self::ensureLegacyLibraryLoaded()) {
      return false;
    }
    return function_exists('extractRecords');
  }

  /**
   * @return array<int, string>
   */
  private static function legacyLibraryCandidates(): array
  {
    $base = dirname(__DIR__, 2);
    $parent = dirname($base);
    $grandParent = dirname($parent);
    $roots = [$base, $parent, $grandParent];

    $candidates = [];
    foreach ($roots as $root) {
      if (!is_string($root) || $root === '' || $root === DIRECTORY_SEPARATOR) {
        continue;
      }
      $normalizedRoot = rtrim(str_replace('\\', '/', $root), '/');
      $candidates[] = $normalizedRoot . '/scripts/sync_4142_from_excel.php';
      $candidates[] = $normalizedRoot . '/finanzas/scripts/sync_4142_from_excel.php';
      $candidates[] = $normalizedRoot . '/public/scripts/sync_4142_from_excel.php';
      $candidates[] = $normalizedRoot . '/app/scripts/sync_4142_from_excel.php';
    }

    return array_values(array_unique($candidates));
  }

  /**
   * @return array<mixed>
   */
  private static function readSheetsFromZip(string $xlsxPath): array
  {
    if (!class_exists(ZipArchive::class)) {
      throw new RuntimeException('No se encontro libreria para leer XLSX (ZipArchive).');
    }

    $zip = new ZipArchive();
    if ($zip->open($xlsxPath) !== true) {
      throw new RuntimeException('No fue posible abrir el archivo XLSX.');
    }

    try {
      $sharedStrings = self::loadSharedStrings($zip);
      $sheetMap = self::resolveSheetMap($zip);
      $out = [];
      foreach ($sheetMap as $sheetName => $sheetPath) {
        $xml = $zip->getFromName($sheetPath);
        if (!is_string($xml) || $xml === '') {
          continue;
        }
        $rows = self::parseSheetRows($xml, $sharedStrings);
        if ($rows !== []) {
          $out[$sheetName] = $rows;
        }
      }
      return $out;
    } finally {
      $zip->close();
    }
  }

  /**
   * @return array<int, string>
   */
  private static function loadSharedStrings(ZipArchive $zip): array
  {
    $xml = $zip->getFromName('xl/sharedStrings.xml');
    if (!is_string($xml) || $xml === '') {
      return [];
    }

    $doc = self::safeXmlLoad($xml);
    if (!$doc instanceof SimpleXMLElement) {
      return [];
    }
    $doc->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $stringItems = $doc->xpath('//a:si');
    if (!is_array($stringItems) || $stringItems === []) {
      return [];
    }

    $out = [];
    foreach ($stringItems as $item) {
      $item->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
      $parts = $item->xpath('./a:t');
      if (is_array($parts) && $parts !== []) {
        $out[] = implode('', array_map(static fn($part): string => (string)$part, $parts));
        continue;
      }
      $runs = $item->xpath('./a:r/a:t');
      if (is_array($runs) && $runs !== []) {
        $out[] = implode('', array_map(static fn($run): string => (string)$run, $runs));
        continue;
      }
      $out[] = '';
    }

    return $out;
  }

  /**
   * @return array<string, string>
   */
  private static function resolveSheetMap(ZipArchive $zip): array
  {
    $workbookXml = $zip->getFromName('xl/workbook.xml');
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if (!is_string($workbookXml) || !is_string($relsXml) || $workbookXml === '' || $relsXml === '') {
      return self::fallbackSheetMap($zip);
    }

    $workbook = self::safeXmlLoad($workbookXml);
    $rels = self::safeXmlLoad($relsXml);
    if (!$workbook instanceof SimpleXMLElement || !$rels instanceof SimpleXMLElement) {
      return self::fallbackSheetMap($zip);
    }

    $workbook->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $sheets = $workbook->xpath('//a:sheets/a:sheet');
    if (!is_array($sheets) || $sheets === []) {
      return self::fallbackSheetMap($zip);
    }

    $rels->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
    $relationships = $rels->xpath('//r:Relationship');
    $targetById = [];
    if (is_array($relationships)) {
      foreach ($relationships as $relationship) {
        $attrs = $relationship->attributes();
        $type = (string)($attrs['Type'] ?? '');
        if ($type !== '' && !str_contains($type, '/worksheet')) {
          continue;
        }
        $id = trim((string)($attrs['Id'] ?? ''));
        $target = trim((string)($attrs['Target'] ?? ''));
        if ($id === '' || $target === '') {
          continue;
        }
        $targetById[$id] = self::normalizeRelationshipTarget($target);
      }
    }

    $map = [];
    foreach ($sheets as $sheet) {
      $sheetAttrs = $sheet->attributes();
      $sheetName = trim((string)($sheetAttrs['name'] ?? ''));
      $relAttrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
      $relId = trim((string)($relAttrs['id'] ?? ''));
      if ($sheetName === '') {
        $sheetName = 'Hoja';
      }
      $target = (string)($targetById[$relId] ?? '');
      if ($target === '') {
        continue;
      }
      if (!is_string($zip->getFromName($target))) {
        continue;
      }
      $map[$sheetName] = $target;
    }

    if ($map === []) {
      return self::fallbackSheetMap($zip);
    }

    return $map;
  }

  private static function normalizeRelationshipTarget(string $target): string
  {
    $target = str_replace('\\', '/', trim($target));
    if ($target === '') {
      return '';
    }
    while (str_starts_with($target, '../')) {
      $target = substr($target, 3);
    }
    if (str_starts_with($target, '/')) {
      return ltrim($target, '/');
    }
    if (str_starts_with($target, 'xl/')) {
      return $target;
    }
    return 'xl/' . ltrim($target, '/');
  }

  /**
   * @return array<string, string>
   */
  private static function fallbackSheetMap(ZipArchive $zip): array
  {
    $entries = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
      $name = (string)$zip->getNameIndex($i);
      if ($name === '') {
        continue;
      }
      if (preg_match('#^xl/worksheets/[^/]+\.xml$#i', $name) !== 1) {
        continue;
      }
      $entries[] = str_replace('\\', '/', $name);
    }
    sort($entries, SORT_NATURAL | SORT_FLAG_CASE);

    $map = [];
    foreach ($entries as $index => $entry) {
      $map['Hoja ' . ($index + 1)] = $entry;
    }
    return $map;
  }

  /**
   * @param array<int, string> $sharedStrings
   * @return array<int, array<int, string>>
   */
  private static function parseSheetRows(string $sheetXml, array $sharedStrings): array
  {
    $doc = self::safeXmlLoad($sheetXml);
    if (!$doc instanceof SimpleXMLElement) {
      return [];
    }

    $doc->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $rows = $doc->xpath('//a:sheetData/a:row');
    if (!is_array($rows) || $rows === []) {
      return [];
    }

    $out = [];
    foreach ($rows as $row) {
      $row->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
      $cells = $row->xpath('./a:c');
      if (!is_array($cells) || $cells === []) {
        continue;
      }

      $parsedRow = [];
      $autoColumn = 1;
      foreach ($cells as $cell) {
        $attrs = $cell->attributes();
        $reference = trim((string)($attrs['r'] ?? ''));
        $type = trim((string)($attrs['t'] ?? ''));

        $column = self::columnIndexFromCellReference($reference);
        if ($column <= 0) {
          $column = $autoColumn;
        }
        $autoColumn = $column + 1;

        $value = self::extractCellValue($cell, $type, $sharedStrings);
        $parsedRow[$column] = $value;
      }

      if ($parsedRow !== []) {
        ksort($parsedRow, SORT_NUMERIC);
        $out[] = $parsedRow;
      }
    }

    return $out;
  }

  private static function columnIndexFromCellReference(string $reference): int
  {
    if ($reference === '') {
      return 0;
    }
    if (preg_match('/^([A-Z]+)\d+$/i', $reference, $matches) !== 1) {
      return 0;
    }
    $letters = strtoupper((string)($matches[1] ?? ''));
    if ($letters === '') {
      return 0;
    }

    $index = 0;
    $length = strlen($letters);
    for ($i = 0; $i < $length; $i++) {
      $ord = ord($letters[$i]);
      if ($ord < 65 || $ord > 90) {
        return 0;
      }
      $index = ($index * 26) + ($ord - 64);
    }
    return $index;
  }

  /**
   * @param array<int, string> $sharedStrings
   */
  private static function extractCellValue(SimpleXMLElement $cell, string $type, array $sharedStrings): string
  {
    $cell->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    if ($type === 'inlineStr') {
      $inlineParts = $cell->xpath('./a:is/a:t');
      if (is_array($inlineParts) && $inlineParts !== []) {
        return implode('', array_map(static fn($part): string => (string)$part, $inlineParts));
      }
      $inlineRuns = $cell->xpath('./a:is/a:r/a:t');
      if (is_array($inlineRuns) && $inlineRuns !== []) {
        return implode('', array_map(static fn($run): string => (string)$run, $inlineRuns));
      }
      return '';
    }

    $values = $cell->xpath('./a:v');
    $raw = (is_array($values) && $values !== []) ? trim((string)$values[0]) : '';
    if ($type === 's') {
      $index = is_numeric($raw) ? (int)$raw : -1;
      if ($index >= 0 && $index < count($sharedStrings)) {
        return (string)$sharedStrings[$index];
      }
      return '';
    }

    return $raw;
  }

  private static function safeXmlLoad(string $xml): ?SimpleXMLElement
  {
    $previous = libxml_use_internal_errors(true);
    try {
      $loaded = simplexml_load_string($xml);
      if ($loaded === false) {
        return null;
      }
      return $loaded;
    } finally {
      libxml_clear_errors();
      libxml_use_internal_errors($previous);
    }
  }
}
