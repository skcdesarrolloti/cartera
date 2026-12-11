<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,FinancialProjectionRepository,BudgetAccountAnalysisRepository};
use App\Services\{FinancialAreaScopeService,RequestContextService,BudgetAccountAnalysisService,InterestBudgetService as Interest};
use App\Navigation\DashboardSidebarMenuBuilder;
final class InterestBudgetController
{
    public const PATH='/finanzas/presupuesto-gestion/variables/financieros/intereses';
    public function __construct(private Request $request){}
    public function handle():void
    {
        header('Cache-Control: no-store');if(!in_array($this->request->method(),['GET','POST'],true)){http_response_code(405);return;}
        $db=Database::connection();$area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));$year=RequestContextService::resolvePositiveInt($this->request,'presupuesto_anio',(int)$now->format('Y')+1,2000,2199);$profile=RequestContextService::resolveIncomeProfile($this->request);
        $context=['area_id'=>$area,'recaudos_area_id'=>$area,'anio'=>$year-1,'presupuesto_anio'=>$year,'income_profile'=>$profile];
        $catalog=(new FinancialProjectionRepository($db))->catalog($area);if(!isset($catalog[Interest::ACCOUNT])){http_response_code(404);echo 'La cuenta de intereses 53052005 no está disponible en el catálogo.';return;}
        $documents=new \App\Repositories\InterestDocumentRepository($db);$document=$this->request->query('document','');
        if($document!==''){if(!is_scalar($document)||!ctype_digit((string)$document)||!($file=$documents->find($area,$year,(int)$document))){http_response_code(404);return;}header('Content-Type: application/pdf');header('X-Content-Type-Options: nosniff');header('Content-Security-Policy: sandbox');header('Content-Disposition: attachment; filename="Cotizacion_v'.(int)$file['id'].'.pdf"');echo $file['contenido'];return;}
        $constructionFiles=new \App\Repositories\ConstructionDocumentRepository($db);$constructionDownload=$this->request->query('construction_document','');
        if($constructionDownload!==''){if(!is_scalar($constructionDownload)||!ctype_digit((string)$constructionDownload)||!($file=$constructionFiles->find($area,$year,(int)$constructionDownload))){http_response_code(404);return;}header('Content-Type: '.$file['mime']);header('X-Content-Type-Options: nosniff');header('Content-Security-Policy: sandbox');header('Content-Disposition: attachment; filename="Soporte_construccion_v'.(int)$file['id'].'.'.($file['mime']==='application/pdf'?'pdf':'xlsx').'"');echo $file['contenido'];return;}
        $repository=new BudgetAccountAnalysisRepository($db);$versions=$repository->versions($area,$year,Interest::ACCOUNT);$expected=(int)($versions[0]['id']??0);$accountPlan=$versions[0]['plan']??BudgetAccountAnalysisService::defaults();$readOnly=false;$error='';
        $version=$this->request->query('interest_version','');if($version!==''){$found=false;foreach($versions as$row)if((string)$row['id']===(string)$version&&(isset($row['plan']['interest_draft'])||isset($row['plan']['interest_budget']))){$accountPlan=$row['plan'];$found=$readOnly=true;break;}if(!$found){http_response_code(404);echo 'Versión de intereses no encontrada.';return;}}
        $draft=$accountPlan['interest_draft']??[];$config=$draft['config']??$accountPlan['interest_budget']??Interest::defaults($year);
        $foundation=$draft['foundation']??($accountPlan['foundation']?:'Presupuesto de intereses por obligación: créditos vigentes, traslados a propietarios sin seguro registrados como gasto, y una sola alternativa de nuevo préstamo. Capital, intereses causados y pagos separados.');$observations=$draft['observations']??$accountPlan['observations'];
        $_SESSION['interest_budget_csrf']??=bin2hex(random_bytes(32));$csrf=$_SESSION['interest_budget_csrf'];
        $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');if($base==='.')$base='';
        if($this->request->method()==='POST'){
            try{
                if($readOnly)throw new \InvalidArgumentException('Abre la versión vigente para editar.');$sent=$this->request->post('csrf');if(!is_string($sent)||!hash_equals($csrf,$sent))throw new \InvalidArgumentException('La sesión venció. Recarga antes de guardar.');FinancialAreaScopeService::assertDestination($this->request->post('area_id'),$area);
                $posted=$this->request->post('expected');if(!is_scalar($posted)||!ctype_digit((string)$posted)||(int)$posted!==$expected)throw new \RuntimeException('Existe una versión más reciente; recarga antes de guardar.');
                $action=$this->request->post('action');if(!in_array($action,['calculate','draft','apply','extract_pdf','construction_upload'],true))throw new \InvalidArgumentException('Acción inválida.');
                if($action==='construction_upload'){
                    $file=$this->request->allFiles()['construction_file']??null;if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])||!is_string($file['name']??null))throw new \InvalidArgumentException('Selecciona un PDF o XLSX de hasta 5 MB; la carga no se completó.');
                    $previous=$this->request->post('previous_document','0');if(!is_scalar($previous)||!ctype_digit((string)$previous))throw new \InvalidArgumentException('Versión de soporte inválida.');$bytes=file_get_contents($file['tmp_name']);if($bytes===false)throw new \InvalidArgumentException('No se pudo leer el soporte.');$meta=[];foreach(['tipo','proveedor','referencia','fecha_documento','observaciones']as$key)$meta[$key]=$this->request->post('construction_'.$key,'');
                    $id=$constructionFiles->append($area,$year,$meta,$bytes,$file['name'],(int)$previous);header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'id'=>$id,'documents'=>$constructionFiles->versions($area,$year)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                if($action==='extract_pdf'){
                    $file=$this->request->allFiles()['quotation_pdf']??null;if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new \InvalidArgumentException('Selecciona un PDF de hasta 2 MB; la carga no se completó.');if(!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])||!is_string($file['name']??null))throw new \InvalidArgumentException('Carga de PDF inválida.');
                    $bytes=file_get_contents($file['tmp_name']);if($bytes===false)throw new \InvalidArgumentException('No se pudo leer el PDF.');$extracted=\App\Services\InterestPdfService::extract($bytes,$file['name']);$extracted['document_id']=$documents->append($area,$year,$bytes,$file['name']);header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'quote'=>$extracted],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);return;
                }
                $payload=$this->request->post('payload');if(!is_string($payload)||strlen($payload)>2000000)throw new \InvalidArgumentException('Formulario demasiado grande.');$raw=json_decode($payload,true,64,JSON_THROW_ON_ERROR);if(!is_array($raw)||!is_array($raw['config']??null))throw new \InvalidArgumentException('Falta el modelo de intereses.');
                if(($raw['config']['year']??null)!==$year)throw new \InvalidArgumentException('El año del formulario no coincide con el período.');$config=Interest::validate($raw['config']);$foundation=Interest::text($raw['foundation']??'',10000);$observations=Interest::text($raw['observations']??'',10000);if(mb_strlen($foundation)<8)throw new \InvalidArgumentException('Completa el fundamento (mínimo ocho caracteres).');
                foreach(array_merge($config['loans'],$config['quotes'])as$loan)if($loan['document_id']!==null&&!$documents->find($area,$year,$loan['document_id']))throw new \InvalidArgumentException('El PDF no pertenece a este año y gestión.');
                if($action==='apply')foreach(array_merge($config['loans_status']==='included'?$config['loans']:[],array_filter($config['quotes'],static fn($q)=>$q['id']===$config['selected_quote']))as$loan)if($loan['document_id']!==null&&!$loan['pdf_reviewed'])throw new \InvalidArgumentException('Confirma la revisión de los datos del PDF antes de aplicar esta financiación al P&G.');
                $supportIndex=array_column($constructionFiles->versions($area,$year),null,'id');foreach($config['financing_request']['construction']['rows']??[]as$line)if(($line['support_document_id']??null)!==null){$support=$supportIndex[$line['support_document_id']]??null;if(!$support)throw new \InvalidArgumentException('El soporte de construcción no pertenece al año y gestión.');if($line['price_basis']==='quote'&&$support['tipo']!=='quotation')throw new \InvalidArgumentException('Una partida cotizada debe vincular una cotización, no una respuesta general.');}
                $calculation=Interest::calculate($config);
                if($action!=='calculate'){
                    $accountPlan['interest_draft']=['config'=>$config,'foundation'=>$foundation,'observations'=>$observations];
                    if($action==='apply'){$accountPlan['interest_budget']=$config;$accountPlan['foundation']=$foundation;$accountPlan['observations']=$observations;$accountPlan['source']='detail';$accountPlan['no_budget']=false;}
                    $normalized=BudgetAccountAnalysisService::validate($accountPlan,false,true,Interest::ACCOUNT,$catalog);$id=$repository->append($area,$year,Interest::ACCOUNT,$normalized,(int)$posted);
                    $financeStep=$this->request->post('finance_step','need');if(!is_string($financeStep)||!in_array($financeStep,['need','quotes','review','choose'],true))$financeStep='need';$returnTab=$this->request->post('return_tab','new');if(!is_string($returnTab)||!in_array($returnTab,['loans','owners','new','summary','academy','history'],true))$returnTab='new';header('Location: '.$base.self::PATH.'?'.http_build_query($context+['guardado'=>$id,'tipo'=>$action,'tab'=>$action==='apply'?'summary':$returnTab,'finance_step'=>$financeStep]),true,303);return;
                }
            }catch(\Throwable $e){http_response_code(422);$error=$e instanceof \mysqli_sql_exception?'No se pudo guardar en el servidor.':$e->getMessage();if(in_array($this->request->post('action'),['extract_pdf','construction_upload'],true)){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'error'=>$error],JSON_UNESCAPED_UNICODE);return;}}
        }
        try{$calculation=Interest::calculate($config);}catch(\Throwable $e){$error=$error?:$e->getMessage();$calculation=Interest::calculate(Interest::defaults($year));}
        $applied=isset($accountPlan['interest_budget'])?Interest::calculate($accountPlan['interest_budget']):null;
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build($year-1,12,$area,0,'','informe_anio','','','',$profile,$area,$year);
        $constructionDocuments=$constructionFiles->versions($area,$year);
        require dirname(__DIR__).'/Views/finanzas/intereses_presupuesto.php';
    }
}
