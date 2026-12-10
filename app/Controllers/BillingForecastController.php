<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,BillingForecastRepository,BillingAccountHistoryRepository,BillingMonthlyHistoryRepository,BillingClosingResetRepository};
use App\Services\{BillingForecastService as Forecast,BillingAccountHistoryService,BillingMonthlyHistoryService,FinancialAreaScopeService,RequestContextService};
use App\Navigation\DashboardSidebarMenuBuilder;

final class BillingForecastController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/ingresos/facturacion';
    public function __construct(private Request $request){}
    public function handle():void
    {
        $db=Database::connection();$areas=(new AreaRepository($db))->allReadOnly();$area=FinancialAreaScopeService::forcedAreaId($areas);
        $baseYear=RequestContextService::resolvePositiveInt($this->request,'base_year',2026,2023,2198);$targetYear=$baseYear+1;
        $profile=RequestContextService::resolveIncomeProfile($this->request);$repo=new BillingForecastRepository($db);$versions=$repo->versions($area,$baseYear);
        $expected=(int)($versions[0]['id']??0);$plan=$versions[0]['plan']??Forecast::defaults($baseYear);$calculation=$versions[0]['calculation']??Forecast::calculate($plan);$readOnly=false;$error='';
        if(!$versions&&$this->request->method()==='GET'){
            $import=BillingMonthlyHistoryService::propose($plan,(new BillingMonthlyHistoryRepository($db))->read($area,$baseYear));$plan=$import['plan'];$calculation=Forecast::calculate($plan);
        }
        $version=$this->request->query('version','');if($version!==''){
            foreach($versions as$v)if((string)$v['id']===(string)$version){$plan=$v['plan'];$calculation=$v['calculation'];$readOnly=true;break;}
            if(!$readOnly){http_response_code(404);echo 'Versión no encontrada.';return;}
        }
        $plan=Forecast::validate($plan,$baseYear); // Completa el quinto año sin guardar ni alterar versiones anteriores.
        $_SESSION['billing_forecast_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['billing_forecast_csrf'];
        $json=str_contains((string)$this->request->server('HTTP_ACCEPT',''),'application/json');
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        $url=$base.self::PATH.'?'.http_build_query(['area_id'=>$area,'base_year'=>$baseYear,'income_profile'=>$profile]);
        if($this->request->method()==='POST'){
            try{
                if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');
                $token=$this->request->post('csrf');if(!is_string($token)||!hash_equals($csrf,$token))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $raw=$this->request->post('payload','');if(!is_string($raw)||strlen($raw)>500000)throw new \InvalidArgumentException('Propuesta demasiado extensa.');
                $decoded=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($decoded))throw new \InvalidArgumentException('Propuesta inválida.');
                $plan=Forecast::validate($decoded,$baseYear);$action=$this->request->post('action');
                if(in_array($action,['reset_closing','restore_closing'],true)){
                    $exp=$this->request->post('expected');if($json||!is_scalar($exp)||filter_var($exp,FILTER_VALIDATE_INT)===false)throw new \InvalidArgumentException('Versión inválida.');
                    $id=(new BillingClosingResetRepository($db))->run($area,$baseYear,(int)$exp,$action==='restore_closing');header('Location: '.$url.'&saved='.$id.'&tab=history',true,303);return;
                }
                if($action==='import_billing'){
                    if(!$json)throw new \InvalidArgumentException('Importación inválida.');
                    $import=BillingMonthlyHistoryService::propose($plan,(new BillingMonthlyHistoryRepository($db))->read($area,$baseYear));header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($import,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                if($action==='import_account'){
                    if(!$json)throw new \InvalidArgumentException('Importación inválida.');
                    $import=BillingAccountHistoryService::fill($plan,(new BillingAccountHistoryRepository($db))->read($area,$baseYear,$profile));header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($import,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                if($action==='import_csv'){
                    if(!$json)throw new \InvalidArgumentException('Importación inválida.');$file=$this->request->allFiles()['file']??null;
                    if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||($file['size']??0)>1048576||strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION))!=='csv'||!is_uploaded_file($file['tmp_name']))throw new \InvalidArgumentException('Selecciona un CSV de máximo 1 MB.');
                    $import=Forecast::csv($file['tmp_name'],$plan,$this->request->post('overwrite')==='1');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($import,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                $calculation=Forecast::calculate($plan);
                if($action==='calculate'){
                    if(!$json)throw new \InvalidArgumentException('Cálculo inválido.');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($calculation,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                if($json||!in_array($action,['save','adopt'],true))throw new \InvalidArgumentException('Acción inválida.');
                $exp=$this->request->post('expected');if(!is_scalar($exp)||filter_var($exp,FILTER_VALIDATE_INT)===false||(int)$exp<0)throw new \InvalidArgumentException('Versión esperada inválida.');
                if($action==='adopt'&&($calculation['selected']['annual']===null||in_array(null,$calculation['selected']['budget_months'],true)||mb_strlen($plan['foundation'])<8))throw new \InvalidArgumentException('Para guardar el presupuesto seleccionado, completa sus doce meses calculados y explica el fundamento (mínimo 8 caracteres).');
                $id=$repo->append($area,$baseYear,$plan,$calculation,(int)$exp,$action==='adopt');$returnTab=$this->request->post('return_tab','history');if(!in_array($returnTab,['history','forecasts','seasonality','academy','versions'],true))$returnTab='history';header('Location: '.$url.'&saved='.$id.'&tab='.$returnTab,true,303);return;
            }catch(\Throwable $e){
                if($json){http_response_code(422);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);return;}
                http_response_code(422);$error=$e->getMessage();if(isset($exp)&&is_scalar($exp)&&filter_var($exp,FILTER_VALIDATE_INT)!==false)$expected=(int)$exp;
            }
        }
        if(!$readOnly)$calculation=Forecast::calculate($plan);
        $confirmed=$error===''&&!$readOnly&&$expected>0&&(string)$this->request->query('saved','')===(string)$expected;
        $adopted=$repo->latestAdopted($area,$baseYear);
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($baseYear,12,$area,0,'','informe_anio','','','',$profile,$area,$targetYear);
        header('Cache-Control: no-store');require dirname(__DIR__).'/Views/finanzas/facturacion_pronosticos.php';
    }
}
