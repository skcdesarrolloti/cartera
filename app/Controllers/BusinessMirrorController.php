<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\AreaRepository;
use App\Services\{FinancialAreaScopeService,RequestContextService};
use App\Navigation\DashboardSidebarMenuBuilder;

final class BusinessMirrorController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/ingresos/negocios';
    public function __construct(private Request $request) {}
    public function handle(): void
    {
        if($this->request->method()!=='GET'){http_response_code(405);header('Allow: GET');echo 'El espejo solo permite consultas.';return;}
        $areas=(new AreaRepository(Database::connection()))->allReadOnly();
        $area=FinancialAreaScopeService::forcedAreaId($areas);
        $year=RequestContextService::resolvePositiveInt($this->request,'anio',(int)date('Y'),2000,2100);
        $budgetYear=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',$year+1,2000,2199);
        $profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year,'income_profile'=>$profile,'presupuesto_anio'=>$budgetYear];
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year,12,$area,0,'','informe_anio','','','',$profile,$area,$budgetYear);
        $bridgeAvailable=\App\Services\BusinessMirrorBridgeService::available();
        header('Cache-Control: no-store');
        require dirname(__DIR__).'/Views/finanzas/negocios_espejo.php';
    }
}
