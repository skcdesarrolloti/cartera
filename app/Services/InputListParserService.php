<?php

declare(strict_types=1);

namespace App\Services;

final class InputListParserService
{
  public static function parseInts(string $value, int $min = 1, int $max = 9999, int $maxItems = 24): array
  {
    if (trim($value) === '') {
      return [];
    }
    $parts = preg_split('/[,\s;]+/', $value) ?: [];
    $out = [];
    foreach ($parts as $part) {
      $number = (int)trim($part);
      if ($number >= $min && $number <= $max) {
        $out[$number] = true;
      }
      if (count($out) >= $maxItems) {
        break;
      }
    }
    return array_keys($out);
  }

  public static function parsePrefixes(string $value, int $maxItems = 12): array
  {
    if (trim($value) === '') {
      return [];
    }
    $parts = preg_split('/[,\s;]+/', $value) ?: [];
    $out = [];
    foreach ($parts as $part) {
      $digits = preg_replace('/\D+/', '', trim($part)) ?? '';
      if ($digits === '') {
        continue;
      }
      $prefix = substr($digits, 0, 4);
      $out[$prefix] = true;
      if (count($out) >= $maxItems) {
        break;
      }
    }
    return array_keys($out);
  }
}
