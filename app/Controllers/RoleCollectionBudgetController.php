<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,BillingForecastRepository,BusinessCommercialControlRepository,RoleCollectionBudgetRepository};
use App\Services\{RoleCollectionBudgetService as Model,FinancialAreaScopeService,RequestContextService};
final class RoleCollectionBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/recaudo-kpi';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');$db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',2027,2024,2100);$profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'presupuesto_anio'=>$year,'base_year'=>$year-1,'income_profile'=>$profile];
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        $billing=(new BillingForecastRepository($db))->latestAdopted($area,$year-1);$b=$billing['calculation']['selected']??[];$billingMonths=$b['budget_months']??$b['months']??[];
        $commercial=(new BusinessCommercialControlRepository($db))->latest($area,$year-1);
        $movementLatest=(new \App\Repositories\BusinessMovementBudgetRepository($db))->versions($area,$year-1,false,1)[0]??null;
        $advisorRepository=new \App\Repositories\BusinessAdvisorAllocationRepository($db);$advisorIndex=$advisorRepository->index($area,$year);$advisorLatest=isset($advisorIndex[0])?$advisorRepository->find($area,$year,(int)$advisorIndex[0]['id']):null;
        $kpiAudit=\App\Services\CollectionKpiReferenceService::compare($commercial['control']??[],$movementLatest,$advisorLatest);
        $income=(new BillingForecastRepository($db,'42100501'))->latestAdopted($area,$year-1);$inc=$income['calculation']['selected']??[];$incomeMonths=$inc['budget_months']??$inc['months']??[];
        $repo=new RoleCollectionBudgetRepository($db);$versions=$repo->versions($area,$year);$latest=$versions[0]??null;$plan=Model::validate($latest['plan']??Model::defaults());$error='';$message='';$previewed=false;$expected=(int)($latest['id']??0);
        $historyRaw=(new \App\Repositories\CollectionHistoryRepository($db))->read($area,$year-1);
        if(!$plan['history']['years'])$plan['history']['years']=array_values(array_unique(array_map(static fn($r)=>(int)$r['periodo_anio'],$historyRaw)));
        if(!isset($latest['plan']['history'])){$now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));$plan['history']['cut']=$year-1>=(int)$now->format('Y')?max(1,(int)$now->format('n')-1):12;}
        $statistics=\App\Services\CollectionHistoryStatisticsService::calculate($historyRaw,$plan['history'],$year-1);
        $openingRows=(new \App\Repositories\PortfolioOpeningRepository($db))->read($area,$year-1);
        $openingProposal=\App\Services\PortfolioOpeningService::proposal($openingRows,$billing['plan']['records'][($year-1).'-12']??null,$statistics['reference']['months'][12]['ratio']??null,$year-1,(int)($billing['id']??0));
        $_SESSION['role_collection_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['role_collection_csrf'];
        if($this->request->method()==='POST'){
            try{
                $token=$this->request->post('csrf');if(!is_string($token)||!hash_equals($csrf,$token))throw new \InvalidArgumentException('Sesión vencida. Conserva tus datos antes de actualizar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $raw=$this->request->post('payload');if(!is_string($raw)||strlen($raw)>150000)throw new \InvalidArgumentException('Propuesta inválida.');$decoded=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($decoded))throw new \InvalidArgumentException('Propuesta inválida.');
                $plan=Model::validate($decoded);
                if((string)$this->request->post('opening_fingerprint')!==$openingProposal['fingerprint'])throw new \RuntimeException('Cambió el cierre de cartera o sus bases. Conserva tu propuesta y actualiza antes de guardar.');
                if($plan['portfolio']['opening_mode']==='auto')$plan['portfolio']['opening_baseline']=($latest['plan']['portfolio']['opening_mode']??'manual')==='auto'?($latest['plan']['portfolio']['opening_baseline']??''):$openingProposal['baseline'];
                $plan['history']=\App\Services\CollectionHistoryStatisticsService::settings($plan['history'],$year-1);
                if(!$plan['history']['years'])throw new \InvalidArgumentException('Selecciona al menos un año para la referencia.');
                $statistics=\App\Services\CollectionHistoryStatisticsService::calculate($historyRaw,$plan['history'],$year-1);
                $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted))throw new \InvalidArgumentException('Versión inválida.');
                foreach(['billing_version'=>(int)($billing['id']??0),'commercial_version'=>(int)($commercial['id']??0),'income_version'=>(int)($income['id']??0)]as$k=>$id)if((string)$this->request->post($k)!==(string)$id)throw new \RuntimeException('Una fuente vinculada cambió. Conserva tu propuesta y vuelve a abrir el calculador.');
                if((string)$this->request->post('history_fingerprint')!==$statistics['fingerprint'])throw new \RuntimeException('Cambió el histórico. Conserva tu propuesta y actualiza la muestra.');
                $r=Model::calculate($plan,$billingMonths,$statistics['reference'],$openingProposal);$r['sources']=['billing'=>(int)($billing['id']??0),'commercial'=>(int)($commercial['id']??0),'income'=>(int)($income['id']??0),'history'=>$statistics['fingerprint'],'opening'=>$openingProposal['fingerprint']];
                $r['historical_reference']=$statistics['reference'];
                if($this->request->post('action')!=='preview'){$repo->append($area,$year,$plan,$r,(int)$posted);header('Location: '.$base.self::PATH.'?'.http_build_query($context+['saved'=>1]),true,303);return;}
                $previewed=true;
            }catch(\Throwable $e){$error=$e->getMessage();}
        }
        $plan=Model::validate($plan);$result=Model::calculate($plan,$billingMonths,$statistics['reference'],$openingProposal);if($this->request->query('saved')==='1')$message='Supuestos, bases de cartera, observaciones y metas guardados. Los resultados son provisionales hasta conciliar sus soportes.';
        require dirname(__DIR__).'/Views/finanzas/recaudo_kpi_presupuesto.php';
    }
}
