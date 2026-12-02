<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class SmtpMailerService
{
  /**
   * @param array<string,mixed> $config
   */
  public static function send(array $config, string $toEmail, string $subject, string $messageText): void
  {
    $host = trim((string)($config['smtp_host'] ?? ''));
    $port = (int)($config['smtp_port'] ?? 587);
    $enc = trim((string)($config['smtp_encryption'] ?? 'tls'));
    $username = trim((string)($config['smtp_username'] ?? ''));
    $password = (string)($config['smtp_password'] ?? '');
    $fromEmail = trim((string)($config['from_email'] ?? ''));
    $fromName = trim((string)($config['from_name'] ?? ''));
    if ($host === '' || $username === '' || $password === '' || $fromEmail === '') {
      throw new RuntimeException('Configuracion SMTP incompleta.');
    }
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
      throw new RuntimeException('Correo destino invalido.');
    }

    $transportHost = $enc === 'ssl' ? ('ssl://' . $host) : $host;
    $socket = @fsockopen($transportHost, $port, $errno, $errstr, 20.0);
    if (!is_resource($socket)) {
      throw new RuntimeException('No se pudo conectar al servidor SMTP: ' . $errstr);
    }
    stream_set_timeout($socket, 20);

    try {
      self::expect($socket, [220]);
      self::command($socket, 'EHLO localhost', [250]);
      if ($enc === 'tls') {
        self::command($socket, 'STARTTLS', [220]);
        $ok = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($ok !== true) {
          throw new RuntimeException('No se pudo iniciar canal TLS con SMTP.');
        }
        self::command($socket, 'EHLO localhost', [250]);
      }
      self::command($socket, 'AUTH LOGIN', [334]);
      self::command($socket, base64_encode($username), [334]);
      self::command($socket, base64_encode($password), [235]);
      self::command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
      self::command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
      self::command($socket, 'DATA', [354]);

      $subjectSafe = function_exists('mb_encode_mimeheader')
        ? mb_encode_mimeheader($subject, 'UTF-8', 'B')
        : ('=?UTF-8?B?' . base64_encode($subject) . '?=');
      $fromHeaderName = '';
      if ($fromName !== '') {
        $fromHeaderName = function_exists('mb_encode_mimeheader')
          ? (mb_encode_mimeheader($fromName, 'UTF-8', 'B') . ' ')
          : ('=?UTF-8?B?' . base64_encode($fromName) . '?= ');
      }
      $headers = [
        'Date: ' . date('r'),
        'From: ' . $fromHeaderName . '<' . $fromEmail . '>',
        'To: <' . $toEmail . '>',
        'Subject: ' . $subjectSafe,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
      ];
      $body = str_replace(["\r\n", "\r"], "\n", $messageText);
      $body = preg_replace('/^\./m', '..', $body) ?? $body;
      $payload = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.";
      fwrite($socket, $payload . "\r\n");
      self::expect($socket, [250]);
      self::command($socket, 'QUIT', [221]);
    } finally {
      fclose($socket);
    }
  }

  /**
   * @param resource $socket
   * @param array<int,int> $expectedCodes
   */
  private static function command($socket, string $command, array $expectedCodes): string
  {
    fwrite($socket, $command . "\r\n");
    return self::expect($socket, $expectedCodes);
  }

  /**
   * @param resource $socket
   * @param array<int,int> $expectedCodes
   */
  private static function expect($socket, array $expectedCodes): string
  {
    $response = '';
    $code = 0;
    while (($line = fgets($socket, 2048)) !== false) {
      $response .= $line;
      if (preg_match('/^(\d{3})([\s-])/', $line, $matches) === 1) {
        $code = (int)$matches[1];
        if (($matches[2] ?? ' ') === ' ') {
          break;
        }
      }
    }
    if ($code === 0 || !in_array($code, $expectedCodes, true)) {
      throw new RuntimeException('Respuesta SMTP invalida: ' . trim($response));
    }
    return $response;
  }
}
