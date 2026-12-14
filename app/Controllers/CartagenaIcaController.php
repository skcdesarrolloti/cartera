<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,AccountMatrixReadRepository,MonthlyPayrollRepository,BudgetAccountAnalysisRepository,BillingForecastRepository};
use App\Services\{FinancialAreaScopeService,RequestContextService,BudgetAccountMatrixService,BudgetAccountAnalysisService,CartagenaIcaService};
use App\Navigation\DashboardSidebarMenuBuilder;

final class CartagenaIcaController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/costos-gastos/ica-cartagena';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');$db=Database::connection();$areas=(new AreaRepository($db))->allReadOnly();$area=FinancialAreaScopeService::forcedAreaId($areas);
        $year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',(int)date('Y')+1,2000,2199);$profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year-1,'presupuesto_anio'=>$year,'income_profile'=>$profile];
        $catalog=(new FinancialProjectionRepository($db))->catalog($area);$rules=(new AccountMatrixReadRepository($db))->rules($area);
        $repository=new BudgetAccountAnalysisRepository($db);$analyses=$repository->latestByYear($area,$year);unset($analyses[CartagenaIcaService::ACCOUNT]);
        $matrix=(new BudgetAccountMatrixService())->build($catalog,$rules,(new MonthlyPayrollRepository($db))->latestByYear($area,$year),$year,$analyses,(new BillingForecastRepository($db))->adoptedByYear($area,$year-1),(new \App\Repositories\BusinessAdvisorAllocationRepository($db))->latestPayrollApplied($area,$year));
        $income=[];foreach($matrix['groups']['ingresos']['rows']as$row)if(!$row['parent'])$income[$row['code']]=$row;
        $taxDetail=false;foreach($matrix['groups']['costos-gastos']['rows']as$row)if(!$row['parent']&&$row['code']===CartagenaIcaService::ACCOUNT)$taxDetail=true;
        if(!$taxDetail){http_response_code(404);echo 'La cuenta 51150505 no está en el catálogo.';return;}
        $bases=BudgetAccountMatrixService::basesFromMatrix($matrix);$versions=$repository->versions($area,$year,CartagenaIcaService::ACCOUNT);$expected=(int)($versions[0]['id']??0);
        $plan=$versions[0]['plan']??BudgetAccountAnalysisService::defaults();$plan['cartagena_ica']??=CartagenaIcaService::defaults($income);
        if(trim($plan['foundation'])==='')$plan['foundation']='ICA Cartagena sobre ingresos propios gravados por actividad y territorio. Decreto 0810 de 2023, arts. 54–57, 61–63, 77–79, 138–139 y 265; Decreto 1339 de 2024, arts. 2 y 8, modificado por Decreto 1630 de 2024. Avisos y tableros incluidos según confirmación de la empresa.';
        $readOnly=false;$error='';$version=$this->request->query('ica_version','');
        if($version!==''){$found=false;foreach($versions as$entry)if((string)$entry['id']===(string)$version&&isset($entry['plan']['cartagena_ica'])){$plan=$entry['plan'];$found=$readOnly=true;break;}if(!$found){http_response_code(404);echo 'Versión ICA no encontrada.';return;}}
        if(!$readOnly){$plan['cartagena_ica']['reference_activity']??='302';$plan['cartagena_ica']['annual']??=\App\Services\CartagenaIcaAnnualService::defaults();$plan['cartagena_ica']=CartagenaIcaService::validate($plan['cartagena_ica'],$income);}
        $_SESSION['cartagena_ica_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['cartagena_ica_csrf'];
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        $json=str_contains((string)$this->request->server('HTTP_ACCEPT',''),'application/json');
        $previousPlan=$plan;
        if($this->request->method()==='POST'){
            try{
                if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');
                $token=$this->request->post('csrf');if(!is_string($token)||!hash_equals($csrf,$token))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');
                FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $action=$this->request->post('action');if(!in_array($action,['calculate','save'],true))throw new \InvalidArgumentException('Acción inválida.');
                $raw=$this->request->post('payload');if(!is_string($raw)||strlen($raw)>500000)throw new \InvalidArgumentException('Propuesta inválida.');
                $decoded=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($decoded)||!isset($decoded['cartagena_ica']))throw new \InvalidArgumentException('Falta la configuración ICA.');
                $normalized=BudgetAccountAnalysisService::validate($decoded,false,false,CartagenaIcaService::ACCOUNT,$income);
                $calculation=BudgetAccountAnalysisService::calculate($normalized,$bases);
                if($action==='calculate'){header('Content-Type: application/json; charset=utf-8');echo json_encode($calculation,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;}
                $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted))throw new \InvalidArgumentException('Versión inválida.');
                $id=$repository->append($area,$year,CartagenaIcaService::ACCOUNT,$normalized,(int)$posted);
                header('Location: '.$base.self::PATH.'?'.http_build_query($context+['guardado'=>$id]),true,303);return;
            }catch(\Throwable $exception){http_response_code(422);$error=$exception->getMessage();if($json){header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>$error],JSON_UNESCAPED_UNICODE);return;}if(isset($decoded)&&is_array($decoded))$plan=$decoded;}
        }
        try{$calculation=BudgetAccountAnalysisService::calculate($plan,$bases);}catch(\Throwable){$calculation=BudgetAccountAnalysisService::calculate($previousPlan,$bases);}
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year-1,12,$area,0,'','informe_anio','','','',$profile,$area,$year);
        require dirname(__DIR__).'/Views/finanzas/ica_cartagena.php';
    }
}
