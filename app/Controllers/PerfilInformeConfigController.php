<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;

/** Compatibilidad de enlaces antiguos. La elección se hace en cada informe. */
final class PerfilInformeConfigController
{
  public function __construct(private Request $request) {}
  public function handle(): void
  {
    if ($this->request->method() !== 'GET') {
      http_response_code(405);header('Allow: GET');header('Content-Type: text/plain; charset=UTF-8');
      echo 'Esta configuración fue retirada. Elige NIIF o Gerencial en el informe y pulsa Consultar. No se guardó ningún cambio.';return;
    }
    $query=['area_id'=>max(1,(int)$this->request->query('area_id',1)),
      'anio'=>max(1900,min(3000,(int)$this->request->query('anio',date('Y')))),
      'mes'=>max(1,min(12,(int)$this->request->query('mes',date('n')))),
      'modulo'=>'balance'];
    $profile=$this->request->query('income_profile');if(in_array($profile,['niif','gerencial'],true))$query['income_profile']=$profile;
    $base=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/');if($base==='.')$base='';
    header('Cache-Control: no-store');header('Location: '.$base.'/finanzas/estados-financieros?'.http_build_query($query),true,303);
  }
}
