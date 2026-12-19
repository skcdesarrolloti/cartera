<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\AreaRepository;
use App\Services\{FinancialAreaScopeService,RentalDemand,StrategicObjectivesService};

final class RentalDemandController
{
    public const PATH='/finanzas/objetivos-estrategicos/demanda';
    public function __construct(private Request $request){}

    public function handle():void
    {
        header('Cache-Control: private, no-store');
        $db=Database::connection();
        if(empty($_SESSION['cartera_auth']['ok'])){http_response_code(403);echo 'Inicia sesión para consultar la demanda.';return;}
        $area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        $current=(int)$now->format('Y');
        $year=max(2023,min($current,(int)$this->request->query('year',$current)));
        $month=max(0,min(12,(int)$this->request->query('month',0)));
        $id=max(0,(int)$this->request->query('advisor',0));
        $tab=$this->request->query('view','embudo');
        if(!is_string($tab)||!isset(RentalDemand::TABS[$tab]))$tab='embudo';
        $cut=StrategicObjectivesService::closedMonth($year,$now);
        $pending=!$cut||$month>$cut;
        $base=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/');
        $url=$base.self::PATH;
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year,$month,$area,0,'','informe_anio','','','','niif',$area,$current+1);
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $data=[];
        // El selector se alimenta del acumulado cerrado aunque el mes esté abierto.
        $roster=RentalDemand::queries($cut?$year:$year-1,0,0,$cut?:12,'cierres')['company'];
        $queries=$pending?[]:RentalDemand::queries($year,$month,$id,$cut,$tab);
        if($month||$pending){
            if($id)unset($queries['company']);
            $queries['roster']=$roster;
        }
        try{$data=RentalDemand::read($queries);}
        catch(\Throwable){error_log('Demanda de arriendo: no se pudo consultar Reportes.');}
        $model=RentalDemand::build($data,$year,$month,$id,$cut);
        unset($data);
        require dirname(__DIR__).'/Views/finanzas/demanda_arriendo.php';
    }
}
