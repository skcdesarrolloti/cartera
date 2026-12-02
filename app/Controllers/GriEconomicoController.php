<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Repositories\AccountMatrixAuditRepository;
use App\Services\FinancialAreaScopeService;
use App\Services\GriEconomicService;

final class GriEconomicoController
{
    public function __construct(private Request $request) {}

    public function handle(): void
    {
        $saving=$this->request->method()==='POST'&&$this->request->post('action')==='save_draft';
        if ($this->request->method() !== 'GET'&&!$saving) {
            http_response_code(405); header('Allow: GET'); echo 'Este informe es solo de consulta.'; return;
        }
        $_SESSION['gri_draft_csrf']??=bin2hex(random_bytes(32));$draftCsrf=$_SESSION['gri_draft_csrf'];
        if($saving&&(!is_string($this->request->post('csrf'))||!hash_equals($draftCsrf,$this->request->post('csrf')))){
            http_response_code(403);echo 'La sesión venció. Recarga antes de guardar el borrador.';return;
        }
        $year=max(1900,min(2200,(int)$this->request->input('anio',date('Y'))));
        $month=(int)$this->request->input('mes',date('n'));
        $month=$month===0?12:max(1,min(12,$month));
        $profile=$this->request->input('income_profile','niif')==='gerencial'?'gerencial':'niif';
        $navArea=max(1,(int)$this->request->input('recaudos_area_id',1));
        $section=$this->request->input('apartado','preparacion')==='economico'?'economico':'preparacion';
        if($saving)$section='preparacion';
        $printing=$this->request->method()==='GET'&&$this->request->query('vista')==='impresion';
        if($printing)$section='preparacion';
        $economicPrintError=null;
        $roadmapService=new \App\Services\GriReportRoadmapService();$roadmap=$roadmapService->steps();
        $requestedStep=$this->request->input('paso','ruta');$draftStep=is_string($requestedStep)?$requestedStep:'ruta';
        if($draftStep!=='ruta'&&!isset($roadmap[$draftStep]))$draftStep='ruta';
        $draftService=new \App\Services\GriReportDraftService();$draft=$draftService->defaults($year,$month);
        $draftVersions=[];$draftRevision=0;$draftError=null;
        $draftMessage=$this->request->query('borrador_guardado')==='1'?'Borrador guardado. No se aprobó el informe ni se modificaron cifras contables.':null;
        $error=null; $report=null; $area=1;
        try {
            $db=Database::connection();
            $area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
            if($section==='economico'){
                $data=(new AccountMatrixAuditRepository($db))->read($area,$year,$month);
                $report=(new GriEconomicService())->build($data,$profile);
            }else{
                $draftRepository=new \App\Repositories\GriReportDraftRepository($db);
                $draftVersions=$draftRepository->versions($area,$year);
                if($draftVersions){$draft=$roadmapService->normalize($draftVersions[0]['content']);$draftRevision=(int)$draftVersions[0]['revision'];}
                if($saving){
                    $submitted=$this->request->post('draft',[]);
                    if(is_array($submitted))foreach($draft as$key=>$value)if(is_string($submitted[$key]??null))$draft[$key]=$submitted[$key];
                    try{
                        if(!is_array($submitted))throw new \InvalidArgumentException('El formulario del borrador no es válido.');
                        $validated=$draftService->validate(array_replace($draft,$submitted),$year);
                        $expected=$this->request->post('revision','');
                        if(!is_scalar($expected)||!ctype_digit((string)$expected))throw new \InvalidArgumentException('La versión del borrador no es válida. Recarga el formulario.');
                        $draftRepository->save($area,$year,(int)$expected,$validated);
                        $base=rtrim(str_replace('\\','/',dirname((string)$this->request->server('SCRIPT_NAME','/public/index.php'))),'/');
                        if($base==='.')$base='';
                        header('Location: '.$base.'/finanzas/gri-economico?'.http_build_query(['apartado'=>'preparacion','paso'=>$draftStep,'area_id'=>$area,'anio'=>$year,'mes'=>$month,'income_profile'=>$profile,'recaudos_area_id'=>$navArea,'borrador_guardado'=>'1']),true,303);return;
                    }catch(\Throwable $e){http_response_code(422);$draftError=$e instanceof \mysqli_sql_exception?'No fue posible guardar el borrador. Conserva tus textos y vuelve a intentarlo.':$e->getMessage();}
                }
            }
        } catch (\Throwable $e) {
            http_response_code(503);
            $error='No fue posible consultar las fuentes del corte. Reintenta; no se guardó ningún cambio.';
            error_log('Consulta GRI económico: '.$e->getMessage());
        }
        $certificatePending=false;
        if(!$printing&&!$saving&&$section==='preparacion'&&$year===2026&&$error===null){$enriched=$draftService->certificateDraft($draft);$certificatePending=$enriched!==$draft;$draft=$enriched;}
        if($printing&&$error===null){
            try{$data=(new AccountMatrixAuditRepository($db))->read($area,$year,$month);$report=(new GriEconomicService())->build($data,$profile);}
            catch(\Throwable $e){$economicPrintError='Cifras económicas no disponibles en esta consulta. No se reemplazan por cero.';error_log('Impresión GRI: '.$e->getMessage());}
        }
        if($printing){header('Cache-Control: no-store');require dirname(__DIR__).'/Views/finanzas/gri_impresion.php';return;}
        require dirname(__DIR__).'/Views/finanzas/gri_economico.php';
    }
}
