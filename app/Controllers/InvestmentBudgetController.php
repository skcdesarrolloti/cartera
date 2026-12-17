<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,BillingForecastRepository,InvestmentDocumentRepository};
use App\Services\{InvestmentBudgetService as Investments,BillingForecastService,FinancialAreaScopeService,RequestContextService};
use App\Navigation\DashboardSidebarMenuBuilder;

final class InvestmentBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/ingresos/inversiones';
    public function __construct(private Request $request){}
    private function reconciliation(\mysqli $db,int $area,int $year,array $config):array
    {
        $cut=(new \DateTimeImmutable('first day of this month',new \DateTimeZone('America/Bogota')))->modify('-1 month')->format('Y-m');
        return \App\Services\InvestmentDecisionService::reconcile($config,(new \App\Repositories\InvestmentPygRepository($db))->read($area,$year),$cut);
    }
    public function handle():void
    {
        header('Cache-Control: no-store');if(!in_array($this->request->method(),['GET','POST'],true)){http_response_code(405);return;}
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());$year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',2027,2024,2199);$profile=RequestContextService::resolveIncomeProfile($this->request);
        $catalog=(new FinancialProjectionRepository($db))->catalog($area);if(!isset($catalog[Investments::ACCOUNT])){http_response_code(404);echo 'La cuenta 42100503 no está disponible.';return;}
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';$context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year-1,'presupuesto_anio'=>$year,'income_profile'=>$profile];$url=$base.self::PATH.'?'.http_build_query($context);
        $files=new InvestmentDocumentRepository($db);$download=$this->request->query('document','');if($download!==''){if(!is_scalar($download)||!ctype_digit((string)$download)||!($file=$files->find($area,(int)$download))){http_response_code(404);return;}header('Content-Type: '.\App\Services\InvestmentDocumentService::mime($file['nombre_original']));header('X-Content-Type-Options: nosniff');header('Content-Security-Policy: sandbox');$ext=strtolower(pathinfo($file['nombre_original'],PATHINFO_EXTENSION))==='docx'?'docx':'pdf';header('Content-Disposition: attachment; filename="Inversion_soporte_v'.(int)$file['id'].'.'.$ext.'"');echo $file['contenido'];return;}
        $repo=new BillingForecastRepository($db,Investments::ACCOUNT);$versions=$repo->versions($area,$year-1);$expected=(int)($versions[0]['id']??0);$source=$versions[0]['plan']??BillingForecastService::defaults($year-1);$source['account_code']=Investments::ACCOUNT;$source['account_name']=$catalog[Investments::ACCOUNT]['name'];$source['basis']='billing';$source['no_budget']=false;
        $config=$source['investment_budget']??Investments::defaults($year);$readOnly=false;$error='';$version=$this->request->query('investment_version','');
        if($version!==''){foreach($versions as$v)if((string)$v['id']===(string)$version&&isset($v['plan']['investment_budget'])){$config=$v['plan']['investment_budget'];$readOnly=true;break;}if(!$readOnly){http_response_code(404);echo 'Versión de inversiones no encontrada.';return;}}
        $previousConfig=null;$copied=false;if(!$readOnly&&!isset($source['investment_budget'])&&$year>2024){foreach($repo->versions($area,$year-2)as$prior)if(isset($prior['plan']['investment_budget'])){$previousConfig=$prior['plan']['investment_budget'];break;}if($previousConfig&&$this->request->method()==='GET'&&$this->request->query('copy_previous','')==='1'){$config=$previousConfig;$config['year']=$year;foreach($config['instruments']as&$instrument){$instrument['months']=[];$instrument['variable_rates']=[];$instrument['historical_rates']=[];}unset($instrument);$copied=true;}}
        $_SESSION['investment_budget_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['investment_budget_csrf'];$adopted=$repo->latestAdopted($area,$year-1);
        $historyYear=$year-1;$historyRepository=new \App\Repositories\InvestmentHistoryRepository($db);$historySnapshot=$historyRepository->latest($area,$historyYear);
        $historyPortfolio=$adopted['plan']['investment_budget']??$config;
        $historyIds=array_column($historyPortfolio['instruments'],'id');
        foreach($historySnapshot['data']['instruments']??[]as$id=>$r)if(!in_array($id,$historyIds,true))$historyPortfolio['instruments'][]=['id'=>$id,'entity'=>$r['entity'],'reference'=>$r['reference']];
        if($this->request->method()==='POST'&&$this->request->post('action')==='history_save'){
            header('Content-Type: application/json; charset=utf-8');
            try{
                $token=$this->request->post('csrf');if(!is_string($token)||!hash_equals($csrf,$token))throw new \InvalidArgumentException('La sesión venció. Conserva tus datos y vuelve a ingresar.');FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $payload=$this->request->post('history_payload');$expectedHistory=$this->request->post('history_expected');if(!is_string($payload)||strlen($payload)>1500000||!is_scalar($expectedHistory)||!ctype_digit((string)$expectedHistory))throw new \InvalidArgumentException('Conciliación inválida.');
                $raw=json_decode($payload,true,64,JSON_THROW_ON_ERROR);$raw['ledger_review']=$historySnapshot['data']['ledger_review']??null;$history=\App\Services\InvestmentHistoryService::validate($raw,$historyYear,$historyPortfolio['instruments']);
                $id=$historyRepository->append($area,$historyYear,$history,(int)$expectedHistory);$cut=(new \DateTimeImmutable('first day of this month',new \DateTimeZone('America/Bogota')))->modify('-1 month')->format('Y-m');$view=\App\Services\InvestmentHistoryService::calculate($history,(new \App\Repositories\InvestmentPygRepository($db))->read($area,$historyYear),$historyPortfolio,$cut);echo json_encode(['ok'=>true,'version'=>$id,'view'=>$view,'message'=>'Conciliación guardada. No se modificó el P&G ni el presupuesto.'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            }catch(\Throwable $e){http_response_code(422);echo json_encode(['ok'=>false,'error'=>$e instanceof \mysqli_sql_exception?'No se pudo guardar la conciliación.':$e->getMessage()],JSON_UNESCAPED_UNICODE);}
            return;
        }
        $voucher=$this->request->query('voucher_month','');
        if($this->request->method()==='GET'&&$voucher!==''){
            $requested=$this->request->query('voucher_version','');$snapshot=null;
            foreach($versions as$v)if((string)$v['id']===(string)$requested&&$v['adopted']){$snapshot=$v;break;}
            try{if(!$snapshot||!is_scalar($voucher)||!ctype_digit((string)$voucher))throw new \InvalidArgumentException('Documento no encontrado.');$document=\App\Services\InvestmentCommissionVoucher::data($snapshot,(int)$voucher);$pdf=\App\Services\InvestmentCommissionVoucher::pdf($document);}
            catch(\InvalidArgumentException $e){http_response_code(422);echo htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8');return;}
            header('Content-Type: application/pdf');header('X-Content-Type-Options: nosniff');header('Content-Disposition: attachment; filename="Fiducias_estimado_'.$year.'_'.sprintf('%02d',(int)$voucher).'_v'.(int)$snapshot['id'].'.pdf"');echo $pdf;return;
        }
        if($this->request->method()==='POST')try{
            if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');$token=$this->request->post('csrf');if(!is_string($token)||!hash_equals($csrf,$token))throw new \InvalidArgumentException('La sesión venció. Actualiza antes de guardar.');FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
            $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted)||(int)$posted!==$expected)throw new \RuntimeException('Existe una versión más reciente. No se sobrescribió el portafolio.');
            $action=$this->request->post('action');if(!in_array($action,['calculate','preview','draft','apply','upload','extract'],true))throw new \InvalidArgumentException('Acción inválida.');
            $payload=$this->request->post('payload','');if(!is_string($payload)||strlen($payload)>1500000)throw new \InvalidArgumentException('Formulario demasiado extenso.');$raw=json_decode($payload,true,64,JSON_THROW_ON_ERROR);if(!is_array($raw))throw new \InvalidArgumentException('Portafolio inválido.');$config=Investments::validate($raw,$year);
            if($action==='extract'){
                $document=$this->request->post('document_id','');if(!is_scalar($document)||!ctype_digit((string)$document)||!($pdf=$files->find($area,(int)$document)))throw new \InvalidArgumentException('Soporte no encontrado.');
                header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'extraction'=>\App\Services\InvestmentDocumentService::extract($pdf['contenido'],$pdf['nombre_original'])],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
            }
            if($action==='upload'){
                $instrument=$this->request->post('instrument','');if(!is_string($instrument)||!in_array($instrument,array_column($config['instruments'],'id'),true))throw new \InvalidArgumentException('Selecciona la inversión del soporte.');
                $f=$this->request->allFiles()['support_pdf']??null;if(!is_array($f)||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name'])||!is_string($f['name']??null))throw new \InvalidArgumentException('Selecciona PDF o Word (.docx), máximo 2 MB.');$bytes=file_get_contents($f['tmp_name']);if($bytes===false)throw new \InvalidArgumentException('No se pudo leer el PDF.');$notes=\App\Services\InterestBudgetService::text($this->request->post('document_notes',''),2000);$files->append($area,$instrument,$bytes,$f['name'],$notes);$newInstrument=!in_array($instrument,array_column($source['investment_budget']['instruments']??[],'id'),true);$savedVersion=$expected;if($newInstrument){$source['investment_budget']=$config;$source['observations']=$config['observations'];$savedVersion=$repo->append($area,$year-1,$source,Investments::calculate($config),$expected,false);}header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'expected'=>$savedVersion,'new_instrument'=>$newInstrument,'documents'=>$files->versions($area),'extraction'=>\App\Services\InvestmentDocumentService::extract($bytes,$f['name'])],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
            }
            $calculation=Investments::calculate($config);$calculation['reconciliation']=$this->reconciliation($db,$area,$year,$config);
            if($action==='preview'){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'calculation'=>$calculation],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;}
            if($action!=='calculate'){
                if($action==='apply'&&$calculation['selected']['annual']===null)throw new \InvalidArgumentException('Completa las bases y los doce meses de rendimientos brutos antes de aplicar al presupuesto.');
                $source['investment_budget']=$config;$source['observations']=$config['observations'];$source['foundation']='Rendimientos brutos causados por instrumento financiero. Capital, retenciones, comisiones y caja se controlan separados.';
                $id=$repo->append($area,$year-1,$source,$calculation,$expected,$action==='apply');header('Location: '.$url.'&saved='.$id.'&tab=summary',true,303);return;
            }
        }catch(\Throwable $e){http_response_code(422);$error=$e instanceof \mysqli_sql_exception?'No se pudo guardar en el servidor.':$e->getMessage();if(in_array($this->request->post('action'),['upload','extract','preview'],true)){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'error'=>$error],JSON_UNESCAPED_UNICODE);return;}}
        try{$config=Investments::validate($config,$year);$calculation=Investments::calculate($config);$calculation['reconciliation']=$this->reconciliation($db,$area,$year,$config);}catch(\Throwable $e){$error=$error?:$e->getMessage();$calculation=Investments::calculate(Investments::defaults($year));}$documents=$files->versions($area);$sidebarSections=(new DashboardSidebarMenuBuilder())->build($year-1,12,$area,0,'','informe_anio','','','',$profile,$area,$year);
        $historyData=\App\Services\InvestmentHistoryService::validate($historySnapshot['data']??['year'=>$historyYear],$historyYear,$historyPortfolio['instruments']);
        $historyCutoff=(new \DateTimeImmutable('first day of this month',new \DateTimeZone('America/Bogota')))->modify('-1 month')->format('Y-m');
        $historyView=\App\Services\InvestmentHistoryService::calculate($historyData,(new \App\Repositories\InvestmentPygRepository($db))->read($area,$historyYear),$historyPortfolio,$historyCutoff);
        require dirname(__DIR__).'/Views/finanzas/inversiones_presupuesto.php';
    }
}
