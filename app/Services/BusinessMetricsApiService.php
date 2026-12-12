<?php
declare(strict_types=1);
namespace App\Services;

final class BusinessMetricsApiService
{
    public const URL = 'https://sucasainmobiliaria.com.co/control-servicios-inmobiliarios/public/metrics-api.php';
    public const REPORTS = ['contratos', 'crecimiento', 'costo_entrega_recibo'];
    public function __construct(private string $token, private ?\Closure $transport = null) { BusinessMetricsCredentialStore::validate($token); }
    public function report(string $report, int $year, ?int $month = null): array
    {
        if (!in_array($report, self::REPORTS, true) || $year < 2000 || $year > 2100 || ($month !== null && ($month < 1 || $month > 12))) throw new \InvalidArgumentException('Período o reporte inválido.');
        $query = ['reporte'=>$report] + ($month === null ? ['anio'=>$year] : ['mes'=>sprintf('%04d-%02d', $year, $month)]);
        if ($report === 'contratos') $query['detalle'] = 1;
        $url = self::URL.'?'.http_build_query($query);
        if ($this->transport) [$status, $body] = ($this->transport)($url, $this->token);
        else {
            if (!function_exists('curl_init')) throw new \RuntimeException('El servidor necesita cURL para conectar la API.');
            $curl = curl_init($url); $body = '';
            curl_setopt_array($curl, [CURLOPT_HTTPHEADER=>['X-Api-Key: '.$this->token, 'Accept: application/json'], CURLOPT_FOLLOWLOCATION=>false, CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>30, CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_WRITEFUNCTION=>static function($handle, string $chunk) use (&$body): int { if (strlen($body)+strlen($chunk)>8*1024*1024) return 0; $body.=$chunk; return strlen($chunk); }]);
            $ok = curl_exec($curl); $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE); curl_close($curl);
            if ($ok === false) throw new \RuntimeException('No se pudo consultar Servicios Inmobiliarios. Intenta actualizar nuevamente.');
        }
        try { $payload = json_decode($body, true, 64, JSON_THROW_ON_ERROR); } catch (\Throwable) { throw new \RuntimeException('La API no devolvió un reporte válido.'); }
        if ($status !== 200 || ($payload['success'] ?? false) !== true) {
            $code = $payload['data']['error_code'] ?? '';
            throw new \RuntimeException(match(true) { $status===401=>'La API rechazó el token de conexión.', $status===503=>'La API todavía no tiene un token activo.', $code==='invalid_period'=>'El período no está disponible en el origen; no se pueden consultar meses futuros.', default=>'Servicios Inmobiliarios no pudo entregar el reporte solicitado.' });
        }
        $data = $payload['data'] ?? null;
        if (!is_array($data) || ($data['reporte'] ?? '') !== $report || !is_array($data['periodo'] ?? null)) throw new \RuntimeException('La API devolvió un reporte inesperado.');
        if ($report==='contratos' && (!is_array($data['resumen']??null) || !is_array($data['mensual']??null) || !is_array($data['detalle']??null))) throw new \RuntimeException('El reporte de contratos está incompleto.');
        if ($report==='crecimiento' && (!is_array($data['types']??null) || !is_array($data['trend']??null) || !is_array($data['portfolio']??null))) throw new \RuntimeException('El reporte de aumentos está incompleto.');
        if ($report==='costo_entrega_recibo' && (!is_array($data['resumen']??null) || !is_array($data['mensual']??null))) throw new \RuntimeException('El reporte de costos está incompleto.');
        return ['generated_at'=>$payload['generado']??null, 'data'=>$data];
    }
    public function snapshot(int $year, ?int $month): array
    {
        $out = ['reports'=>[], 'errors'=>[], 'endings_available'=>false];
        foreach (self::REPORTS as $report) {
            try { $out['reports'][$report] = $this->report($report, $year, $month); }
            catch (\RuntimeException $error) { if ($report==='contratos') throw $error; $out['errors'][] = ($report==='crecimiento'?'Aumentos: ':'Costos: ').$error->getMessage(); }
        }
        $out['statistics']=BusinessNewDealsStatisticsService::build($out['reports']['contratos']['data'],$out['reports']['costo_entrega_recibo']['data']??null);
        $out['queried_at']=(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format(DATE_ATOM);
        return $out;
    }
}
