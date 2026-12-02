<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class UploadValidationService
{
  public static function requireUploadedFile(?array $file, array $allowedExtensions): string
  {
    $uploadError = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
    if ($uploadError !== UPLOAD_ERR_OK) {
      throw new InvalidArgumentException(self::uploadErrorMessage($uploadError));
    }

    $tmpPath = is_array($file) ? (string)($file['tmp_name'] ?? '') : '';
    if ($tmpPath === '' || (!is_uploaded_file($tmpPath) && !is_file($tmpPath))) {
      throw new InvalidArgumentException('Archivo temporal invalido.');
    }

    $fileName = is_array($file) ? (string)($file['name'] ?? '') : '';
    $extension = strtolower((string)pathinfo($fileName, PATHINFO_EXTENSION));
    if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
      throw new InvalidArgumentException('El archivo debe tener extension: .' . implode(', .', $allowedExtensions));
    }

    return $tmpPath;
  }

  private static function uploadErrorMessage(int $code): string
  {
    return match ($code) {
      UPLOAD_ERR_INI_SIZE => 'El archivo excede el limite de tamano permitido por el servidor.',
      UPLOAD_ERR_FORM_SIZE => 'El archivo excede el limite de tamano permitido por el formulario.',
      UPLOAD_ERR_PARTIAL => 'La carga del archivo quedo incompleta.',
      UPLOAD_ERR_NO_FILE => 'Debes seleccionar un archivo para continuar.',
      UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene directorio temporal configurado.',
      UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo temporal en disco.',
      UPLOAD_ERR_EXTENSION => 'La carga fue bloqueada por una extension del servidor.',
      default => 'No fue posible procesar el archivo cargado.',
    };
  }
}
