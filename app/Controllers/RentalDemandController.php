<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Http\Request;
use App\Services\DemandRecovery;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\AreaRepository;
use App\Services\{DemandJourney,FinancialAreaScopeService,RentalDemand,StrategicObjectivesService};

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
        $year=max(2023,min($current+1,(int)$this->request->query('year',$current)));
        $month=max(0,min(12,(int)$this->request->query('month',0)));
        $id=max(0,(int)$this->request->query('advisor',0));
        $tab=$this->request->query('view','evolucion');
        if(!is_string($tab)||(!isset(RentalDemand::TABS[$tab])&&!isset(RentalDemand::PRICES[$tab])))$tab='evolucion';
        $cut=StrategicObjectivesService::closedMonth($year,$now);
        $pending=!$cut||$month>$cut;
        $base=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/');
        $url=$base.self::PATH;
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year,$month,$area,0,'','informe_anio','','','','niif',$area,$current+1);
        $personalLine=\App\Services\SalesReview::personalLine($_SESSION['cartera_auth']);
        if($personalLine){
            $actor=(int)($_SESSION['cartera_auth']['id_empleado']??0);
            if(!$actor||($id&&$actor!==$id)||$tab==='cierres'){http_response_code(403);return;}
            $id=$actor;
        }
        $sales=($personalLine??$this->request->query('line'))==='venta';
        $line=$sales?'venta':'arriendo';
        $eligible=null;
        if($year===2027){
            try{
                $plans=(new \App\Services\DashboardBudgetApi())->budgets($year);
                $eligible=\App\Services\SalesReview::planned($plans,$sales?'Ventas':'Arrendamientos');
            }catch(\Throwable){http_response_code(503);echo 'No se pudo validar el presupuesto de 2027.';return;}
            if($id&&!isset($eligible[$id])){
                if($personalLine||$this->request->method()!=='GET'){echo 'Sin presupuesto asignado para 2027.';return;}
                $id=0;
            }
        }
        if($sales&&$tab!=='calidad')$tab='alertas';
        $manager=DemandJourney::manager($_SESSION['cartera_auth']);
        $csrf=$_SESSION['demanda_csrf']??=bin2hex(random_bytes(32));
        $target=null;
        $message='';
        if($tab==='alertas'){
            $save=$this->request->method()==='POST';
            if($save&&(!$manager||!is_string($this->request->post('csrf'))||!hash_equals($csrf,$this->request->post('csrf')))){
                http_response_code(403);echo 'Sin autorización para cambiar la meta.';return;
            }
            try{
                $target=DemandRecovery::target($db,$line,$year,$save?(string)$this->request->post('target',''):null);
                if($save){
                    header('Location: '.$url.'?'.http_build_query(compact('year','month','line')+['advisor'=>$id,'view'=>'alertas']).'#meta',true,303);
                    return;
                }
            }catch(\InvalidArgumentException){$message='Usa un porcentaje de 0 a 100 con máximo dos decimales.';}
            catch(\Throwable){$message='Meta pendiente. No se pudo confirmar el valor almacenado.';}
        }
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if($tab==='calidad'){
            $authId=(int)($_SESSION['cartera_auth']['id_empleado']??0);
            if(!$manager)$id=$authId;
            $quality=\App\Services\ServiceQuality::read($sales?'Venta':'Arriendo',$year,$month,$cut,$id,$manager);
            $model=['people'=>$quality['people'],'funnel'=>null];
            if($sales&&$manager)$model['people']+=\App\Services\SalesReview::EXTERNAL;
            if($eligible!==null)$model['people']=array_intersect_key($model['people'],$eligible);
            require dirname(__DIR__).'/Views/finanzas/demanda_arriendo.php';
            return;
        }
        if($sales){
            $model=['people'=>[],'series'=>[],'byAgent'=>[],'funnel'=>null];
            try{$model=array_replace($model,DemandRecovery::sales($year,$month,$cut,$id));}
            catch(\Throwable){error_log('Pendiente el resumen de ventas de Reportes.');}
            $model['people']+=\App\Services\SalesReview::EXTERNAL;
            if(!$cut||$month>$cut||($id&&!isset($model['people'][$id]))){
                try{
                    [$body,$status]=\App\Services\ReportesApi::many(['staff'=>['route'=>'funcionarios/list']])['staff'];
                    $staff=json_decode((string)$body,true);
                    if($status===200&&\App\Services\ReportesApi::valid($staff)){
                        foreach(\App\Services\SalesReview::roster($staff['funcionarios']??[]) as $key=>$person)
                            $model['people'][$key]=$person['name'];
                    }
                }catch(\Throwable){error_log('No se recibió el directorio de Ventas.');}
            }
            if($eligible!==null)$model['people']=array_intersect_key($model['people'],$eligible);
            require dirname(__DIR__).'/Views/finanzas/demanda_arriendo.php';
            return;
        }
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
        if($eligible!==null){
            $model['people']=array_intersect_key($model['people'],$eligible);
            foreach($plans as $row){
                $key=(int)$row['id_empleado'];
                if(isset($eligible[$key]))$model['people'][$key]??=$row['nombre_funcionario']??('Consultor '.$key);
            }
        }
        $previous=$data['previous']??[];
        $prior=RentalDemand::funnel($previous['por_funcionario_estado_comercial']??[],(int)($previous['totales']['total_tickets']??-1));
        unset($data);
        $kind=$this->request->query('kind','');
        if(!in_array($kind,\App\Services\DistrictCoverage::TYPES,true))$kind='';
        $supply=[];
        if($tab==='oferta')$kind='';
        if(($tab==='oferta'||($tab==='barrios'&&!$personalLine))&&!$pending){
            try{$supply=\App\Services\DistrictCoverage::load($year,$month?:$cut,$kind,$month?:1);}
            catch(\Throwable){error_log('Oferta por barrio pendiente');}
        }
        $ticket=max(0,(int)$this->request->query('ticket',0));
        $journey=[];
        if(!$pending&&!empty($model['funnel']['total']['tasks'])){
            try{
                $journey=DemandJourney::read($_SESSION['cartera_auth'],$year,$month,$cut,$id,$tab==='oferta'?'barrios':$tab,$ticket);
            }catch(\Throwable){
                $journey=['warning'=>'No se pudo consultar el recorrido. Se mantiene pendiente.'];
            }
        }
        if($tab==='oferta'){
            $profiles=isset($journey['valid'])&&$journey['valid']===($model['funnel']['total']['tasks']??null)?($journey['evidence']['profiles']??null):null;
            try{$offer=\App\Services\RentalOffer::load($year,$month,$cut,$id,$profiles,$supply);}
            catch(\Throwable){$offer=[];error_log('No se pudo conciliar la oferta comercial');}
            if($this->request->query('pdf')==='1'){
                if(empty($offer['portfolio'])||($id&&!isset($model['people'][$id]))){http_response_code(409);echo 'Actualiza la oferta antes de descargar.';return;}
                $name=$id?$model['people'][$id]:'Empresa · Supervisión y Mercadeo';
                $pdf=\App\Services\RentalOfferPdf::render($offer,$name,$year,$month,$cut,$now,$id);
                header('Content-Type: application/pdf');
                header('Content-Length: '.strlen($pdf));
                header('Content-Disposition: inline; filename="Oferta-'.$year.'-'.$month.'-'.$id.'.pdf"');
                echo $pdf;return;
            }
        }
        require dirname(__DIR__).'/Views/finanzas/demanda_arriendo.php';
    }
}
