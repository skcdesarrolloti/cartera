<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository, Sync4142Repository, SimiPendingBalanceRepository};
use App\Services\{FinancialAreaScopeService, SimiPendingBalanceService, UploadValidationService};

final class SimiPendingBalanceController
{
    public function __construct(private Request $request) {}

    public function handle(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !session_start()) throw new \RuntimeException('No se pudo abrir la sesión.');
        header('Cache-Control: no-store');
        $_SESSION['simi_pending_csrf'] ??= bin2hex(random_bytes(32));
        $csrf=(string)$_SESSION['simi_pending_csrf'];$errors=[];$message='';$draft=null;$saved=null;$comparison=[];$history=[];$pending=null;$canSave=false;$reconciliation=[];
        $sheet=(string)$this->request->post('simi_sheet','');
        $selectedKind=(string)$this->request->input('simi_kind',$this->request->query('target_field')==='resultado'?'pyg':'balance');
        $pygYear=(int)$this->request->input('pyg_year',$this->request->query('anio',2026));
        $pygMode=(string)$this->request->post('pyg_mode','monthly');$pygSigns=(string)$this->request->post('pyg_signs','natural');
        $reviewYear=(int)$this->request->input('review_year',$this->request->query('anio',2026));
        $reviewHistory=[];$reviewPolicy=null;$zeroCandidates=[];
        $applicationPlan=null;$applicationError='';$applicationHistory=[];$applicationToken='';
        $applicationPeriod=(string)$this->request->query('apply_period','all');
        try {
            $db=Database::connection();
            $areas=FinancialAreaScopeService::onlyFinancialArea((new AreaRepository($db))->allReadOnly());
            $area=FinancialAreaScopeService::forcedAreaId($areas);
            $repository=new SimiPendingBalanceRepository($db);$service=new SimiPendingBalanceService();
            $policyRepository=new \App\Repositories\SimiReviewPolicyRepository($db);
            $equityService=new \App\Services\SimiEquityReviewService();
            $applicationRepository=new \App\Repositories\SimiApplicationRepository($db);
            $action=(string)$this->request->post('action','');
            if ($this->request->method()==='POST') {
                if (!hash_equals($csrf,(string)$this->request->post('simi_csrf',''))) throw new \RuntimeException('La sesión de recepción no es válida. Recarga la pantalla.');
                if ($action==='simi_preview') {
                    unset($_SESSION['simi_pending_preview']);
                    $file=$this->request->allFiles()['simi_file']??null;
                    $path=UploadValidationService::requireUploadedFile(is_array($file)?$file:null,['xls','xlsx']);
                    $name=mb_substr(basename(str_replace('\\','/',(string)$file['name'])),0,180);
                    if(!in_array($selectedKind,['balance','pyg'],true))throw new \RuntimeException('Elige Balance o P&G.');
                    $extension=strtolower(pathinfo($name,PATHINFO_EXTENSION));
                    $draft=$selectedKind==='pyg'
                        ?(new \App\Services\SimiPendingPygService())->inspect($path,$extension,$pygYear,$pygMode,$pygSigns,$sheet)
                        :$service->inspect($path,$extension,$sheet);
                    $original=file_get_contents($path);if($original===false)throw new \RuntimeException('No se pudo conservar el original.');
                    $pending=['draft'=>$draft,'file'=>$name,'original'=>base64_encode($original),'hash'=>hash('sha256',$original),
                        'token'=>bin2hex(random_bytes(32)),'expires'=>time()+1800,'area'=>$area];
                    $_SESSION['simi_pending_preview']=$pending;
                    $message='Archivo leído. Solo es una vista previa; todavía no se guardó la recepción ni se modificaron saldos.';
                } elseif ($action==='simi_save_pending') {
                    $pending=$_SESSION['simi_pending_preview']??null;
                    if (!is_array($pending) || $pending['expires']<time() || $pending['area']!==$area || !hash_equals((string)$pending['token'],(string)$this->request->post('simi_token',''))) throw new \RuntimeException('La vista previa venció o no corresponde a esta recepción. Vuelve a adjuntar el original.');
                    $original=base64_decode($pending['original'],true);
                    if ($original===false || !hash_equals($pending['hash'],hash('sha256',$original))) throw new \RuntimeException('No se pudo verificar la integridad del original.');
                    $id=$repository->save($area,$pending['file'],$original,$pending['draft']);
                    unset($_SESSION['simi_pending_preview']);
                    $query=$this->request->allQuery();$query['simi_pending']='1';$query['simi_id']=$id;$query['simi_saved']='1';
                    $path=parse_url((string)$this->request->server('REQUEST_URI',''),PHP_URL_PATH);
                    header('Location: '.$path.'?'.http_build_query($query),true,303);return;
                } elseif($action==='simi_save_policy') {
                    $policy=$equityService->validate($this->request->allPost(),$repository->reconciliationEntries($area));
                    $policyRepository->save($area,$policy);
                    $query=$this->request->allQuery();unset($query['simi_id'],$query['simi_saved']);$query['simi_pending']='1';$query['review_year']=$policy['year'];$query['policy_saved']='1';
                    $path=parse_url((string)$this->request->server('REQUEST_URI',''),PHP_URL_PATH);
                    header('Location: '.$path.'?'.http_build_query($query),true,303);return;
                } elseif($action==='simi_apply') {
                    $confirmation=$_SESSION['simi_application_confirmation']??null;
                    if(!$confirmation||$confirmation['area']!==$area||$confirmation['expires']<time()||!hash_equals($confirmation['token'],(string)$this->request->post('application_token',''))||$this->request->post('accept_difference')!=='1')throw new \RuntimeException('Revisa el resumen de aplicación y confirma conservar las diferencias visibles.');
                    $appliedId=$applicationRepository->apply($area,$confirmation['plan'],$confirmation['expected'],$confirmation['token']);
                    unset($_SESSION['simi_application_confirmation'],$_SESSION['simi_pending_preview']);
                    $query=$this->request->allQuery();unset($query['simi_id'],$query['simi_saved'],$query['policy_saved']);$query['simi_pending']='1';$query['simi_applied']=$appliedId;
                    $path=parse_url((string)$this->request->server('REQUEST_URI',''),PHP_URL_PATH);header('Location: '.$path.'?'.http_build_query($query),true,303);return;
                } else throw new \RuntimeException('Acción de recepción no reconocida.');
            }
            $id=(int)$this->request->query('simi_id',0);
            if ($id>0 && $draft===null) {
                $saved=$repository->find($area,$id);
                if (!$saved) throw new \RuntimeException('No se encontró esa recepción para Gestión Financiera.');
                $draft=$saved['draft'];
                if ($this->request->query('simi_saved')==='1') $message='Recepción guardada como pendiente. El original quedó conservado y los saldos, el patrimonio y la matriz actuales no cambiaron.';
            }
            if ($draft===null) {
                $pending=$_SESSION['simi_pending_preview']??null;
                if (is_array($pending) && $pending['expires']>=time() && $pending['area']===$area) $draft=$pending['draft'];
            }
            if ($draft!==null) {
                $years=array_values(array_unique(array_column($draft['periods'],'year')));
                $existing=(new Sync4142Repository($db))->monthlySnapshotForPreview($area,$years);
                $comparison=$service->compare($draft,$existing);
                $canSave=$saved===null && is_array($pending) && $pending['expires']>=time();
            }
            $history=$repository->recent($area);
            $entries=$repository->reconciliationEntries($area);
            $reviewHistory=$policyRepository->history($area,$reviewYear);$reviewPolicy=$reviewHistory[0]['policy']??null;
            $zeroCandidates=$equityService->zeroCandidates($entries,$reviewYear);
            if($this->request->query('policy_saved')==='1')$message='Criterios de revisión guardados en su historial. No se han aplicado originales ni modificado saldos, patrimonio o matriz.';
            if($draft!==null&&$saved===null)$entries[]=['id'=>PHP_INT_MAX,'archivo'=>$pending['file']??'Vista previa','draft'=>$draft,'preview'=>true];
            $reconciliation=(new \App\Services\SimiReconciliationService())->build($entries,$reviewPolicy?[$reviewYear=>$reviewPolicy]:[]);
            $applicationHistory=$applicationRepository->history($area,$reviewYear);
            if($reviewPolicy){try{
                // Las vistas previas sin guardar no participan de la aplicación.
                $applicationPlan=(new \App\Services\SimiApplicationService())->prepare($repository->reconciliationEntries($area),$reviewPolicy,$applicationPeriod==='all'?null:[$applicationPeriod]);
                $expected=\App\Repositories\SimiApplicationRepository::hash($applicationRepository->rows($area,$reviewYear));
                $existingConfirmation=$_SESSION['simi_application_confirmation']??null;
                $same=$existingConfirmation&&$existingConfirmation['area']===$area&&$existingConfirmation['expires']>=time()&&$existingConfirmation['expected']===$expected
                    &&\App\Repositories\SimiApplicationRepository::hash($existingConfirmation['plan'])===\App\Repositories\SimiApplicationRepository::hash($applicationPlan);
                $applicationToken=$same?$existingConfirmation['token']:bin2hex(random_bytes(32));
                $_SESSION['simi_application_confirmation']=['area'=>$area,'plan'=>$applicationPlan,'expected'=>$expected,'token'=>$applicationToken,'expires'=>time()+1800];
            }catch(\RuntimeException$e){$applicationError=$e->getMessage();}}
            $shownApplication=(int)$this->request->query('simi_applied',0);
            if($shownApplication>0&&array_filter($applicationHistory,static fn($a)=>(int)$a['id']===$shownApplication))$message='Aplicación terminada. Los informes y gráficas ya leen los originales de estos meses, con el cierre y reserva confirmados. Se conserva el respaldo y la diferencia visible; no se añadió un ajuste de cuadre.';
        } catch (\Throwable $e) {
            if($e instanceof \mysqli_sql_exception){error_log('Recepción SIMI: '.$e->getMessage());$errors[]='No fue posible completar la consulta o guardar la recepción pendiente. Los saldos actuales no se modificaron.';}
            else $errors[]=$e->getMessage();
        }
        require dirname(__DIR__).'/Views/finanzas/sync_4142_excel/simi_pending.php';
    }
}
