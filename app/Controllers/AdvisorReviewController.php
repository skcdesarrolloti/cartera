<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\ReportReadSteps;
use App\Services\AutomationProgress35;
use App\Http\Request;
use App\Services\AdvisorWeekly;
use App\Services\SalesReview;
use App\Repositories\CommercialRequests;
use App\Services\AdvisorMeeting;
use App\Repositories\AdvisorActionRepository;
use App\Infrastructure\Database;
use App\Navigation\DashboardSidebarMenuBuilder;
use App\Repositories\{AreaRepository,BudgetAccountAnalysisRepository};
use App\Services\{AdvisorReview as Review,AdvisorMonthlyPdf,DashboardBudgetApi,FinancialAreaScopeService,StrategicObjectivesService};

final class AdvisorReviewController
{
    public const PATH='/finanzas/objetivos-estrategicos/asesores';
    public function __construct(private Request $request){}
    private function pdf(string $bytes,string $file):void
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="'.$file.'.pdf"');
        header('Content-Length: '.strlen($bytes));echo $bytes;
    }
    private function origins():void
    {
        $r=$this->request;
        $auth=$_SESSION['cartera_auth'];
        $person=\App\Services\MarketOrigins::scope($auth,(int)$r->query('advisor',0));
        if($person===null||$r->method()!=='GET'){http_response_code(403);return;}
        $yr=(int)$r->query('year');
        $period=(int)$r->query('month',0);
        $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        if($yr<2023||$yr>(int)$today->format('Y')+1||$period<0||$period>12){http_response_code(400);return;}
        $last=StrategicObjectivesService::closedMonth($yr,$today);
        $partial=$period&&$today->format('Y-n')==="$yr-$period";
        if($partial)$last=$period;
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if($r->query('compare331')==='1'){
            if($person!==0){http_response_code(403);return;}
            if($r->query('scales333')==='1'){
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: private, no-store');
                try{
                    [$raw,$status]=\App\Services\ReportesApi::send('compensacion/aux-servicios-escalas');
                    $data=json_decode($raw?:'{}',true);
                    if($status===200 && !empty($data['success']) && !empty($data['configuracion']['vigente'])){
                        $scales=$data['escalas']??[];
                        $scales['config']=array_intersect_key($data['configuracion'],array_flip([
                            'umbral_avisos','umbral_precaptaciones','factor_seguridad','factor_prestacional',
                            'valor_transporte_avisos','valor_transporte_precaptaciones'
                        ]));
                        echo json_encode($scales,JSON_THROW_ON_ERROR);
                        return;
                    }
                }catch(\Throwable){}
                http_response_code(503);
                echo '{}';
                return;
            }
            $selected331=$yr;
            [$yr,$last,$available]=\App\Services\CaptureStrategy331::window($yr,$period,$today);
            if($r->query('field331')==='1'){
                $facade331=$r->query('facade331')==='1';
                try{$audit=$available?\App\Services\FieldReview331::read($yr,$period,$last,\App\Services\DemandJourney::manager($auth),$facade331):[];}
                catch(\Throwable){$audit=[];}
                header('Content-Type: text/html; charset=utf-8');
                require dirname(__DIR__).'/Views/finanzas/partials/captacion331_field.php';
                return;
            }
            if($r->query('agents331')==='1'){
                try{$audit=$available?\App\Services\CaptureAgents331::read($yr,$period,$last):[];}
                catch(\Throwable){$audit=[];}
                header('Content-Type: text/html; charset=utf-8');
                require dirname(__DIR__).'/Views/finanzas/partials/captacion331_agents.php';
                return;
            }
            if($r->query('strategy331')==='1'){
                try{$audit=$available?\App\Services\CaptureStrategy331::read($yr,$period,$last):[];}
                catch(\Throwable){$audit=[];}
                header('Content-Type: text/html; charset=utf-8');
                require dirname(__DIR__).'/Views/finanzas/partials/captacion331_plan.php';
                return;
            }
            $comparison=[];
            $balances333=[];
            if($available && \App\Services\CaptureCosts333::permitted($auth)){
                try{
                    $db=Database::connection();
                    $area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
                    $profile=\App\Services\RequestContextService::resolveIncomeProfile($r);
                    $source333=(new \App\Repositories\IndicatorPeriodSourceRepository($db))->read($area,$yr,$yr,$profile);
                    $balances333=\App\Services\CaptureCosts333::controls($source333,$yr,$period,$last);
                    unset($source333);
                }catch(\Throwable){$balances333=[];}
            }
            if($available){
                $queries=$dealQueries=[];
                foreach([$yr-1,$yr] as $y){
                    foreach(\App\Services\MarketOrigins::queries($y,$period,$last) as $k=>$query){
                        if(!str_starts_with($k,'prior_'))$queries[$y.'_'.$k]=$query;
                    }
                    $dealQueries[$y.'_sales']=['linea'=>'venta','route'=>'reportes/negocios/cerrados','year'=>$y,'month_from'=>$period?:1,'month_to'=>$period?:$last,'incluir_negocios'=>1];
                    $dealQueries[$y.'_deals']=['route'=>'reportes/negocios/cerrados','year'=>$y,'month_from'=>$period?:1,'month_to'=>$period?:$last,'incluir_negocios'=>1];
                }
                try{$data=\App\Services\RentalDemand::read($queries);}
                catch(\Throwable){$data=[];}
                // Cierres informa la fecha en cada negocio. No siempre devuelve year en la raíz.
                try{$data+=\App\Services\AdvisorReview::readSeries($dealQueries);}
                catch(\Throwable){/* Se conservan las captaciones aunque falte el informe de cierres. */}
                foreach([$yr-1,$yr] as $y){
                    $source=[];
                    foreach($data as $k=>$value)if(str_starts_with($k,$y.'_'))$source[substr($k,5)]=$value;
                    $comparison[$y]=\App\Services\MarketOrigins::comparison($source,$period,$last,$y);
                }
            }
            header('Content-Type: text/html; charset=utf-8');
            require dirname(__DIR__).'/Views/finanzas/partials/captacion331_tabla.php';
            return;
        }
        $queries=\App\Services\MarketOrigins::queries($yr,$period,$last,$person);
        if($partial)foreach($queries as $k=>$q){
            $queries[$k]['day_to']=min((int)$today->format('j'),(int)(new \DateTimeImmutable($q['year']."-$period-01"))->format('t'));
        }
        try{
            $raw=$queries?\App\Services\RentalDemand::read($queries):[];
            $groups=\App\Services\MarketOrigins::build($raw,$period,$last,$person);
        }catch(\Throwable){$groups=[];}
        header('Content-Type: text/html; charset=utf-8');
        require dirname(__DIR__).'/Views/finanzas/partials/captaciones_tabla.php';
    }

    public function handle():void
    {
        header('Cache-Control: private, no-store');
        $db=Database::connection();
        if(empty($_SESSION['cartera_auth']['ok'])){http_response_code(403);echo 'Inicia sesión en Gestión Financiera para consultar las evaluaciones.';return;}
        if($this->request->query('view')==='origins'){
            $this->origins();
            return;
        }
        $area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $get=function(string $key)use($db,$area){
            $s=$db->prepare('SELECT archivo FROM finanzas_informe_asesor_archivos WHERE area_id=? AND anio=2027 AND clave=?');
            $s->bind_param('is',$area,$key);$s->execute();return $s->get_result()->fetch_row()[0]??'';
        };
        $auth=$_SESSION['cartera_auth'];
        $actor=(int)($auth['id_empleado']??0);
        $canDiagnose=SalesReview::portalAccess($auth);
        if(!$canDiagnose&&$this->request->query('portalPdf')!==null){http_response_code(403);return;}
        $mayUpdate=SalesReview::marketing($auth);
        $personalLine=SalesReview::personalLine($auth);
        if($this->request->query('qualityInfo')==='1'&&(!$mayUpdate||$personalLine)){
            http_response_code(403);
            echo 'Informe reservado al equipo autorizado.';
            return;
        }
        if($personalLine&&(!$actor||($this->request->query('advisor')&&$actor!==(int)$this->request->query('advisor')))){
            http_response_code(403);echo 'Consulta disponible solo para tu propia ficha.';return;
        }
        $sales=($personalLine??$this->request->query('line'))==='venta';
        $line=$sales?'venta':'arriendo';
        $team=$sales?[]:json_decode($get('plan'),true);
        if(!$sales&&!$team){http_response_code(404);echo 'No hay informe anual en esta área.';return;}
        $r=$this->request;$download=(string)$r->query('annual','');
        if($download!==''){
            if($personalLine||$sales||!$mayUpdate){http_response_code(403);return;}
            if(!isset($team[$download])&&!in_array($download,['equipo','mercadeo','operativo'],true)){http_response_code(404);return;}
            $this->pdf($get($download),'SKC-2027-'.$download);return;
        }
        $base=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/');
        $url=$base.self::PATH;
        $requested=(string)$r->query('view','month');
        $supervision=$requested==='supervision';
        $manager=\App\Services\DemandJourney::manager($_SESSION['cartera_auth']);
        $isMarket=in_array($requested,['markets','marketing'],true);
        if(($isMarket&&!$mayUpdate)||($requested==='weekly'&&!$manager)){http_response_code(403);return;}
        if($sales&&!$supervision&&!$isMarket)$requested='month';
        $view=$supervision?'month':$requested;$id=$personalLine?$actor:(int)$r->query('advisor',0);
        $year=(int)$r->query('year',$view==='marketing'||StrategicObjectivesService::closedMonth(2027)>0?2027:2026);
        if($view==='markets'&&$r->query('year')===null){
            $year=(int)(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y');
            if(!StrategicObjectivesService::closedMonth($year))$year--;
        }
        $m=(int)$r->query('month',$r->query('periodo',0));
        if($r->query('month')===null&&$r->query('periodo')===null&&in_array($view,['month','markets'],true))$m=StrategicObjectivesService::closedMonth($year);
        if($r->query('replies17')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $reviewer17=$manager&&!$personalLine;
            if($actor<1||(!$reviewer17&&!$personalLine)||$line!==$r->query('line')||$id<0||
                $year<2024||$year>2099||$m<0||$m>12||!in_array($r->method(),['GET','POST'],true)){
                http_response_code(403);return;
            }
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            $posting=$r->method()==='POST';
            if($posting&&(!is_string($r->post('csrf'))||!hash_equals($token,$r->post('csrf')))){
                http_response_code(403);return;
            }
            session_write_close();
            try{
                new \App\Repositories\DiscardReviews($db,$area);
                $store=new \App\Repositories\AuditReplies($db,$area);
                $scope17=$reviewer17?$id:$actor;
                $cases=$store->read($year,$m,$line,$scope17);
                if($posting){
                    $key=$r->post('key','');
                    $items=$cases[$key]??[];
                    $row=end($items);
                    if(!$row||(string)$row['paso']!==$r->post('step',''))throw new \DomainException('El caso cambió. Actualice la consulta.');
                    $store->decide($row+['linea'=>$line],$reviewer17,$actor,$r->post('action',''),trim($r->post('note','')),trim($r->post('proof','')));
                    $cases=$store->read($year,$m,$line,$scope17);
                }
                $weight=\App\Services\Goals18::lights((new \App\Repositories\PromotionBoard($db,$area))->read(),$year,$line)['auditWeight'];
                $score=static fn($month)=>\App\Repositories\AuditReplies::score($cases,$month,$weight);
                $scores=$m?['Mes'=>$score($m),'Acumulado'=>$score(0)]:['Año'=>$score(0)];
                if(!$reviewer17){
                    foreach($cases as &$events)foreach($events as &$entry){
                        unset($entry['actor'],$entry['resultado']);
                    }
                    unset($entry,$events);
                }
                echo json_encode(compact('cases','scores','token')+['manager'=>$reviewer17,'team'=>!$scope17],JSON_THROW_ON_ERROR);
            }catch(\DomainException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);}
            catch(\Throwable){http_response_code(409);echo json_encode(['error'=>'Actualice antes de volver a intentar.']);}
            return;
        }
        if($r->query('preventive')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
            if(!$supervision||!$manager||$personalLine||$actor<1||$r->method()!=='GET'||
                $line!==$r->query('line')||$year<2024||$m<1||$m>12||sprintf('%04d-%02d',$year,$m)>$today->format('Y-m')){
                http_response_code(403);return;
            }
            session_write_close();
            try{
                echo json_encode(\App\Services\PreventiveReview::read($year,$m,$line),JSON_THROW_ON_ERROR);
            }catch(\Throwable){http_response_code(503);echo '{}';}
            return;
        }
        if($r->query('audit17')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $month=sprintf('%04d-%02d',$year,$m);
            $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
            if(!$supervision||!$manager||$personalLine||$actor<1||!in_array($r->method(),['GET','POST'],true)||
                $line!==$r->query('line')||$year<2024||$m<1||$m>12||$month>$now->format('Y-m')){
                http_response_code(403);return;
            }
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            $post=$r->method()==='POST';
            if($post&&(!is_string($r->post('csrf'))||!hash_equals($token,$r->post('csrf')))){
                http_response_code(403);return;
            }
            session_write_close();
            try{
                $query=['route'=>'llamadas/estadisticas','motivo'=>ucfirst($line),'year'=>$year,'month_from'=>$m,'month_to'=>$m,
                    'ligero'=>1,'include_advanced'=>0];
                try{$raw=\App\Services\AdvisorReview::readSeries(['audit'=>$query])['audit']['data']??[];}
                catch(\Throwable){$raw=[];}
                $goals=\App\Services\Goals18::lights((new \App\Repositories\PromotionBoard($db,$area))->read(),$year,$line);
                $list=\App\Services\DiscardAudit17::cases($month,$line,$raw);
                $sample=\App\Services\SupervisionGoals17::sample($list,$month,$line,$goals['sampleAudit']);
                foreach($sample as $key=>$_)$list['rows'][$key]['sample']=true;
                $repo=new \App\Repositories\DiscardReviews($db,$area);
                if(!$post&&$r->query('score17')==='1'){
                    $months=[];$queries=[];
                    for($num=1;$num<$m;$num++){
                        $queries[sprintf('%04d-%02d',$year,$num)]=['month_from'=>$num,'month_to'=>$num]+$query;
                    }
                    foreach(array_chunk($queries,4,true) as $part){
                        try{$results=\App\Services\AdvisorReview::readSeries($part);}
                        catch(\Throwable){$results=[];}
                        foreach($part as $period=>$_){
                            $prior=\App\Services\DiscardAudit17::cases($period,$line,$results[$period]['data']??[]);
                            $months[]=\App\Services\SupervisionGoals17::measure($prior,$repo->read($period,$line),$period,$line,$goals,$now,$month);
                        }
                    }
                    $current=\App\Services\SupervisionGoals17::measure($list,$repo->read($month,$line),$month,$line,$goals,$now);
                    $months[]=$current;
                    echo json_encode(['impact'=>[\App\Services\SupervisionGoals17::impact([$current]),\App\Services\SupervisionGoals17::impact($months)],
                        'month'=>\App\Services\SupervisionGoals17::combine([$current],$goals),
                        'year'=>\App\Services\SupervisionGoals17::combine($months,$goals),
                        'complete'=>count(array_filter($months,fn($v)=>$v['complete'])),
                        'coverage'=>array_column(array_filter($months,fn($v)=>!$v['complete']),'period'),
                        'amber'=>$goals['amber'],'open'=>$month===$now->format('Y-m')],JSON_THROW_ON_ERROR);
                    return;
                }
                if($post){
                    $fields=[];
                    foreach(['id','version','result','ref','next','authorized','independent'] as $field){
                        $fields[$field]=$r->post($field,'');
                        if(!is_string($fields[$field]))throw new \InvalidArgumentException('Datos inválidos.');
                    }
                    $case=$list['rows'][$fields['id']]??null;
                    if(!$case)throw new \InvalidArgumentException('Caso no disponible en este período.');
                    $repo->append($month,$line,$case,$fields,$actor,(string)($auth['nombre']??''),$now);
                }
                $history=$repo->read($month,$line);
                foreach($list['rows'] as $key=>$row){
                    $outcome=\App\Services\SupervisionGoals17::outcome($row,$history[$key]??[],$now->getTimestamp());
                    $outcome['deals']=array_keys($outcome['deals']);
                    $list['rows'][$key]['outcome']=$outcome;
                    unset($list['rows'][$key]['deals']);
                }
                $list['rows']=array_values($list['rows']);
                echo json_encode($list+['limit'=>$goals['hoursAudit'],'history'=>$history,'csrf'=>$token,'today'=>$now->format('Y-m-d')],JSON_THROW_ON_ERROR);
            }catch(\InvalidArgumentException|\DomainException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);}
            catch(\Throwable){http_response_code($post?409:503);}
            return;
        }
        if($r->query('review17')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if(!$manager||!$mayUpdate||$personalLine||$view!=='markets'||$r->method()!=='GET'){
                http_response_code(403);return;
            }
            $month=sprintf('%04d-%02d',$year,$m);
            $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
            $targetYear=(int)$r->query('goalYear',$year);
            if($year<2024||$targetYear<2024||$targetYear>2100||$m<1||$m>12||$month>$today->format('Y-m')||$r->query('line')!==$line){
                http_response_code(422);return;
            }
            try{
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                $config=\App\Services\Goals18::lights((new \App\Repositories\PromotionBoard($db,$area))->read(),$targetYear,$line);
                $audit=\App\Services\DiscardAudit17::summary($month,$line);
                try{$result=\App\Services\PortalReview::monthly($year,$m,$sales,null);}
                catch(\Throwable){$result=[];}
                echo json_encode(['min'=>$config['justified17'],'max'=>$config['unreviewed17'],
                    'partial'=>$month===$today->format('Y-m'),'audit'=>$audit,
                    'people'=>$result['people']??[],'total'=>$result['discard']??null],JSON_THROW_ON_ERROR);
            }catch(\Throwable){http_response_code(503);}
            return;
        }
        if($r->query('follow21')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if(!$manager||$personalLine||(!$supervision&&$view!=='markets')||$r->method()!=='GET'){
                http_response_code(403);return;
            }
            $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
            $month=sprintf('%04d-%02d',$year,$m);
            if($year<2025||$m<1||$m>12||$month>$today->format('Y-m')||$r->query('line')!==$line){
                http_response_code(422);return;
            }
            try{
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                $board21=(new \App\Repositories\PromotionBoard($db,$area))->read();
                $config21=\App\Services\Goals18::lights($board21,$year,$line);
                $report21=\App\Services\MarketDemandProfile::load($year,$m,$m,$sales,summaryOnly:true,follow21:true);
                $groups=$report21['search']['all21']??null;
                if(!is_array($groups)){http_response_code(503);return;}
                echo json_encode(['groups'=>$groups,'goals'=>[$config21['follow21'],$config21['talk21'],$config21['budget21']],'amber'=>$config21['amber'],
                    'open'=>$month===$today->format('Y-m'),'cut'=>$today->format('d/m/Y H:i')],JSON_THROW_ON_ERROR);
            }catch(\Throwable $e){http_response_code(503);}
            return;
        }
        if($r->query('programs16')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $today=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
            if($view!=='markets'||!$mayUpdate||$personalLine||$year<2026||$year>max(2027,(int)$today+1)||!in_array($r->method(),['GET','POST'],true)){http_response_code(403);return;}
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            $edit=$manager&&$actor>0;
            try{
                $board=new \App\Repositories\PromotionBoard($db,$area);
                if($r->method()==='POST'){
                    if(!$edit||!is_string($r->post('csrf'))||!hash_equals($token,$r->post('csrf'))){http_response_code(403);return;}
                    $input=[];
                    foreach(['month','id','owner','proof','goal','actual','base','version','action','due'] as $k){
                        $v=$r->post($k,'');
                        if(!is_string($v))throw new \InvalidArgumentException('Formato inválido.');
                        $input[$k]=$v;
                    }
                    if($year>=2027)$input['goal']=(string)($board->read()['programs16'][$year][$line][$input['id']][(int)$input['month']]['goal']??'');
                    $board->save16($year,$line,$input,$actor,$today);
                }
                echo json_encode(\App\Services\Programs16::report($board->read(),$year,$line)+['token'=>$edit?$token:null,'today'=>$today],JSON_THROW_ON_ERROR);
            }catch(\DomainException){http_response_code(409);echo json_encode(['message'=>'Otra persona modificó el mes. Recargue antes de guardar.']);}
            catch(\InvalidArgumentException $e){http_response_code(422);echo json_encode(['message'=>$e->getMessage()]);}
            catch(\Throwable){http_response_code(500);echo json_encode(['message'=>'No se pudo confirmar el registro.']);}
            return;
        }
        if($r->query('progress35')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if(!$mayUpdate||$personalLine||$view!=='markets'||!in_array($r->method(),['GET','POST'],true)){
                http_response_code(403);return;
            }
            $edit=$manager&&$actor>0;
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            $save=$r->method()==='POST';
            if($save&&(!$edit||!is_string($r->post('csrf'))||!hash_equals($token,$r->post('csrf')))){
                http_response_code(403);return;
            }
            try{
                $board=new \App\Repositories\PromotionBoard($db,$area);
                $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
                if($save){
                    $input=[];
                    $meeting=$r->post('action')==='meeting';
                    $fields=$meeting?['revision','day','people','decisions','next']:['id','version','owner','due','actual','value','blocked','note'];
                    foreach($fields as $key)$input[$key]=$r->post($key,'');
                    if($meeting)$board->meeting35($input,$actor,$now);
                    else $board->progress35($input,$actor,$now);
                }
                $progress=$board->read();
                $meetings=array_reverse(array_values($progress['meetings35']??[]));
                foreach($meetings as &$entry){
                    unset($entry['actor']);
                    if(!$edit)unset($entry['people'],$entry['decisions']);
                }
                unset($entry);
                echo json_encode(['token'=>$edit?$token:null,'today'=>$now->format('Y-m-d'),
                    'launch'=>AutomationProgress35::LAUNCH,'revision'=>AutomationProgress35::revision($progress),
                    'meetings'=>$meetings,'rows'=>(object)AutomationProgress35::snapshot($progress['progress35']??[])],JSON_THROW_ON_ERROR);
            }catch(\InvalidArgumentException $e){http_response_code(422);echo json_encode(['message'=>$e->getMessage()]);}
            catch(\DomainException){http_response_code(409);}
            catch(\Throwable){http_response_code(503);}
            return;
        }
        if($r->query('priority47')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if(!$mayUpdate||$personalLine||$requested!=='markets'||!in_array($r->method(),['GET','POST'],true)){
                http_response_code(403);return;
            }
            $edit=$manager&&$actor>0;
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            $save=$r->method()==='POST';
            if($save&&(!$edit||!hash_equals($token,(string)$r->post('csrf',''))||$r->post('line')!==$line)){
                http_response_code(403);return;
            }
            try{
                $board=new \App\Repositories\PromotionBoard($db,$area);
                if($save)$board->priorities47($line,(array)$r->post('settings',[]),$actor);
                $saved=$board->read();
                echo json_encode(['token'=>$edit?$token:null,
                    'territory'=>['year'=>max(2027,$year),'arriendo'=>$board::territoryRates($saved,max(2027,$year),'arriendo'),'venta'=>$board::territoryRates($saved,max(2027,$year),'venta')],
                    'arriendo'=>\App\Services\CompetitionNeeds::settings($saved,'arriendo'),
                    'venta'=>\App\Services\CompetitionNeeds::settings($saved,'venta')],JSON_THROW_ON_ERROR);
            }catch(\InvalidArgumentException){http_response_code(422);}
            catch(\Throwable){http_response_code($save?409:503);}
            return;
        }
        if($r->query('discardReview')!==null){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $op=$r->query('discardReview');
            $portal=filter_var($r->query('portal'),FILTER_VALIDATE_INT);
            if(!$mayUpdate||$personalLine||$view!=='markets'||!in_array($r->method(),['GET','POST'],true)){http_response_code(403);return;}
            if($portal===false||!isset(\App\Services\PortalReview::MEDIA[$portal])||$year<2024||$year>2100
                ||!in_array($op,['goal','month'],true)){http_response_code(422);return;}
            try{
                if($op==='month'){
                    if($r->method()!=='GET'||$m<1||$m>12||sprintf('%04d-%02d',$year,$m)>(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m')){http_response_code(422);return;}
                    session_write_close();
                    echo json_encode(\App\Services\PortalReview::monthly($year,$m,$sales,$portal),JSON_THROW_ON_ERROR);
                    return;
                }
                $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
                $edit=$manager&&$actor>0;
                $board=new \App\Repositories\PromotionBoard($db,$area);
                if($r->method()==='POST'){
                    if(!$edit||$line!==$r->post('line')||!hash_equals($token,(string)$r->post('csrf',''))){http_response_code(403);return;}
                    $controls=$r->post('controls',null);
                    if(($controls!==null&&!is_array($controls))||!is_numeric($r->post('rate')))throw new \InvalidArgumentException();
                    $board->discardGoal($year,$line,$portal,(float)$r->post('rate'),$actor,(int)$r->post('version',-1),$controls);
                }
                $goal=$board->read()['discardGoal'][$year][$line][$portal]??[];
                echo json_encode(\App\Services\DiscardGoals::get($goal,$line,$year,$portal)+['token'=>$edit?$token:null],JSON_THROW_ON_ERROR);
            }catch(\InvalidArgumentException){http_response_code(422);}
            catch(\Throwable){http_response_code($r->method()==='POST'?409:503);}
            return;
        }
        if($r->query('portalReview')!==null){
            if($view!=='markets'||!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            $part=$r->query('portalReview');
            $from=$r->query('startMonth');
            $to=$r->query('endMonth');
            $today=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m');
            if(!in_array($part,['results','visits'],true)||!is_string($from)||!is_string($to)
                ||!\App\Services\PortalReview::valid($from,$to,$today)){http_response_code(422);return;}
            session_write_close();
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            try{
                echo json_encode(\App\Services\PortalReview::load($from,$to,$sales,$part),JSON_THROW_ON_ERROR);
            }catch(\Throwable){http_response_code(503);echo '{}';}
            return;
        }
        if($r->query('social454')==='1'){
            if($view!=='markets'||!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            $baseYear=(int)$r->query('baseYear');
            $y=(int)$r->query('sampleYear');
            $through=StrategicObjectivesService::closedMonth($baseYear);
            if(!$through||$baseYear<2024||!in_array($y,[$baseYear,$baseYear-1],true)){http_response_code(422);return;}
            $period162=(int)$r->query('period162',0);
            if($period162<0||$period162>$through){http_response_code(422);return;}
            if($period162)$through=$period162;
            session_write_close();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(\App\Services\SocialResults454::load($y,$through,$sales,$period162&&$r->query('single162')==='1'?$period162:0),JSON_THROW_ON_ERROR);
            return;
        }
        if($r->query('recoveryReceipts')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if($view!=='markets'||!$manager||$personalLine||!in_array($r->method(),['GET','POST'],true)){http_response_code(403);echo '{"message":"Solo Gerencia entrega los cobros."}';return;}
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            try{
                $fetch=static function():array{
                    [$raw,$code]=\App\Services\ReportesApi::send('reportes/negocios/recaudos',['rol'=>'gerencia']);
                    $d=is_string($raw)?json_decode($raw,true):null;
                    if($code!==200||!\App\Services\ReportesApi::valid($d))throw new \RuntimeException('Reportes no entregó los negocios recuperados. Intente de nuevo.');
                    return $d;
                };
                $log=new \App\Repositories\RecoveryDeliveries($db,$area);
                $report=$fetch();
                if($r->method()==='POST'){
                    if(!$actor||!hash_equals($token,(string)$r->post('csrf',''))){http_response_code(403);echo '{"message":"La sesión cambió. Recargue la página."}';return;}
                    $f=$r->allFiles()['receipts']??null;$csv='';
                    if(is_array($f)&&($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
                        if($f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||$f['size']>2*1024*1024)throw new \InvalidArgumentException('El archivo no llegó completo o pasa de 2 MB.');
                        $csv=(string)file_get_contents($f['tmp_name']);
                    }
                    $lineTo=(string)$r->post('recoveryLine','');$to=(string)$r->post('to','');
                    $built=\App\Services\RecoveryReceipts::build($lineTo,(string)$r->post('from',''),$to,$csv,$r->post('none')==='1',
                        \App\Services\RecoveryReceipts::deals($report,$lineTo,$to),(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d'));
                    if($r->post('action')!=='enviar'){echo json_encode(['summary'=>$built['summary']],JSON_THROW_ON_ERROR);return;}
                    // Se envía solo lo que la persona acaba de revisar.
                    if(!hash_equals($built['summary']['hash'],(string)$r->post('hash','')))throw new \InvalidArgumentException('Los datos cambiaron después de revisarlos. Revise otra vez.');
                    [$raw,$code]=\App\Services\ReportesApi::sendJson('reportes/negocios/recaudos/registrar',$built['payload']);
                    $answer=is_string($raw)?json_decode($raw,true):null;
                    $detail=implode(' ',array_filter(array_map(static fn($v)=>is_scalar($v)?(string)$v:'',[...(array)($answer['errores']??[]),$answer['message']??''])));
                    $log->add($built['payload'],$built['summary'],$code,$detail,$actor);
                    if(!in_array($code,[200,201],true)||!\App\Services\ReportesApi::valid($answer))throw new \RuntimeException('Reportes no recibió los cobros. '.($detail?:'Intente de nuevo: repetir el envío no duplica.'));
                    $report=$fetch();
                }
                echo json_encode(['lines'=>$report['lineas']??[],'since'=>$report['registro_de_mercadeo_desde']??null,'sent'=>$log->recent(),'token'=>$actor?$token:null],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            }catch(\InvalidArgumentException $e){http_response_code(422);echo json_encode(['message'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
            catch(\mysqli_sql_exception){http_response_code(503);echo '{"message":"Consulta no disponible."}';}
            catch(\RuntimeException $e){http_response_code(502);echo json_encode(['message'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
            catch(\Throwable){http_response_code(503);echo '{"message":"Consulta no disponible."}';}
            return;
        }
        if($r->query('competitionClose')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if($view!=='markets'||!$mayUpdate||$personalLine||!in_array($r->method(),['GET','POST'],true)){http_response_code(403);return;}
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            try{
                $store=new \App\Repositories\CompetitionCuts($db,$area);
                if($r->method()==='POST'){
                    $do=(string)$r->post('action','');
                    if(!$actor||!hash_equals($token,(string)$r->post('csrf',''))||($do!=='preparar'&&!$manager)){http_response_code(403);echo '{"message":"Sin permiso para esta acción."}';return;}
                    if($do==='preparar'){
                        $read=static function(string $key)use($r):string{
                            $f=$r->allFiles()[$key]??null;
                            if(!is_array($f)||($f['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return '';
                            if($f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||$f['size']>15*1024*1024)throw new \InvalidArgumentException('El archivo no llegó completo o pasa de 15 MB.');
                            return (string)file_get_contents($f['tmp_name']);
                        };
                        $store->prepare((string)$r->post('day',''),$read('ads'),$read('sources'),$r->post('only')==='1',$actor,
                            fn(string $month)=>array_values(array_filter(self::competitionCuts($store),fn($c)=>str_starts_with($c['date'],$month)))[0]??null);
                    }else $store->decide((int)$r->post('id',0),$do,$r->post('partial')==='1',(string)$r->post('why',''),$actor);
                }
                $rows=$store->history();
                $months=array_values(array_unique([...array_column(array_filter($rows,fn($x)=>$x['estado']==='aprobado'),'mes'),
                    ...array_map(fn($f)=>substr(basename($f),0,7),glob(dirname(__DIR__).'/Data/competencia/????-??-??.json')?:[])]));
                echo json_encode(['rows'=>$rows,'sources'=>\App\Services\CompetitionClose::SOURCES,'actor'=>$actor,'manager'=>(bool)$manager,'token'=>$actor?$token:null,
                    'due'=>\App\Services\CompetitionClose::due((new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d'),$months)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            }catch(\InvalidArgumentException $e){http_response_code(422);echo json_encode(['message'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
            catch(\mysqli_sql_exception){http_response_code(503);echo '{"message":"Cierre no disponible."}';}
            catch(\RuntimeException $e){http_response_code(409);echo json_encode(['message'=>'No se guardó. Vuelva a consultar el cierre.'],JSON_UNESCAPED_UNICODE);}
            catch(\Throwable){http_response_code(503);echo '{"message":"Cierre no disponible."}';}
            return;
        }
        if($r->query('campaigns243')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $token=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
            if($view!=='markets'||!$mayUpdate||$personalLine||!$actor||$r->method()!=='POST'
                ||!hash_equals($token,(string)$r->post('csrf',''))){http_response_code(403);return;}
            $month=(string)$r->post('period');
            if(!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D',$month)){http_response_code(400);return;}
            $today=(new \DateTimeImmutable('today',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            try{
                $tasks=new \App\Repositories\MarketCommitments($db,$area);
                if($r->post('assign')!==null){
                    if(!$manager){http_response_code(403);return;}
                    $owner=trim((string)$r->post('owner'));
                    $due=(string)$r->post('due');
                    if(substr($due,0,7)!==$month)throw new \InvalidArgumentException();
                    (new \App\Repositories\PromotionBoard($db,$area))->assign243($month,$line,(string)$r->post('assign'),
                        static function($row)use($tasks,$db,$month,$sales,$actor,$owner,$due){
                            $action='[2.4 · '.($sales?'Ventas':'Arriendos').' · '.$month.'] 2.4.3.6 '.$row['name'].' · '.$row['type'].' · '.$row['action'];
                            $tasks->save(compact('owner','due','action'),(int)str_replace('-','',$month),0,$actor,true);
                            return (int)$db->insert_id;
                        });
                }
                $batch=\App\Services\Campaigns243::run($db,$area,$line,$month,$today);
                if($batch){
                    $items=array_column($tasks->rows((int)$month,(int)substr($month,5)),null,'id');
                    foreach($batch['rows'] as &$row)if(isset($row['task'])){
                        $t=$items[$row['task']]??[];
                        $row['status']=$t?implode(' · ',[$t['estado'],$t['responsable'],$t['plazo']]):'Ver Plan y seguimiento';
                    }
                    unset($row);
                }
                echo json_encode($batch,JSON_THROW_ON_ERROR);
            }catch(\Throwable $e){error_log('Campañas 243 '.$line.' '.get_class($e).' '.$e->getLine());http_response_code(503);echo '{}';}
            return;
        }
        if($r->query('window243')!==null){
            if($view!=='markets'||!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            $end=sprintf('%04d-%02d',$year,$m);
            $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
            $part=$r->query('window243');
            if($year<2026||$m<1||$m>12||$end>$today->format('Y-m')||!in_array($part,['current','prior','deals'],true)){http_response_code(400);return;}
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            try{
                $payload=$part==='deals'?\App\Services\Expansion243::deals($end,$line):
                    \App\Services\Expansion243::demand($part==='prior'?sprintf('%04d-%02d',$year-1,$m):$end,$sales,$part==='prior');
                echo json_encode($payload,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
            }catch(\Throwable $e){error_log('Expansión 243 '.$part.' '.get_class($e));http_response_code(503);echo '{}';}
            return;
        }
        if($r->query('competition41')==='1'){
            if($view!=='markets'||!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            // Si la tabla no está disponible se conservan los cortes publicados con la aplicación.
            try{$store=new \App\Repositories\CompetitionCuts($db,$area);}catch(\Throwable){$store=null;}
            $cuts=self::competitionCuts($store);
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($cuts,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            return;
        }
        if($r->query('historico322')==='1'){
            if($view!=='markets'||!$manager||!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            header('Cache-Control: private, no-store');
            header('Content-Type: text/html; charset=utf-8');
            if($r->query('externas322')!==null){
                require dirname(__DIR__).'/Views/finanzas/partials/externas322.php';
                return;
            }
            try{
                $options322=\App\Services\OfferProjection::options((array)$r->query('projection',[]));
                $report322=\App\Services\SalesHistory322::load($options322);
            }catch(\Throwable $e){error_log('Histórico 322: '.get_class($e).' en '.$e->getLine());$report322=[];}
            require dirname(__DIR__).'/Views/finanzas/partials/historico322.php';
            return;
        }
        if($supervision&&!$manager){http_response_code(403);echo 'Acceso reservado a Supervisión y Gerencia.';return;}
        if($personalLine&&($r->query('portalPdf')!==null||$r->query('guide')!==null||$r->query('pipeline')!==null)){http_response_code(403);return;}
        if(!$sales&&!$isMarket&&$year===2027){
            try{$annualRows=(new DashboardBudgetApi())->budgets($year);}
            catch(\Throwable){http_response_code(503);echo 'No se pudo verificar el equipo con presupuesto de 2027.';return;}
            $team=array_intersect_key($team,SalesReview::planned($annualRows,'Arrendamientos'));
            if(!$team||($personalLine&&!isset($team[$id]))){echo 'Sin presupuesto de Arriendos asignado para 2027.';return;}
            if(!$personalLine&&$id&&!isset($team[$id])&&$r->method()==='GET')$id=0;
        }
        if($sales&&!$isMarket){
            if(!in_array($year,[2026,2027],true)||$m<0||$m>12||$id<0){http_response_code(400);return;}
            $salesReport=SalesReview::load($year,$m,$id);
            $team=$salesReport['team'];
            if($year===2027&&$salesReport['available']&&(!$team||($personalLine&&!isset($team[$id])))){
                echo 'Sin presupuesto de Ventas asignado para 2027. <a href="?view=month&amp;line=venta&amp;year=2026">Consultar 2026</a>';return;
            }
            if(!$team){http_response_code(503);echo 'No se recibió el directorio de Ventas. Actualiza la consulta.';return;}
            if(!$personalLine&&$id&&!isset($team[$id])&&$r->method()==='GET'){
                header('Location: '.$url.'?'.http_build_query(['view'=>$requested,'line'=>$line,'year'=>$year,'month'=>$m,'advisor'=>0]));return;
            }
        }
        if($isMarket&&$sales)$team=json_decode($get('plan'),true)?:[];
        if(!$sales&&!isset($team[$id])&&$isMarket)$id=0;
        $marketYears=range(2026,max(2027,(int)(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y')+1));
        if((!$isMarket&&$id!==0&&!isset($team[$id]))||!in_array($year,$view==='markets'?$marketYears:[2026,2027],true)||($m!==0&&!isset(Review::MONTHS[$m]))||!in_array($view,['annual','month','marketing','weekly','markets'],true)){http_response_code(400);echo 'Filtro inválido.';return;}
        if($view==='markets'&&$r->query('score15')==='1'){
            if(!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            ReportReadSteps::begin($area,true);
            $retry15=array_filter(explode(',',substr((string)$r->query('retry15',''),0,320)));
            try{$score15=\App\Services\PromotionScore::history15($year,StrategicObjectivesService::closedMonth($year),$retry15);}
            catch(\Throwable){$score15=['error'=>true];}
            ReportReadSteps::finish();
            echo json_encode($score15,JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        if($view==='markets'&&$r->query('ahead221')!==null){
            $part221=$r->query('ahead221');
            if(!$mayUpdate||$personalLine||$r->method()!=='GET'||!in_array($part221,['history','resources'],true)||$r->query('line')!==$line){
                http_response_code(403);return;
            }
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            ReportReadSteps::begin($area,true);
            $payload221=$part221==='history'?\App\Services\Anticipation221::history($sales):\App\Services\Anticipation221::resources($sales,$team);
            ReportReadSteps::finish();
            echo json_encode($payload221);return;
        }
        if($view==='markets'&&$r->query('territory14')==='1'){
            if(!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            ReportReadSteps::begin($area,true);
            $month14=(int)$r->query('evaluation14',0);
            try{$base14=\App\Services\Territory14::read($month14?$year:$year-1,$month14);}
            catch(\Throwable){$base14=[];}
            ReportReadSteps::finish();
            echo json_encode($base14,JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        if($view==='markets'&&$r->query('balance47')!==null){
            $mode47=$r->query('balance47');
            if(!$mayUpdate||$personalLine||$r->method()!=='GET'||!in_array($mode47,['stock','demand'],true)){
                http_response_code(403);return;
            }
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            ReportReadSteps::begin($area,true);
            try{
                $balance47=$mode47==='stock'?\App\Services\MarketBalance47::stock($manager):
                    \App\Services\MarketBalance47::demand($year,$m,min(StrategicObjectivesService::closedMonth($year),max(1,(int)$r->query('through14',12))),$sales);
            }catch(\Throwable $e){error_log('Cruce 4.7 '.get_class($e).' en '.$e->getLine());$balance47=null;}
            ReportReadSteps::finish();
            echo json_encode($balance47,JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        if($view==='markets'&&$r->query('mixed35')!==null){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            if(!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
            $part=$r->query('mixed35');
            if(!in_array($part,['budget','sources','slots'],true)||$year<2024||$year>2100||$m<0||$m>12){http_response_code(422);return;}
            $cut=StrategicObjectivesService::closedMonth($year);
            ReportReadSteps::begin($area,true);
            try{
                if($part==='slots'){
                    $slots35=Review::readSeries(['slots'=>['route'=>'reportes/portales/cupos','rol'=>'gerencia']])['slots']??[];
                    $data35=['date'=>substr((string)($slots35['generado']??''),0,10),
                        'slots'=>array_map(static fn($v)=>array_intersect_key($v,array_flip(['portal','producto','unidad','contratados','consumidos','asignados'])),$slots35['productos']??[])];
                }elseif($part==='budget'){
                    $data35=\App\Services\CompanyResults14::load($year,0,$cut,[])[$year]['months']??[];
                }else{
                    $queries=\App\Services\MarketOrigins::queries($year,$m,$cut);
                    $sources=$queries?\App\Services\MarketOrigins::build(\App\Services\RentalDemand::read($queries),$m,$cut):[];
                    $data35=array_map(static fn($g)=>$g['items'],$sources);
                }
            }catch(\Throwable $e){$data35=[];error_log('Automatizaciones '.$part.' '.get_class($e));}
            finally{ReportReadSteps::finish();}
            echo json_encode($data35,JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        if($view==='markets'&&$r->method()==='GET'&&$r->query('marketSync')!==null){
            if(!$mayUpdate||$personalLine){http_response_code(403);return;}
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $group=$r->query('marketSync');
            $today=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
            if(!is_string($group)||!in_array($group,\App\Services\MarketRefresh::GROUPS,true)){http_response_code(400);return;}
            if($group==='origenes'&&$r->query('previous')==='1'){
                if($year===(int)substr($today,0,4)){
                    $date=new \DateTimeImmutable($today);
                    $prev=$date->modify('first day of this month')->modify('-1 year');
                    $today=$prev->format('Y-m-').min($date->format('d'),$prev->format('t'));
                }
                --$year;
            }
            $scope=hash('sha256',serialize([$area,$actor,$auth['cargo']??'', $year,$m,$today]));
            $saved=$_SESSION['marketSync'][$scope][$group]??[];
            if($group==='red'&&!empty($saved['report']['failed']))$saved=[];
            if($group==='negocios'&&!isset($saved['report']['items']['negocios']['arriendo']['detail']['received']))$saved=[];
            if($group==='fachadas'&&!isset($saved['report']['items']['fachadas']['date']))$saved=[];
            if($group==='mapa'&&!isset($saved['report']['items']['mapa']['rows'][0][2]))$saved=[];
            if($r->query('force')!=='1'&&($saved['until']??0)>time()){
                echo json_encode($saved['report']);return;
            }
            ReportReadSteps::begin($area,true);
            try{
                $report=\App\Services\MarketRefresh::load($group,$year,$m,$today,\App\Services\MarketPortals::canInspect($auth));
            }catch(\Throwable $e){$report=['failed'=>[$group],'items'=>[]];}
            ReportReadSteps::finish();
            $report['time']=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
            $_SESSION['marketSync'][$scope][$group]=['until'=>time()+900,'report'=>$report];
            $_SESSION['marketSync']=array_slice($_SESSION['marketSync'],-3,null,true);
            echo json_encode($report,JSON_INVALID_UTF8_SUBSTITUTE);return;
        }
        if($view==='markets'&&$r->method()==='GET'&&$r->query('listingReview')==='1'){
            ReportReadSteps::begin($area);
            header('Cache-Control: private, no-store');
            try{$ranking=\App\Services\MarketListingReview::load($year,$m);}
            catch(\Throwable){$ranking=null;}
            ReportReadSteps::finish();
            require __DIR__.'/../Views/finanzas/partials/mercados_consultados.php';
            return;
        }
        if($personalLine)$team=[$id=>$team[$id]];
        $selectedAdvisor=$id;
        if(in_array($view,['markets','marketing'],true))$id=0;
        $weeks=AdvisorWeekly::weeks($year);
        $weekKey=(string)$r->query('week','');
        if(!isset($weeks[$weekKey])||($m&&(int)substr($weekKey,5,2)!==$m&&(int)substr($weeks[$weekKey],5,2)!==$m))$weekKey='';
        if($view==='weekly'){
            $today=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
            $allWeeks=$weekKey==='';
            $from=$weekKey?:sprintf('%04d-%02d-01',$year,$m?:1);
            $until=$weeks[$weekKey]??($m?date('Y-m-t',strtotime($from)):"$year-12-31");
            if(!$allWeeks&&$r->query('periodo')===null&&$r->query('month')===null)$m=(int)substr($from,5,2);
        }
        $context=['year'=>$year,'advisor'=>$id,'periodo'=>$m];
        if($weekKey)$context['week']=$weekKey;
        $csrf=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
        if($view==='month'&&!$supervision&&$r->query('qualityInfo')==='1'&&$r->query('kpiInfo')==='1'){
            header('Cache-Control: private, no-store');
            $editQuality=$manager&&$actor>0&&$year===2027;
            if($r->method()==='GET'&&$r->query('budgetQuality')==='1'){
                header('Content-Type: application/json; charset=utf-8');
                ReportReadSteps::begin($area,true);
                try{
                    $kpi47=\App\Services\MarketBalance47::demand($year,$m,StrategicObjectivesService::closedMonth($year),$sales,$id);
                }catch(\Throwable){$kpi47=null;}
                ReportReadSteps::finish();
                echo json_encode($kpi47);
                return;
            }
            $qualityKpi=true;
            $qualityNotice=$r->query('qualityNotice','');
            $save=$r->method()==='POST';
            if($save&&(!$editQuality||!hash_equals($csrf,(string)$r->post('csrf',''))||$line!==$r->post('qualityLine'))){
                http_response_code(403);return;
            }
            try{
                $qualityBoard=new \App\Repositories\PromotionBoard($db,$area);
                if($save){
                    $qualityBoard->advisorQualityGoals($line,(array)$r->post('qualityGoals'),(int)$r->post('qualityVersion',-1),$actor);
                    $qualityNotice='saved';
                }else $qualityRecord=$qualityBoard->read()['advisorQuality'][2027][$line]??[];
            }catch(\Throwable){$qualityNotice='failed';}
            if($save){
                header('Location: '.$url.'?'.http_build_query(['view'=>'month','year'=>2027,'month'=>$m,'line'=>$line,'advisor'=>$id,'qualityInfo'=>1,'kpiInfo'=>1,'qualityNotice'=>$qualityNotice]).'#kpi-calidad',true,303);
                return;
            }
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
            return;
        }
        if($view==='month'&&!$supervision&&$r->method()==='GET'&&$r->query('qualityInfo')==='1'){
            header('Cache-Control: private, no-store');
            ReportReadSteps::begin($area);
            try{$listingQuality=\App\Services\AdvisorListingQuality::load($year,$m,$id,$line);}
            catch(\Throwable){$listingQuality=['notice'=>'Consulta de calidad pendiente. Vuelva a consultar el corte.'];}
            finally{ReportReadSteps::finish();}
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
            return;
        }
        if($view==='markets'&&$mayUpdate&&!$personalLine){
            $saveTerritory=$r->method()==='POST'&&$r->post('saveTerritory')==='1';
            $saveRotation=$saveTerritory||$r->method()==='POST'&&$r->post('saveRotation')==='1';
            $saveValue=$r->method()==='POST'&&$r->post('saveValue314')==='1';
            $saveMix=$r->method()==='POST'&&$r->post('saveMix31')==='1';
            $mixYear=\App\Services\InventoryMix::YEAR;
            if(($saveRotation||$saveMix||$saveValue)&&(!$manager||!$actor||$r->query('focus')!=='inventory'||!hash_equals($csrf,(string)$r->post('csrf','')))){
                http_response_code(403);return;
            }
            if($saveRotation||$saveValue||$saveMix||($r->method()==='GET'&&in_array($r->query('focus',''),['','inventory','review'],true))){
                $mixRecords=null;
                $mixNotice=$r->query('mixNotice','');
                $valueNotice=$r->query('valueNotice','');
                $rotationNotice=$r->query('rotationNotice','');
                $status163=$r->query('status163','');
                try{
                    $mixRepo=new \App\Repositories\PromotionBoard($db,$area);
                    if($saveTerritory){
                        $mixRepo->saveTerritory(max(2027,$year),$line,(array)$r->post('territory'),$actor,(int)$r->post('territoryVersion',-1));
                        $rotationNotice='territory';
                    }elseif($saveRotation){
                        $mixRepo->rotationGoals($line,(array)$r->post('rotation317'),$actor,(int)$r->post('rotationVersion',-1));
                        $rotationNotice='saved';
                    }elseif($saveValue){
                        $mixRepo->inventoryValue($line,(array)$r->post('value314'),$actor,(int)$r->post('version314',-1));
                        $valueNotice='saved';
                    }elseif($saveMix){
                        $mixRepo->inventoryMix($line,(array)$r->post('mix31'),$actor,(int)$r->post('version31',-1));
                        $mixNotice='saved';
                    }else{
                        $board31=$mixRepo->read();
                        foreach(['arriendo','venta'] as $ln42)$rates42[$ln42]=$mixRepo::territoryRates($board31,max(2027,$year),$ln42);
                        $rotationRecords=$board31['rotation317'][2027]??[];
                        $mixRecords=$board31['mix31'][$mixYear]??[];
                        $valueRecords=$board31['value314'][\App\Services\InventoryValue::YEAR]??[];
                        $qualityRecords=$board31['goals313'][max(2027,$year)]??[];
                        unset($board31);
                    }
                }catch(\Throwable){$mixNotice=($saveMix||$saveValue)?'failed':'unavailable';$rotationNotice=$valueNotice='failed';}
                if($saveRotation||$saveValue||$saveMix){
                    if($r->query('central163')==='1'){
                        $status163=$saveRotation?$rotationNotice:($saveValue?$valueNotice:$mixNotice);
                        header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'review','panel16'=>1,'line'=>$line,'year'=>$year,'month'=>$m,'status163'=>$status163]).'#objetivos163',true,303);
                        return;
                    }
                    header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'inventory','line'=>$line,'year'=>$year,'month'=>$m,'tab31'=>7,'goalTab'=>7,($saveRotation?'rotationNotice':($saveValue?'valueNotice':'mixNotice'))=>($saveRotation?($rotationNotice??'failed'):($saveValue?$valueNotice:$mixNotice))]).'#inventario',true,303);
                    return;
                }
            }
        }
        $priorityNotice=$r->query('priorityNotice','');
        $show18=$view==='markets'&&$mayUpdate&&!$personalLine&&$r->query('focus')==='review'&&$r->query('config18')==='1'&&$year>=2027;
        if($show18&&$r->method()==='POST'&&$r->post('block18')!==null){
            if(!$manager||!$actor||!hash_equals($csrf,(string)$r->post('csrf',''))){http_response_code(403);return;}
            $block=(string)$r->post('block18');
            if(!in_array($block,['alerts','weekly','lights','approve','edit'],true)){http_response_code(422);return;}
            try{
                $repo18=new \App\Repositories\PromotionBoard($db,$area);
                $input18=(array)$r->post('fields18',[]);
                if($block==='edit')\App\Services\GoalEditor18::save($repo18,$year,$line,$m,$actor,$input18);
                elseif($block==='approve')$repo18->approve18($year,$line,$m,$actor,(string)$r->post('stamp18',''));
                elseif($block==='weekly')$repo18->priorities47($line,$input18,$actor);
                elseif($block==='alerts')$repo18->configure($input18,$actor,(string)$r->post('stamp18',''));
                else $repo18->lights18($year,$line,$input18,$actor);
                $result18='saved';
            }catch(\Throwable){$result18='failed';}
            header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'review','panel16'=>1,'config18'=>1,'year'=>$year,'month'=>$m,'line'=>$line,'status18'=>$result18,'block18'=>$block]).'#config18',true,303);
            return;
        }
        if($r->method()==='POST'&&$r->post('savePriorities')==='1'){
            if($view!=='markets'||$r->query('focus')!=='review'||!$manager||!$mayUpdate||$personalLine||!$actor||$year!==2027||!hash_equals($csrf,(string)$r->post('csrf',''))){
                http_response_code(403);return;
            }
            try{
                (new \App\Repositories\PromotionBoard($db,$area))->priorityGoals($year,$line,(array)$r->post('priorities'),$actor,(int)$r->post('priorityVersion',-1));
                $priorityNotice='saved';
            }catch(\Throwable){$priorityNotice='failed';}
            header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'review','year'=>$year,'month'=>$m,'line'=>$line,'scope'=>$line,'priorityNotice'=>$priorityNotice]).'#kpi314',true,303);
            return;
        }
        if($r->method()==='POST'&&$r->post('save454')==='1'){
            if($view!=='markets'||$r->query('focus')!=='review'||!$manager||!$mayUpdate||$personalLine||!$actor||$year<2027||$r->post('operation454')!==$line||!hash_equals($csrf,(string)$r->post('csrf',''))){
                http_response_code(403);return;
            }
            try{
                (new \App\Repositories\PromotionBoard($db,$area))->socialGoals($year,$line,(array)$r->post('goals454'),$actor,(int)$r->post('version454',-1));
                $status454='saved';
            }catch(\Throwable){$status454='failed';}
            header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'review','year'=>$year,'month'=>$m,'line'=>$line,'scope'=>$line,'panel16'=>1,'status454'=>$status454]).'#kpi454',true,303);
            return;
        }
        $status454=$r->query('status454','');
        if($r->method()==='POST'&&$r->post('save313')==='1'){
            if($view!=='markets'||$r->query('focus')!=='review'||!$manager||!$mayUpdate||$personalLine||!$actor||$year<2027||!hash_equals($csrf,(string)$r->post('csrf',''))){
                http_response_code(403);return;
            }
            try{
                (new \App\Repositories\PromotionBoard($db,$area))->availabilityGoals($year,$line,(array)$r->post('goals313'),$actor,(int)$r->post('version313',-1));
                $status313='saved';
            }catch(\Throwable){$status313='failed';}
            header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'review','year'=>$year,'month'=>$m,'line'=>$line,'scope'=>$line,'status313'=>$status313]).'#kpi313',true,303);
            return;
        }
        $status313=$r->query('status313','');
        if($r->method()==='POST'&&$r->post('saveBenefit')==='1'){
            header('Cache-Control: no-store');
            header('Content-Type: application/json; charset=utf-8');
            if($view!=='markets'||$r->query('focus')!=='demand'||!$mayUpdate||$personalLine||!$actor||!hash_equals($csrf,(string)$r->post('csrf',''))){
                http_response_code(403);return;
            }
            try{
                $board=new \App\Repositories\PromotionBoard($db,$area);
                echo json_encode(['rows'=>$board->saveBenefit((array)$r->post('benefit'),$actor)],JSON_THROW_ON_ERROR);
            }catch(\InvalidArgumentException $e){
                http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);
            }catch(\Throwable){http_response_code(500);}
            return;
        }
        if($view==='markets'&&in_array($r->query('focus'),['review','demand'],true)&&$mayUpdate&&!$personalLine){
            $pilotYear=max(\App\Services\MarketPilot::YEAR,$year);
            $pilotStatus=$r->query('pilotStatus');
            $pilotGoals=\App\Services\MarketPilot::goals($line);
            $pilotVersion=0;
            $savePilot=$r->method()==='POST'&&$r->post('pilot24')!==null;
            if($savePilot&&(!$manager||!$actor||$year!==$pilotYear||$r->query('focus')!=='review'||!hash_equals($csrf,(string)$r->post('csrf','')))){
                http_response_code(403);return;
            }
            try{
                $pilotRepo=new \App\Repositories\PromotionBoard($db,$area);
                if($savePilot){
                    $pilotRepo->pilotGoals($year,$line,(array)$r->post('pilot24'),$actor,(int)$r->post('pilotVersion',-1));
                    $pilotStatus='saved';
                }else{
                    $pilotBoard=$pilotRepo->read();
                    $benefitRows=$pilotBoard['benefits']??[];
                    $pilotRecord=$pilotBoard['pilot24'][$pilotYear][$line]??[];
                    $pilotGoals=($pilotRecord['values']??[])+$pilotGoals;
                    $pilotVersion=$pilotRecord['version']??0;
                }
            }catch(\Throwable){$pilotStatus=$savePilot?'failed':'unavailable';}
            if($savePilot){
                header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'review','year'=>$year,'month'=>$m,'line'=>$line,'pilotStatus'=>$pilotStatus]).'#pilot24',true,303);
                return;
            }
        }
        if($view==='markets'&&$mayUpdate&&!$personalLine&&$r->method()==='GET'){
            $planYear454=max(2027,$year);
            try{
                $saved454=($pilotBoard??(new \App\Repositories\PromotionBoard($db,$area))->read())['social454'][$planYear454]??[];
                foreach(['arriendo','venta'] as $op454){
                    $plan454[$op454]=[
                        'year'=>$planYear454,
                        'version'=>$saved454[$op454]['version']??0,
                        'business'=>$saved454[$op454]['business']??\App\Services\SocialGoals454::business($planYear454),
                        'values'=>$saved454[$op454]['values']??\App\Services\SocialGoals454::values($planYear454,$op454)
                    ];
                }
            }catch(\Throwable){$plan454=null;}
        }
        if($r->method()==='POST'&&$r->post('publicationTickets')!==null){
            if($view!=='markets'||!$manager||!$mayUpdate||!hash_equals($csrf,(string)$r->post('csrf',''))){
                http_response_code(403);return;
            }
            header('Cache-Control: private, no-store');
            try{
                $selection=\App\Services\OwnerPublicationAudit::parse((string)$r->post('publicationTickets'));
                $audit=\App\Services\OwnerPublicationAudit::load($year,$selection);
            }catch(\InvalidArgumentException|\RuntimeException $ex){
                $auditError=$ex->getMessage();
            }catch(\Throwable){
                $auditError='No fue posible comprobar el formato de las publicaciones.';
            }
            require dirname(__DIR__).'/Views/finanzas/partials/mercados_cruce.php';
            return;
        }
        $error=$message='';
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build(2026,12,$area,0,'','informe_anio','','','','niif',$area,2027);
        foreach($sidebarSections as $sectionKey=>$section){
            foreach($section['entries'] as $index=>$item){
                if(!str_starts_with($item['href']??'',self::PATH.'?'))continue;
                $sidebarSections[$sectionKey]['entries'][$index]['href'].='&'.http_build_query($context);
            }
        }
        $requests=[];
        $requestError='';
        $teamTiming=$requested==='month'&&!$sales&&!$id&&$r->method()==='GET'&&$r->query('timing')==='1';
        if($teamTiming){
            if(!$mayUpdate||$personalLine){http_response_code(403);return;}
            header('Cache-Control: private, no-store');
            $cut=StrategicObjectivesService::closedMonth($year);
            $search=[];
            if($cut&&$m<=$cut){
                ReportReadSteps::begin($area);
                try{$search=\App\Services\MarketDemandProfile::load($year,$m?:1,$m?:$cut,false,false,true)['search']??[];}
                catch(\Throwable){error_log('Comparativo de tiempos pendiente');}
                ReportReadSteps::finish();
            }
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
            return;
        }
        if($view==='markets'&&$r->query('focus')==='promotion'){
            if(!$mayUpdate||$personalLine){http_response_code(403);return;}
            header('Cache-Control: private, no-store');
            $today=(new \DateTimeImmutable('today',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
            $live=$today>='2027-01-01';
            $preview=!$live&&$r->query('preview')==='1';
            $back='?'.http_build_query(['view'=>'markets','year'=>$year,'month'=>$m,'line'=>$line]);
            $self=$back.'&focus=promotion';
            if($r->query('section')==='reports'){
                if(!$actor||$r->method()!=='POST'||!hash_equals($csrf,(string)$r->post('csrf',''))){
                    http_response_code(403);return;
                }
                header('Content-Type: application/json; charset=UTF-8');
                try{
                    $ownerBoard=new \App\Repositories\PromotionBoard($db,$area);
                    $ownerData=$ownerBoard->read();
                    $rules=$ownerData['rules'];
                    if($r->post('action')==='batch'){
                        if(!$manager){http_response_code(403);return;}
                        $batch=json_decode((string)$r->post('batch'),true,12);
                        if(($batch['day']??null)!==$today||!is_array($batch['rows']??null))
                            throw new \InvalidArgumentException('Verifica la fecha del corte y las filas del Dashboard.');
                        if(($batch['kind']??'')==='history')$ownerBoard->addHistory($batch['rows'],$today,$actor);
                        else $ownerBoard->importListings($batch['rows'],$today,$actor);
                        echo json_encode(['count'=>count($batch['rows'])]);return;
                    }
                    if($r->post('action')==='list'){
                        try{$catalog=\App\Services\OwnerReport::listings($today,$rules);}
                        catch(\Throwable){$catalog=['offline'=>true,'rows'=>[],'pending'=>null];}
                        echo json_encode(\App\Services\OwnerReport::combine($catalog,$ownerData['ownerBatch']??[]),JSON_THROW_ON_ERROR);
                        return;
                    }
                    $downloadReport=$r->post('action')==='download';
                    if(!$downloadReport&&$r->post('action')!=='pdf'){http_response_code(400);return;}
                    if($downloadReport&&$r->post('day')!==$today){http_response_code(409);echo json_encode(['error'=>'Actualiza el informe para el nuevo día.']);return;}
                    $record=\App\Services\OwnerReport::validate((array)$r->post('report'),$today,$rules['notice']);
                    $pdf=\App\Services\OwnerReportPdf::render($record);
                    header('Content-Type: application/pdf');
                    header('X-Content-Type-Options: nosniff');
                    header('Content-Disposition: '.($downloadReport?'attachment':'inline').'; filename="SKC-Promocion-'.$record['code'].'-'.$today.'.pdf"');
                    echo $pdf;
                }catch(\InvalidArgumentException $e){
                    http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);
                }catch(\Throwable){
                    http_response_code(503);echo json_encode(['error'=>'No se pudo completar la consulta. Vuelve a intentarlo.']);
                }
                return;
            }
            $boardData=['rules'=>\App\Services\PromotionWatch::rules(),'cases'=>[],'day'=>''];
            try{
                $control=new \App\Repositories\PromotionBoard($db,$area);
                $boardData=$control->read();
                if($r->method()==='POST'){
                    if(!$actor||!hash_equals($csrf,(string)$r->post('csrf',''))){http_response_code(403);return;}
                    if($r->post('rules')!==null){
                        if(!$manager){http_response_code(403);return;}
                        $control->configure((array)$r->post('rules'),$actor);
                    }elseif($live){
                        $control->log((string)$r->post('key'),(int)$r->post('version'),(string)$r->post('status'),trim((string)$r->post('proof')),$actor,$today,$r->post('confirm322')==='1');
                    }else{http_response_code(400);return;}
                    header('Location: '.$url.$self.'&saved=1',true,303);return;
                }
                if($live||$preview){
                    ReportReadSteps::begin($area);
                    try{
                        if($preview)$boardData=\App\Repositories\PromotionBoard::merge($boardData,\App\Services\PromotionWatch::scan($today,$boardData['rules']),$today);
                        else $boardData=$control->run($today,$r->query('refresh')==='1');
                    }finally{ReportReadSteps::finish();}
                }
            }catch(\InvalidArgumentException $e){$error=$e->getMessage();}
            catch(\Throwable $e){$error='No se completó la actualización. Se conserva el último corte disponible.';if($manager)$error.=' Referencia de soporte '.basename($e->getFile(),'.php').'-'.$e->getLine().' '.get_class($e).'.';error_log('Control de promoción '.get_class($e).' '.$e->getLine());}
            require dirname(__DIR__).'/Views/finanzas/partials/mercados_promocion.php';
            return;
        }
        $growthOnly=$view==='markets'&&$r->method()==='GET'&&in_array($r->query('focus'),['growth','review'],true)&&$r->query('portalPdf')===null;
        $inventoryOnly=$view==='markets'&&$r->method()==='GET'&&$r->query('focus')==='inventory'&&$r->query('portalPdf')===null;
        $canCampaign234=$view==='markets'&&$r->query('focus')==='demand'&&$manager&&$mayUpdate&&!$personalLine&&$actor>0&&\App\Services\MarketRecurring::allowed($auth);
        $scope234=implode('/',[$area,$actor,$line,$year,$m]);
        if($r->method()==='POST'&&$r->post('op234')!==null){
            if(!$canCampaign234||!hash_equals($csrf,(string)$r->post('csrf',''))||$r->post('line234')!==$line){
                http_response_code(403);return;
            }
            $op234=$r->post('op234');
            try{
                $selected234=\App\Services\Recovery234::selection((string)$r->post('selected234'));
                $source234=[];$create234=null;
                if($op234==='transfer'){
                    $snap=$_SESSION['source234'][$r->post('snapshot234')]??[];
                    if(($snap['scope']??null)!==$scope234||$snap['expires']<time())throw new \DomainException();
                    $source234=json_decode(gzuncompress($snap['rows']),true,16,JSON_THROW_ON_ERROR);
                }elseif($op234==='campaign'){
                    $due234=(string)$r->post('due234');
                    $owner234=trim((string)$r->post('owner234'));
                    $name234=trim((string)$r->post('name234'));
                    if(!$name234||mb_strlen($name234)>120||!in_array((int)substr($due234,0,4),$marketYears,true))throw new \InvalidArgumentException();
                    $tasks234=new \App\Repositories\MarketCommitments($db,$area);
                    $create234=static function($n)use($tasks234,$db,$owner234,$due234,$actor,$sales,$name234){
                        $period=(int)str_replace('-','',substr($due234,0,7));
                        $action='[2.3 · '.($sales?'Ventas':'Arriendos').' · '.substr($due234,0,7).'] 2.3.4.4 Recuperación · '.$name234.' · '.$n.' caso(s). Verificar vigencia, permisos y cierres en Comercial antes del contacto.';
                        $tasks234->save(['owner'=>$owner234,'due'=>$due234,'action'=>$action],$period,0,$actor,true);
                        return (int)$db->insert_id;
                    };
                }
                $count234=$pilotRepo->recovery234($line,$op234,$selected234,$source234,$actor,$year.($m?sprintf('-%02d',$m):''),$create234);
                $msg234=match($op234){
                    'transfer'=>"Agregados al borrador · $count234. Ya incluidos · ".(count($selected234)-$count234).'.',
                    'remove'=>"Retirados del borrador · $count234.",
                    'campaign'=>"Campaña registrada con $count234 caso(s) y una tarea en Plan y seguimiento."
                };
            }catch(\Throwable){
                $msg234='No se guardó el cambio. Actualice el listado y verifique la selección, el responsable y la fecha.';
            }
            $_SESSION['notice234'][$line]=$msg234;
            header('Location: '.$url.'?'.http_build_query(['view'=>'markets','focus'=>'demand','trend'=>1,'actions'=>'recovery','year'=>$year,'month'=>$m,'line'=>$line]).'#acciones-mercadeo',true,303);
            return;
        }
        $taskOrigins=['1.1','1.2','1.3','1.4','1.5','1.6','1.7','2.1','2.2','2.3','2.4','3.1','3.2','3.3','3.4','4','5','Publicidad','Acciones','Plan'];
        if($view==='markets'&&$r->method()==='POST'&&$r->post('marketTask')!==null){
            if(!$manager||!$mayUpdate||!$actor||!hash_equals($csrf,(string)$r->post('csrf',''))){http_response_code(403);return;}
            $task=(array)$r->post('marketTask');
            $due=(string)($task['due']??'');
            $action=trim((string)($task['action']??''));
            $taskOrigin=in_array($task['origin']??'', $taskOrigins,true)?$task['origin']:'2.1';
            $prefix='['.$taskOrigin.' · '.($sales?'Ventas':'Arriendos').' · '.$year.($m?sprintf('-%02d',$m):'').'] ';
            $period=(int)str_replace('-','',substr($due,0,7));
            $target=['view'=>'markets','focus'=>'demand','year'=>$year,'month'=>$m,'line'=>$line];
            try{
                if(!$action||!in_array(intdiv($period,100),$marketYears,true))throw new \InvalidArgumentException();
                $board=new \App\Repositories\MarketCommitments($db,$area);
                $target['task']='saved';
                foreach($board->rows(intdiv($period,100),0) as $existing){
                    if($existing['accion']===$prefix.$action && $existing['estado']!=='Cumplido')$target['task']='existing';
                }
                if($target['task']==='saved'){
                    $board->save(['action'=>$prefix.$action,'owner'=>(string)($task['owner']??''),'due'=>$due],$period,0,$actor,$manager);
                    $_SESSION['advisor_review_csrf']=bin2hex(random_bytes(32));
                }
            }catch(\Throwable){$target['task']='error';}
            if($taskOrigin==='1.2'&&empty($task['review'])){
                $target['focus']='growth';
                header('Location: '.$url.'?'.http_build_query($target).'#origen-metas',true,303);
                return;
            }
            if(!empty($task['review'])){$target['trend']=1;if($target['task']!=='error'){$target['year']=intdiv($period,100);$target['month']=$period%100;}}
            header('Location: '.$url.'?'.http_build_query($target).'#acciones-mercadeo',true,303);
            return;
        }
        $demandOnly=$view==='markets'&&$r->method()==='GET'&&$r->query('focus')==='demand'&&$r->query('portalPdf')===null;
        $legacyPortal=$r->query('focus')==='portal-history';
        $relationships=$r->query('focus')==='relaciones'||($r->query('focus')==='portals'&&$r->query('portalTab')==='red');
        $portalOnly=$view==='markets'&&$r->method()==='GET'&&($relationships||$r->query('focus')==='portals')&&$r->query('portalPdf')===null;
        if($portalOnly){
            if(!$mayUpdate||$personalLine){http_response_code(403);return;}
            header('Cache-Control: private, no-store');
            $portalTab=$relationships?'red':$r->query('portalTab','origen');
            if(!is_string($portalTab)||!isset(\App\Services\MarketPortals::TABS[$portalTab])){http_response_code(400);return;}
            $portalCursor=max(0,(int)$r->query('cursor',0));
            $portalErrors=$r->query('errors')==='1';
            if($relationships){
                try{$benefitRows=(new \App\Repositories\PromotionBoard($db,$area))->read()['benefits']??[];}
                catch(\Throwable){unset($benefitRows);}
            }
            if($portalTab==='evaluacion'){
                try{
                    $portalLimits[2027]=\App\Services\DiscardGoals::FINAL_RATE[$line];
                    $discardRecords=(new \App\Repositories\PromotionBoard($db,$area))->read()['discardGoal']??[];
                    foreach($discardRecords as $goalYear=>$byLine){
                        foreach($byLine[$line]??[] as $mediaId=>$record)$portalLimits[$goalYear][$mediaId]=(float)$record['rate'];
                    }
                }catch(\Throwable){$portalLimits=null;}
            }
            if($portalTab==='fachadas')ReportReadSteps::begin($area,false,!$m);
            $portalReport=\App\Services\MarketPortals::allowed($portalTab,\App\Services\MarketPortals::canInspect($auth))
                ?\App\Services\MarketPortals::load($portalTab,$year,$m,$sales,$portalCursor,$portalErrors)
                :['message'=>'El diagnóstico operativo está reservado a Gerencia, Mercadeo y Supervisión.'];
            if($portalTab==='fachadas')ReportReadSteps::finish();
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
            return;
        }
        if($demandOnly){
            if($r->query('current224')==='1'){
                header('Cache-Control: private, no-store');
                header('Content-Type: application/json; charset=utf-8');
                $now224=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
                if(!$mayUpdate||$personalLine||!\App\Services\MarketRecurring::allowed($auth)||$r->method()!=='GET'){
                    http_response_code(403);echo '{}';return;
                }
                if($year!==(int)$now224->format('Y')||$m){http_response_code(400);echo '{}';return;}
                ReportReadSteps::begin($area,true);
                try{
                    $current=\App\Services\MarketDemandProfile::load($year,1,(int)$now224->format('n'),$sales,summaryOnly:true,recurring:true);
                }catch(\Throwable){$current=[];}
                ReportReadSteps::finish();
                if(!isset($current['recurring'],$current['search']['behavior']['people'])){http_response_code(503);echo '{}';return;}
                echo json_encode(['date'=>$now224->format('d/m/Y'),'rows'=>$current['recurring'],
                    'totals'=>array_intersect_key($current['search']['behavior'],array_flip(['people','repeated','identified'])),
                    'count'=>$current['search']['count']],JSON_INVALID_UTF8_SUBSTITUTE);
                return;
            }
            if($r->query('summary21')==='1'){
                header('Cache-Control: private, no-store');
                header('Content-Type: application/json; charset=utf-8');
                if($personalLine||!$mayUpdate){http_response_code(403);return;}
                $today21=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
                $yr21=(int)$r->query('historyYear',0);
                $from21=(int)$r->query('from21',0);
                $to21=(int)$r->query('to21',0);
                if($yr21<1900||$yr21*100+$to21>(int)$today21->format('Ym')||$from21<1||$to21<$from21||$to21>12){
                    http_response_code(400);return;
                }
                ReportReadSteps::begin($area,true);
                $summary21=null;
                try{
                    $loaded21=\App\Services\MarketDemandProfile::load($yr21,$from21,$to21,$sales,false,false,true);
                    $summary21=\App\Services\MarketDemandProfile::indicators($loaded21['search']??null);
                }catch(\Throwable){error_log('Resumen histórico de demanda pendiente');}
                ReportReadSteps::finish();
                $reply21=['summary'=>$summary21,'quality'=>$loaded21['search']['quality21']??null];
                if($summary21 && $r->query('pivot21')==='1'){
                    $reply21['crosses']=$loaded21['search']['crosses'];
                    $reply21['districts']=array_map(static fn($d)=>[\App\Services\DistrictCoverage::key($d['name']),$d['name']],array_values($loaded21['search']['districts']));
                }
                echo json_encode($reply21);
                return;
            }
            if($r->query('trend')==='1')$previousTrend=[];
            $taskStatus=$r->query('task');
            $actionRows=[];
            try{
                $board=new \App\Repositories\MarketCommitments($db,$area);
                foreach($board->rows($year,$m) as $entry){
                    foreach($taskOrigins as $origin)if(str_starts_with($entry['accion'],'['.$origin.' · '.($sales?'Ventas':'Arriendos').' · '))$actionRows[]=$entry;
                }
            }catch(\Throwable){$taskStatus='unavailable';}
            $cut=StrategicObjectivesService::closedMonth($year);
            $profile=[];
            header('Cache-Control: private, no-store');
            $canRoutes241=$mayUpdate&&!$personalLine&&\App\Services\MarketPortals::allowed('fachadas',\App\Services\MarketPortals::canInspect($auth));
            $withRoutes241=$canRoutes241&&$r->query('routes241')==='1';
            $annual22=$cut&&!$m&&!$withRoutes241&&isset($previousTrend)&&$r->method()==='GET';
            $key22=ReportReadSteps::annualKey([234,$area,$year,$cut,$line,$sales,$mayUpdate,$personalLine,$manager]);
            $recent22=$annual22?ReportReadSteps::annualRead($key22,$r->query('consulta')!==null):null;
            if($recent22){
                [$profile,$previousTrend,$previousBehavior,$trendDeals,$readAt22]=$recent22;
            }elseif($cut && $m<=$cut){
                ReportReadSteps::begin($area,false,!$m&&($withRoutes241||$r->query('trend')==='1'));
                $paired22=$annual22&&!$sales?new \App\Services\DemandYearPages($year):null;
                try{$profile=\App\Services\MarketDemandProfile::load($year,$m?:1,$m?:$cut,$sales,false,$r->query('trend')==='1',false,
                    $mayUpdate&&!$personalLine&&\App\Services\MarketRecurring::allowed($auth),partialReview:$mayUpdate&&!$personalLine&&$manager,paired:$paired22);}
                catch(\Throwable){error_log('Caracterización de demanda pendiente');}
                if($r->query('trend')==='1' && !empty($profile['search']['count'])){
                    try{$trendDeals=\App\Services\MarketDemandTrend::deals($year,$sales);}
                    catch(\Throwable){$trendDeals=[];}
                    try{
                        $prior=\App\Services\MarketDemandProfile::load($year-1,$m?:1,$m?:$cut,$sales,true,byDistrict:true,paired:$paired22);
                        $previousBehavior=$prior['search']['behavior']??[];
                        $previousTrend=\App\Services\MarketDemandTrend::summarize($prior['search']??[],$year-1,$m?:1,$m?:$cut);
                    }catch(\Throwable){error_log('Comparación interanual de demanda pendiente');}
                }
                unset($prior);
                if($withRoutes241&&!empty($profile['potential'])){
                    try{
                        $date241=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
                        $y241=(int)substr($date241,0,4);
                        $ads241=\App\Services\AdvisorReview::readSeries(\App\Services\MarketRefresh::queries('fachadas',$y241,0,$date241,true))['fachadas']['data']??[];
                        $report241=\App\Services\FacadeReport::build($y241,0,$sales,$date241,$cut,$ads241,null);
                        if($report241['live']&&!$report241['unknown']){
                            $routes241=[];
                            foreach($report241['rows'] as $row241){
                                if(preg_match('/^R\d+$/',$row241['route']))
                                    $routes241[]=[$row241['name'],$row241['route'],$row241['ads']];
                            }
                        }
                        unset($ads241,$report241);
                    }catch(\Throwable){error_log('Cruce de rutas pendiente');}
                }
                ReportReadSteps::finish();
                if($annual22&&!empty($profile['search']['coverage'])&&!empty($previousTrend['series'])&&!empty($trendDeals)){
                    ReportReadSteps::annualSave($key22,[$profile,$previousTrend,$previousBehavior??[],$trendDeals,time()]);
                }
            }
            if($canCampaign234&&isset($pilotBoard)&&session_status()===PHP_SESSION_ACTIVE){
                $campaign234=$pilotBoard['campaign234'][$line]??[];
                if(!empty($campaign234['campaigns'])){
                    try{$campaignTasks234=$board->recoveryTasks($line);}
                    catch(\Throwable){$campaignTasks234=[];}
                }
                $notice234=$_SESSION['notice234'][$line]??'';
                unset($_SESSION['notice234'][$line]);
                $map234=\App\Services\Recovery234::snapshot($profile['search']['unmet']['review232']??[]);
                if($map234&&count($map234)===array_sum($profile['search']['unmet']['months']['pendiente']??[])){
                    $snapshot234=bin2hex(random_bytes(16));
                    $_SESSION['source234']=array_slice($_SESSION['source234']??[],-5,null,true);
                    $_SESSION['source234'][$snapshot234]=['scope'=>$scope234,'expires'=>time()+3600,
                        'rows'=>gzcompress(json_encode($map234,JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR),1)];
                }
            }
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
            return;
        }
        if($inventoryOnly&&$r->query('compare318')==='1'){
            header('Cache-Control: private, no-store');
            header('Content-Type: application/json; charset=utf-8');
            $territory=$r->query('territory42')==='1';
            $base=$territory?$year:2026;
            $last=StrategicObjectivesService::closedMonth($base);
            if($territory&&$m>0)$last=min($last,$m);
            $fullPrior=$territory||($r->query('prior41')==='1'&&$line==='arriendo');
            $response=['through'=>$last,'years'=>[]];
            $queries=[];
            $auditSales=$territory&&$line==='venta';
            if($last)foreach($auditSales&&$last===12?[$base]:[$base-1,$base] as $y){
                $queries['year'.$y]=['route'=>'reportes/negocios/cerrados','year'=>$y,'month_from'=>1,'month_to'=>$fullPrior&&$y===$base-1?12:$last,'incluir_negocios'=>1];
                if($auditSales){
                    $queries['year'.$y]['linea']='venta';
                    if($y===$base-1)$queries['year'.$y]['month_from']=$last+1;
                }
            }
            try{
                $seen42=[];
                foreach(Review::readSeries($queries) as $key=>$data){
                    $y=(int)substr($key,4);
                    if($auditSales){
                        $q=$queries[$key];
                        $part=\App\Services\SalesHistory322::territory($data,$y,$q['month_from'],$q['month_to'],$seen42,$manager);
                        if($part)$response['years'][$y]=$part;
                        continue;
                    }
                    foreach($data['lineas']??[] as $record){
                        if(strtolower($record['linea']??'')!==$line)continue;
                        if(isset($data['negocios']))$record['negocios']=array_filter($data['negocios'],static fn($d)=>strtolower($d['linea']??'')===$line);
                        $projection=\App\Services\MarketClosedDeals::project($record,$line==='venta',0,$y);
                        $endMonth=$fullPrior&&$y===$base-1?12:$last;
                        $response['years'][$y]=['complete'=>$projection['complete'],'through'=>$endMonth,'rows'=>array_values(array_filter($projection['rows'],static fn($d)=>$d[6]<=$endMonth))];
                    }
                }
            }catch(\Throwable){error_log('Comparativo de inventario pendiente');}
            echo json_encode($response,JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        if($inventoryOnly){
            $cut=StrategicObjectivesService::closedMonth($year);
            $marketData=[];
            header('Cache-Control: private, no-store');
            ReportReadSteps::begin($area);
            try{$marketData['market']=\App\Services\MarketInventory::load($year,$m,$cut,[],null,[],inventoryOnly:true);}
            catch(\Throwable){error_log('Inventario pendiente de consulta');}
            ReportReadSteps::finish();
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
            return;
        }
        if($growthOnly){
            if($r->query('focus')==='review'&&$r->query('returns14')==='1'){
                header('Cache-Control: private, no-store');
                header('Content-Type: application/json; charset=utf-8');
                ReportReadSteps::begin($area,true);
                try{$result14=\App\Services\Returns14::load($year,$r->query('history14')==='1'?(int)$r->query('month'):null);}
                catch(\Throwable $error){$result14=['error'=>'Historial incompleto. No se suman páginas parciales.'];}
                ReportReadSteps::finish();
                echo json_encode($result14,JSON_INVALID_UTF8_SUBSTITUTE);
                return;
            }
            $reviewOnly=$r->query('focus')==='review';
            $budgetScope=in_array($r->query('scope'),['arriendo','venta'],true)?$r->query('scope'):'total';
            $cut=StrategicObjectivesService::closedMonth($year);
            $marketData=[];
            header('Cache-Control: private, no-store');
            ReportReadSteps::begin($area);
            $programOnly=$reviewOnly&&$r->query('panel16')==='1';
            if($programOnly){
                ReportReadSteps::finish();
                require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
                return;
            }
            $scoreOnly=$reviewOnly&&$mayUpdate&&!$personalLine&&$r->query('panel15')==='1';
            if($scoreOnly){
                // La valoración necesita las metas mensuales del presupuesto solo desde 2027.
                if($year>=2027)try{$marketData['growth']=\App\Services\MarketGrowth::load($year,$m,0);}
                catch(\Throwable){error_log('Metas de valoración pendientes');}
                $promotionData=[];
                try{$promotionData=\App\Services\PromotionScore::load($year,$m,$cut,true);}
                catch(\Throwable){error_log('Valoración de Mercadeo pendiente');}
                ReportReadSteps::finish();
                require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
                return;
            }
            try{$marketData['growth']=\App\Services\MarketGrowth::load($year,$m,$reviewOnly?$cut:0);}
            catch(\Throwable){error_log('Objetivos de Mercadeo pendientes de conciliación');}
            $salesScenario=(array)$r->query('scenario',[]);
            if(!$reviewOnly||($year>=2027&&!empty($marketData['growth']['budgets'])))try{
                $salesTargets=\App\Services\MarketSalesTargets::load($year,$salesScenario,$marketData['growth']['budgets']??null);
            }catch(\Throwable){$salesTargets=null;error_log('Presupuesto de ventas pendiente de conciliación');}
            $model=$actualChannels=$modelHistory=$channelAds=[];
            $owners=[];
            $ownerActual=$promotionData=[];
            $marketToday=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
            try{
                $promotionData=$reviewOnly?\App\Services\PromotionScore::load($year,$m,$cut)
                    :Review::readSeries(['slots'=>['route'=>'reportes/portales/cupos','rol'=>'gerencia']]);
            }
            catch(\Throwable){error_log('Indicadores de Promoción pendientes');}
            if($reviewOnly){
                try{$company14=\App\Services\CompanyResults14::load($year,$m,$cut,$marketData['growth']??[]);}
                catch(\Throwable){error_log('Comparativo de empresa pendiente de conciliación');}
            }
            if($reviewOnly&&$cut&&$m<=$cut){
                if($year<2027){
                    try{
                        $actualChannels=\App\Services\MarketChannelPlan::traffic($marketData['growth']['trafficRows']??[],$year,$cut);
                    }catch(\Throwable){error_log('Resultados de canales no disponibles');}
                }
                try{$ownerActual=\App\Services\MarketOwners::actual($year,$m,$cut);}
                catch(\Throwable){error_log('Resultados de propietarios no disponibles');}
            }
            $nextChannelAds=[];
            try{
                $adPlans=new BudgetAccountAnalysisRepository($db);
                $channelAds=Review::ads($adPlans->latestByYear($area,$year)['51951505']??[]);
                if(!$channelAds){
                    $nextChannelAds=Review::ads($adPlans->latestByYear($area,$year+1)['51951505']??[]);
                }
            }catch(\Throwable){error_log('Presupuesto de publicidad pendiente');}
            if($year>=2027){
                try{
                    if($reviewOnly)$owners=\App\Services\MarketOwners::load($year,$ownerNotice);
                }catch(\Throwable){error_log('Oportunidades de propietarios pendientes de conciliación');}
                try{
                    [$model,$actualChannels]=\App\Services\MarketChannelPlan::load($year,$cut,$marketData['growth']['budgets']??[],$channelAds);
                }catch(\Throwable){error_log('Canales pendientes de conciliación');}
                try{
                    $modelHistory=\App\Repositories\MarketPlanHistory::read($db,$area,$year,$model);
                }catch(\Throwable){$historyFailed=true;}
            }
            ReportReadSteps::finish();
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
            return;
        }
        $pairPost=$r->method()==='POST'&&$r->post('pair')!==null;
        $pairEnabled=$view==='month'&&$id>0&&$m>0&&$m<=12&&($manager||$personalLine)&&isset($team[$id]);
        $pairEdit=$pairEnabled&&$supervision&&$manager&&!$personalLine&&$actor>0&&$actor!==$id;
        $pairScope="$area-$year-$m-$line-$id";
        if($pairPost&&(!$pairEdit||$r->post('scope')!==$pairScope||!hash_equals($csrf,(string)$r->post('csrf','')))){
            http_response_code(403);return;
        }
        if($pairEnabled){
            $pairDate=new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$m));
            $pairMonth=$pairDate->format('Y-m');
            $pairPrev=$pairDate->modify('-1 month')->format('Y-m');
            $pairNext=$pairDate->modify('+1 month');
            $pairName=$team[$id]['name'];
            try{
                $pairs=new \App\Repositories\MonthlyCommitments($db,$area,$line,$id);
                $pairCurrent=$pairs->read($pairMonth);
                $pairPrior=$pairs->read($pairPrev);
                if($pairPost){
                    $checkPrior=$r->post('pair')==='review';
                    $sourcePair=$checkPrior?$pairPrior:$pairCurrent;
                    if((string)$sourcePair['version']!==$r->post('version'))throw new \DomainException('El acuerdo cambió. Actualiza antes de guardar.');
                    $pairKey=$checkPrior?$pairPrev:$pairMonth;
                    $payload=$pairs::build($pairKey,$pairName,$sourcePair,(array)$r->post('items'),$checkPrior);
                    $pairs->save($pairKey,$sourcePair['version'],$actor,$payload);
                    header('Location: '.$url.'?'.http_build_query(['view'=>'supervision','year'=>$year,'month'=>$m,'advisor'=>$id,'line'=>$line,'pairSaved'=>$checkPrior?'review':'plan']).'#compromisos-mes',true,303);
                    return;
                }
                $pairLines=$pairs::lines($pairCurrent,$pairPrior);
            }catch(\Throwable $e){
                if($pairPost){
                    http_response_code(409);
                    header('Content-Type: text/plain; charset=utf-8');
                    echo $e instanceof \DomainException?$e->getMessage():'No se guardó. Verifica la versión y vuelve a consultar el informe.';
                    return;
                }
                $pairError=true;
                $pairLines=['Compromisos del mes'=>'No se pudo consultar el registro. Verifica los acuerdos con Supervisión.'];
            }
        }
        $showRequests=$view==='markets'||($view==='month'&&($manager||($id&&$actor===$id))&&($id||$supervision));
        $canRequest=$id&&($manager||$actor===$id);
        if($showRequests){
            $requestScope="$year-$m-$line-$selectedAdvisor-$requested";
            $requestToken=$_SESSION['request_token']??=bin2hex(random_bytes(24));
            try{
                $inbox=new CommercialRequests($db,$area);
                if($r->method()==='POST'&&$r->post('commercial')!==null){
                    if(!hash_equals($requestToken,(string)$r->post('csrf',''))||$r->post('scope')!==$requestScope||
                        (!$isMarket&&!$canRequest)||($supervision&&!$sales)){
                        http_response_code(403);echo 'Actualiza el informe antes de guardar.';return;
                    }
                    $inbox->save((array)$r->post('commercial'),$year*100+$m,$line,$id,$team[$id]['name']??'',$actor,$supervision,$isMarket);
                    unset($_SESSION['request_token']);
                    header('Location: '.$url.'?'.http_build_query(['view'=>$requested,'line'=>$line,'year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor]).'#solicitudes',true,303);return;
                }
                if($isMarket||$manager||$canRequest)$requests=$inbox->read($year,$m,$line,$id,$isMarket,$supervision);
            }catch(\InvalidArgumentException $e){$requestError=$e->getMessage();}
            catch(\Throwable){$requestError='No se pudo confirmar el seguimiento. Actualiza antes de reintentar.';}
        }
        if($sales&&!$isMarket){
            if($id>0&&$m>0&&$m<=12&&isset($salesReport['team'][$id])&&($personalLine||$manager)){
                if(isset($pairLines))$salesReport['pairLines']=$pairLines;
                $salesReport['preventive']=\App\Services\PreventiveReview::monthly($db,$area,$year,$m,$line,$id);
            }
            if($r->query('salesPdf')==='1'){
                if(!$id||$supervision){http_response_code(403);return;}
                $this->pdf(SalesReview::pdf($salesReport,$id,$requests),"Ventas-$year-$m-$id");return;
            }
            require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';return;
        }
        $marketRows=[];$marketError='';$marketData=[];
        if($view==='markets'||$supervision){
            $cut=StrategicObjectivesService::closedMonth($year);
            $boardCsrf=$_SESSION['market_board_csrf']??=bin2hex(random_bytes(32));
            try{
                $board=new \App\Repositories\MarketCommitments($db,$area);
                if($r->method()==='POST'&&$r->post('board')!==null){
                    $input=(array)$r->post('board');
                    if(!$mayUpdate||!hash_equals($boardCsrf,(string)$r->post('csrf',''))||$r->post('context')!=="$year-$m-$selectedAdvisor-$requested"
                        ||(!$supervision&&empty($input['id']))){http_response_code(403);return;}
                    $board->save($input,$year*100+$m,$id,(int)($_SESSION['cartera_auth']['id_empleado']??0),$manager);
                    $_SESSION['market_board_csrf']=bin2hex(random_bytes(32));
                    header('Location: '.$url.'?'.http_build_query(['view'=>$requested,'line'=>$line,'year'=>$year,'month'=>$m,'advisor'=>$selectedAdvisor]).'#acuerdos',true,303);return;
                }
                if($mayUpdate)$marketRows=$board->rows($year,$m);
                if($mayUpdate&&$view==='markets'&&$m)$annualTasks=$board->rows($year,0);
            }catch(\InvalidArgumentException $e){$marketError=$e->getMessage();}
            catch(\Throwable){$marketError='No se pudo confirmar la versión de los acuerdos. Actualiza antes de continuar.';}
            if($view==='markets'){
                $needsDay=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
                $needsReport=[];$needsError='';$needsSaved=(int)$r->query('needsSaved',0);
                try{
                    $needsLog=new \App\Repositories\PropertyNeedsLog($db,$area);
                    $needsReport=\App\Services\PropertyNeeds::report($needsLog->rows(),$needsDay,(string)$r->query('needsWeek',''));
                    if($r->method()==='POST'&&$r->post('need')!==null){
                        if(!$mayUpdate||!hash_equals($boardCsrf,(string)$r->post('csrf',''))||
                            $r->post('context')!=="$year-$m-$selectedAdvisor-$requested"||
                            $needsReport['start']!==\App\Services\PropertyNeeds::week($needsDay)){http_response_code(403);return;}
                        $change=\App\Services\PropertyNeeds::event((array)$r->post('need'),$needsReport,$needsDay);
                        $needsLog->append($change,$actor);
                        header('Location: '.$url.'?'.http_build_query(['view'=>'markets','line'=>$line,'year'=>$year,'month'=>$m,
                            'advisor'=>$selectedAdvisor,'needsSaved'=>$change['id']]).'#necesidades',true,303);return;
                    }
                }catch(\InvalidArgumentException $e){$needsError=$e->getMessage();}
                catch(\Throwable){$needsError='No se pudo confirmar el registro. Revisa el historial antes de reintentar.';}
                if($r->method()==='GET'&&$r->query('needsCheck')==='1'){
                    header('Content-Type: text/html; charset=UTF-8');
                    header('Cache-Control: private, no-store');
                    session_write_close();
                    if(!$needsReport){echo 'No se pudo consultar el plan.';return;}
                    try{
                        $check=\App\Services\MarketReconciliation::load($needsReport);
                        require __DIR__.'/../Views/finanzas/partials/mercados_conciliacion.php';
                    }catch(\Throwable $e){
                        echo 'Conciliación pendiente. '.($e instanceof \RuntimeException?htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'):'Revisa la respuesta de Reportes.');
                    }
                    return;
                }
                $projectionWarning='';
                try{$projectionOptions=\App\Services\OfferProjection::options((array)$r->query('projection',[]));}
                catch(\InvalidArgumentException $e){
                    $projectionWarning=$e->getMessage().' Se muestran los parámetros iniciales.';
                    $projectionOptions=\App\Services\OfferProjection::options();
                }
                if($r->query('portalPdf')===null)ReportReadSteps::begin($area,$r->query('needs41')==='1');
                try{$marketData=\App\Services\MarketIntelligence::load($year,$m,$cut,$_SESSION['cartera_auth'],$projectionOptions);}
                catch(\Throwable){$message='La consulta de Mercadeo está incompleta. Vuelve a actualizar.';}
                ReportReadSteps::finish();
            }
            if($view==='markets'&&$r->query('needs41')==='1'){
                if(!$mayUpdate||$personalLine||$r->method()!=='GET'){http_response_code(403);return;}
                header('Cache-Control: private, no-store');
                header('Content-Type: application/json; charset=utf-8');
                if(empty($marketData['market'])){http_response_code(503);echo '{}';return;}
                echo json_encode(\App\Services\CompetitionNeeds::report($marketData['market'],$year,$m),JSON_THROW_ON_ERROR);
                return;
            }
            if($view==='markets'&&$r->query('portalPdf')==='1'){
                if(empty($marketData['channels'])&&empty($marketData['market'])){http_response_code(409);echo 'Sin datos conciliados para este corte.';return;}
                $caption=$m?Review::MONTHS[$m].' '.$year:($cut?'Enero a '.mb_strtolower(Review::MONTHS[$cut]).' de '.$year:'Plan '.$year);
                $bytes=\App\Services\MarketIntelligence::pdf($marketData['channels'],$caption,$marketData['market']??[]);
                header('Content-Type: application/pdf');header('Content-Length: '.strlen($bytes));
                header('Content-Disposition: attachment; filename="Portales-'.$year.'-'.$m.'.pdf"');echo $bytes;return;
            }
            if($view==='markets'||!$id||!$m){
                require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';return;
            }
        }
        if($view==='weekly'){
            $repo=new AdvisorActionRepository($db,$area);
            $actions=$repo->current($allWeeks?$until:$from);
            $selected=(int)$r->query('person',$id?:array_key_first($team));
            $stage=(string)$r->query('stage','reject');
            if(!isset($team[$selected])||($id&&$selected!==$id))$selected=$id?:array_key_first($team);
            if(!isset(AdvisorWeekly::LABELS[$stage]))$stage='reject';
            $params=['view'=>'weekly']+$context;
            $weeklyEntry=$actions[$from.'-'.$selected.'-'.$stage]??[];
            if($r->method()==='POST'){
                if($allWeeks||!hash_equals($csrf,(string)$r->post('csrf',''))||$r->post('scope')!=="$from-$selected-$stage"){
                    http_response_code(409);echo 'Sesión o semana cambiada. Revisa la consulta.';return;
                }
                foreach(['causa','accion','responsable','plazo','estado','evidencia','version'] as $field)
                    $weeklyEntry[$field]=trim((string)$r->post($field,''));
                try{
                    if((int)$weeklyEntry['version']!==(int)($actions[$from.'-'.$selected.'-'.$stage]['version']??0))
                        throw new \RuntimeException();
                    $repo->save($from,$selected,$stage,$weeklyEntry);
                    header('Location: '.$url.'?'.http_build_query($params+['person'=>$selected,'stage'=>$stage,'saved'=>1]).'#acciones',true,303);return;
                }catch(\InvalidArgumentException $e){$error=$e->getMessage();}
                catch(\Throwable){$error='No se guardó. Conserva tu texto y consulta la versión vigente antes de reintentar.';}
            }
            $saved=$r->query('saved')==='1';
            $plan=[];
            $planCheck=null;
            if($year===2027){
                $plan=AdvisorWeekly::plan($team);
                // Las metas salen del acuerdo anual; se contrastan con las publicadas en Reportes.
                $cached=$_SESSION['advisor_plan_check']??null;
                if(is_array($cached)&&($cached['at']??0)>time()-600&&($cached['area']??null)===$area)$planCheck=$cached['data'];
                else{
                    try{
                        $planCheck=AdvisorWeekly::reconcile($plan,(new DashboardBudgetApi())->budgets(2027),$team);
                        $_SESSION['advisor_plan_check']=['at'=>time(),'area'=>$area,'data'=>$planCheck];
                    }catch(\Throwable){$planCheck=['error'=>true];}
                }
            }
            else{
                try{
                    $history=(new DashboardBudgetApi())->budgets($year);
                    foreach($history as $line){
                        if((int)$line['id_area']!==1||(int)$line['id_tipo']!==9||$line['tipo_valor']!=='cantidad'||(int)$line['id_empleado']<=0)continue;
                        $plan[(int)$line['id_empleado']]['deals'][(int)$line['month']]=(int)$line['cantidad'];
                    }
                }catch(\Throwable){$message='Presupuesto histórico pendiente de consulta.';}
            }
            $source=$from>$today?['events'=>[],'valid'=>[],'names'=>[]]:AdvisorWeekly::read($year);
            $weekly=AdvisorWeekly::report($team,$plan,$source,$from,$until,$today);
        }
        if($view==='month'){
            $s=$db->prepare('SELECT version,contenido FROM finanzas_informe_asesor_mes WHERE area_id=? AND anio=? AND mes=? AND asesor=? ORDER BY version DESC');
            $s->bind_param('iiii',$area,$year,$m,$id);$s->execute();
            $versions=$s->get_result()->fetch_all(MYSQLI_ASSOC);
            $version=(int)($versions[0]['version']??0);
            if($personalLine){
                // Antes de la validación por evento hay versiones con cifras compartidas.
                $versions=array_values(array_filter($versions,static function($row)use($actor){
                    $snapshot=json_decode($row['contenido'],true);
                    return ($snapshot['verifiedAdvisor']??null)===$actor;
                }));
            }
            $last=json_decode($versions[0]['contenido']??'{}',true);
            $auth=$_SESSION['cartera_auth'];
            $reviewer=(int)($auth['id_empleado']??0);
            $guide=$r->query('guide')==='1';
            if($guide&&(!$id||!$m||!$reviewer||$reviewer===$id||!\App\Services\DemandJourney::manager($auth))){http_response_code(403);return;}
            if($r->query('pdf')!==null){
                foreach($versions as $v)if((int)$v['version']===(int)$r->query('pdf')){
                    $savedReport=json_decode($v['contenido'],true);
                    if($guide&&!isset($savedReport['meeting'])){http_response_code(404);return;}
                    $this->pdf(AdvisorMonthlyPdf::render($savedReport,$guide),($guide?'Guia-':'')."SKC-$year-$m-$id-v".$v['version']);return;
                }
                http_response_code(404);return;
            }
            $cut=StrategicObjectivesService::closedMonth($year);
            $closed=$m===0?$cut>0:$m<=$cut;
            $company=$id===0;
            $canReview=$supervision&&$id&&$m&&$reviewer>0&&$reviewer!==$id&&\App\Services\DemandJourney::manager($auth);
            $personName=$company?'Empresa consolidada · Arrendamientos':$team[$id]['name'];
            $period=$m?Review::MONTHS[$m].' '.$year:'Todo el año '.$year.($cut&&$cut<12?' · a '.Review::MONTHS[$cut]:'');

            $scope="$area-$year-$m-$id";
            if($r->query('pipeline')!==null){
                $snapshot=$_SESSION['advisor_reviews'][(string)$r->query('pipeline')]??null;
                if(!$canReview||($snapshot['scope']??null)!==$scope){http_response_code(403);return;}
                $rows=$snapshot['data']['development']['progress']['rows']??[];
                $remaining=(int)str_replace('.','',$rows[3][6]??'');
                $amount=(int)str_replace('.','',$rows[5][6]??'');
                if(!$remaining||!$amount){echo 'No hay una brecha comparable de entregas y cánones.';return;}
                try{
                    $p=\App\Services\AdvisorPipeline::read($id,$year,(int)ceil($amount/$remaining));
                    require dirname(__DIR__).'/Views/finanzas/partials/asesor_oportunidades.php';
                }catch(\Throwable){echo 'No se pudo conciliar el inventario y los tickets del año en curso.';}
                return;
            }
            if($r->query('preview')!==null){
                $preview=$_SESSION['advisor_reviews'][(string)$r->query('preview')]??null;
                if(($preview['scope']??null)!==$scope||($personalLine&&($preview['personal']??0)!==$actor)){http_response_code(404);echo 'Vuelve a consultar el período.';return;}
                $draft=$preview['data'];
                if($guide&&!isset($draft['development']['questions'])){http_response_code(404);return;}
                if(!$guide&&$id&&!$m&&!empty($draft['actual'])&&$draft['cut']){
                    session_write_close();
                    $draft['development']=\App\Services\AdvisorDevelopment::load($year,0,$id,$draft,[]);
                }
                $this->pdf(AdvisorMonthlyPdf::render($draft+['notes'=>[]],$guide),($guide?'Guia-':'')."SKC-$year-$m-$id");return;
            }
            $post=$r->method()==='POST'&&$r->post('board')===null&&$r->post('commercial')===null;
            $latest=[];
            if($canReview)foreach($versions as $row){
                $entry=json_decode($row['contenido'],true);
                if(isset($entry['meeting'])){$latest=$entry['meeting'];break;}
            }
            $formMeeting=$post?(array)$r->post('meeting',[]):[];
            $fields=['Observaciones','Recomendaciones','Compromiso, responsable y próxima revisión'];
            $notes=[];
            foreach($fields as $j=>$field)$notes[$field]=$post?trim((string)$r->post('note'.$j,'')):($last['notes'][$field]??'');
            $nonce=$post?(string)$r->post('nonce',''):bin2hex(random_bytes(16));
            $stored=$_SESSION['advisor_reviews'][$nonce]??null;
            if($post&&(!hash_equals($csrf,(string)$r->post('csrf',''))||($stored['scope']??null)!==$scope||($personalLine&&($stored['personal']??0)!==$actor))){
                http_response_code(409);echo 'La sesión venció. Vuelve atrás y conserva tus observaciones antes de actualizar.';return;
            }
            if(!$post){
                ReportReadSteps::begin($area);
                $goals=$results=array_fill(1,12,[]);
                $budgets=[];$sources=[];
                $source='Sin historial para esta asesora';
                if($year===2027||$id<900000000){
                    try{
                        $budgets=$annualRows??(new DashboardBudgetApi())->budgets($year);
                        $goals=Review::yearGoals($budgets,$id);
                        $source='Dashboard comercial · Arrendamientos';
                    }catch(\Throwable){
                        if($year===2027)foreach($team as $key=>$person){
                            if(!$company&&$key!==$id)continue;
                            foreach($person['targets'] as $k=>$arr)foreach($arr as $i=>$v){
                                $goals[$i+1][$k]=($goals[$i+1][$k]??0)+$v;
                                if($k===9&&$v>0)$goals[$i+1]['staff']=($goals[$i+1]['staff']??0)+1;
                            }
                        }
                        $source=$year===2027?'Referencia anual guardada. No se pudo actualizar el dashboard.':'Presupuesto pendiente de consulta';
                    }
                    try{$results=Review::yearActual($year,$id,$m,$sources);}
                    catch(\Throwable){$source.=' · Resultados por verificar';}
                }
                [$accActual,$accTargets,$annualGoals,$series]=Review::summary($results,$goals,$cut);
                $t=$m?$goals[$m]:$accTargets;
                $a=$m?$results[$m]:$accActual;
                $metrics=[];
                foreach([3=>'Precaptaciones',5=>'Captaciones',14=>'Estudios',9=>'Negocios']as$k=>$label){
                    $value=$a[$k===14?'total':$k]??null;
                    $metrics[]=[$label,$t[$k]??'Pendiente',$value??'Pendiente',Review::pct($value,$t[$k]??null)];
                }
                if(!$version&&$a){
                    $suggest=[];
                    if(!empty($a['aprobados_caidos']))$suggest[]='Revisar los '.$a['aprobados_caidos'].' desistimientos tras aprobar y acordar fecha de firma en el primer contacto.';
                    if(!empty($a['aplazados']))$suggest[]='Verificar los requisitos faltantes en '.$a['aplazados'].' solicitudes aplazadas y fijar una fecha de seguimiento.';
                    if(isset($a[9],$t[9])&&$a[9]<$t[9])$suggest[]='Revisar con coordinación la brecha de '.($t[9]-$a[9]).' negocios y priorizar aprobaciones con inmueble disponible.';
                    $notes[$fields[1]]=implode(' ',$suggest);
                }
                $date=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
                $data=['name'=>$personName,'period'=>$period,'month'=>$m,'series'=>$series,'results'=>$results,'goals'=>$goals,'aggregate'=>Review::values($accActual,$accTargets),'staff'=>$t['staff']??null,'annualGoals'=>$annualGoals,'cut'=>$cut,'date'=>$date,'metrics'=>$metrics,'kpi'=>Review::indicators($a,$t),'targetRate'=>Review::pct($t[9]??null,$t[14]??null),'actual'=>$a,'source'=>$source];
                if($id){
                    $data['verifiedAdvisor']=$id;
                }
                $data['score']=\App\Services\AdvisorScore::load($year,$m,$cut,$id,$budgets,$results,$team);
                $data['amounts']=\App\Services\AdvisorAmounts::build($results,$goals,$cut,$company);
                if($company)$data['comparison']=\App\Services\AdvisorComparison::build($sources,$results,$budgets,$team,$year,$m,$cut);
                if($company)$data['movement']=\App\Services\AdvisorGrowth::movements($sources,$results,$team,$year,$cut);
                if($year===2026){
                    $data['observations']=\App\Services\AdvisorGrowth::observations($data['comparison']??[],$personName,$a,$t,$company);
                }else{
                    if($budgets)$data['coverage2027']=\App\Services\AdvisorGrowth::budgetCoverage($budgets,$id);
                    $data['funnel']=\App\Services\AdvisorGrowth::funnel($team,$data['comparison']??[],$id,$year,$m,$cut,$a,$t);
                    if($company)$data['funnelTotal']=\App\Services\AdvisorGrowth::consolidated($data['funnel'],$a);
                }
                if($id&&!$m&&$closed&&$a){
                    $data['priorDeliveries']=Review::monthlyRows([9=>$sources[9]??[]],$year-1,$id,$cut);
                    $agreed=$db->prepare('SELECT mes,contenido FROM finanzas_informe_asesor_mes WHERE area_id=? AND anio=? AND asesor=? AND mes BETWEEN 1 AND ? ORDER BY mes,version DESC');
                    $agreed->bind_param('iiii',$area,$year,$id,$cut);
                    $agreed->execute();
                    $cursor=$agreed->get_result();
                    while($entry=$cursor->fetch_assoc()){
                        $n=(int)$entry['mes'];
                        if(isset($data['agreed'][$n]))continue;
                        $review=json_decode($entry['contenido'],true);
                        if(empty($review['reviewed'])||empty($review['meeting']))continue;
                        $data['agreed'][$n]=[];
                        foreach($review['meeting']['goals']??[] as $goal)$data['agreed'][$n][]=AdvisorMeeting::describe($goal);
                        foreach($review['development']['carry']??[] as $goal)$data['agreed'][$n][]='Seguimiento · '.AdvisorMeeting::describe($goal);
                    }
                }
                if($id&&$m&&$closed&&$a)$data['development']=\App\Services\AdvisorDevelopment::load($year,$m,$id,$data,$sources[9]??[]);
                if(isset($data['development'])){
                    $priorMonth=$m===1?12:$m-1;
                    $priorYear=$m===1?$year-1:$year;
                    $s=$db->prepare('SELECT contenido FROM finanzas_informe_asesor_mes WHERE area_id=? AND anio=? AND mes=? AND asesor=? ORDER BY version DESC');
                    $s->bind_param('iiii',$area,$priorYear,$priorMonth,$id);$s->execute();
                    $cursor=$s->get_result();$previous=[];
                    while($row=$cursor->fetch_assoc()){
                        $entry=json_decode($row['contenido'],true);
                        if(isset($entry['meeting'])){$previous=$entry['meeting'];break;}
                    }
                    $data['development']+=AdvisorMeeting::prepare($data,$sources,$previous);
                    foreach($latest['measured']??[] as $i=>$n)
                        if(isset($data['development']['carry'][$i])&&($latest['measuredFor'][$i]??null)===hash('sha256',json_encode($previous['goals'][$i])))
                            $data['development']['carry'][$i]['result']=$n;
                }
                if($id>0&&$m>0&&$m<=12&&($personalLine||$manager)){
                    if(isset($pairLines))$data['pairLines']=$pairLines;
                    $data['preventive']=\App\Services\PreventiveReview::monthly($db,$area,$year,$m,$line,$id);
                }
                if($id&&isset($requests)){
                    foreach($requests as $req){
                        if((int)$req['asesor']!==$id||$req['linea']!==$line)continue;
                        $data['support'][]=array_intersect_key($req,array_flip(['id','solicitud','plazo','estado','evidencia']));
                    }
                }
                unset($sources);
                ReportReadSteps::finish();
                $_SESSION['advisor_reviews'][$nonce]=['scope'=>$scope,'data'=>$data,'version'=>$version,'personal'=>$personalLine?$actor:0];
                $_SESSION['advisor_reviews']=array_slice($_SESSION['advisor_reviews'],-24,null,true);
            }else{
                $data=$stored['data'];
                $approve=$r->post('approve')==='1';
                if(!$approve&&$id&&!$m&&$closed&&$data['actual'])$data['development']=\App\Services\AdvisorDevelopment::load($year,0,$id,$data,[]);
                if(!$approve)unset($data['development']['questions']);
                if($approve&&(!$supervision||!$canReview||!isset($data['development']['questions'])||!$notes[$fields[2]]||$r->post('checked')!=='1'))
                    $error='Se requiere revisión del supervisor y un compromiso con responsable y fecha.';
                elseif(!$closed||!$data['actual'])$error='Faltan resultados de un mes cerrado.';
                elseif($stored['version']!==$version)$error='Existe una versión posterior. Copia tus notas antes de volver a consultar.';
                elseif(max(array_map('mb_strlen',$notes))>1200||!$notes[$fields[0]]||!$notes[$fields[1]])$error='Completa observaciones y recomendaciones, máximo 1200 caracteres por campo.';
                else{
                    if($approve){
                        try{
                            $data['meeting']=AdvisorMeeting::save($data['development'],$formMeeting,!empty($pairCurrent['items'])&&($data['pairLines']??null)===($pairLines??[]));
                            foreach($data['meeting']['measured']??[] as $i=>$n){
                                $g=$data['development']['carry'][$i];
                                unset($g['result']);
                                $data['meeting']['measuredFor'][$i]=hash('sha256',json_encode($g));
                                $data['development']['carry'][$i]['result']=$n;
                            }
                        }catch(\InvalidArgumentException $e){$error=$e->getMessage();}
                    }
                    if($approve)$data['reviewed']='Revisado por supervisor #'.$reviewer.'   /   '.(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
                    if(empty($error)){
                    $next=$version+1;$json=json_encode($data+['notes'=>$notes],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
                    try{
                        $s=$db->prepare('INSERT INTO finanzas_informe_asesor_mes(area_id,anio,mes,asesor,version,contenido) VALUES(?,?,?,?,?,?)');
                        $s->bind_param('iiiiis',$area,$year,$m,$id,$next,$json);$s->execute();
                        header('Location: '.$url.'?'.http_build_query(['view'=>$requested,'month'=>$m,'saved'=>$next]+$context).($approve?'#desarrollo':'#documentos'),true,303);return;
                    }catch(\Throwable){$error='No se guardó la evaluación. Conserva las notas y comprueba si otra persona guardó antes.';}
                    }
                }
            }
        }
        if($year===2026&&in_array($view,['annual','marketing'],true)){
            $cut=StrategicObjectivesService::closedMonth($year);
            $reports=[];$historyRows=array_fill(1,12,[]);
            try{if($id<900000000)$historyRows=Review::yearActual($year,$id,$m,$reports);}
            catch(\Throwable){$message='No fue posible actualizar el histórico. Vuelve a consultar.';$reports=[];}
            [$actual]=Review::summary($historyRows,[],$cut);
            if($m)$actual=$historyRows[$m];
            $who=$id?$team[$id]['name']:'Empresa';
            $historicalPeriod=$m?Review::MONTHS[$m].' '.$year:$year.' · corte a '.mb_strtolower(Review::MONTHS[$cut]??'inicio de año');
            if($id>=900000000)$message='Este asesor no tiene historial propio en 2026.';
            elseif($m>$cut)$message='El mes seleccionado aún no está cerrado.';
            if($view==='annual'){
                $company=$id===0;
                $comparison=$company?\App\Services\AdvisorComparison::build($reports,$historyRows,[],$team,$year,$m,$cut):[];
                $data=['period'=>$historicalPeriod,
                    'observations'=>\App\Services\AdvisorGrowth::observations($comparison,$who,$actual,[],$company)];
            }else{
                $channels=[];
                foreach($reports[9]['embudo_medio']??[] as $row){
                    if(($m&&(int)$row['month']!==$m)||($id&&(int)($row['funcionario_id']??0)!==$id))continue;
                    if((int)$row['year']!==$year||$row['month']<1||$row['month']>$cut)continue;
                    $name=trim($row['medio']??'')?:'Sin medio';
                    foreach(['tareas','con_estudio'] as $field)
                        $channels[$name][$field]=($channels[$name][$field]??0)+(int)$row[$field];
                }
                if(array_sum(array_column($channels,'tareas'))!==($actual['tasks']??null)||
                    array_sum(array_column($channels,'con_estudio'))!==($actual['linked']??null))$channels=[];
                uasort($channels,static fn($a,$b)=>$b['tareas']<=>$a['tareas']);
            }
            unset($reports);
        }elseif($view==='marketing'){
            $record=(new BudgetAccountAnalysisRepository($db))->latestByYear($area,2027)['51951505']??[];
            $ads=Review::ads($record);
        }
        require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
    }

    /** Cortes de competencia que se ven: los aprobados en el cierre mensual y los archivos de los demás meses. */
    private static function competitionCuts(?\App\Repositories\CompetitionCuts $store):array
    {
        return \App\Services\Expansion243::cuts($store);
    }
}
