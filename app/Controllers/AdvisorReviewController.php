<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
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
    public function handle():void
    {
        header('Cache-Control: private, no-store');
        $db=Database::connection();
        if(empty($_SESSION['cartera_auth']['ok'])){http_response_code(403);echo 'Inicia sesión en Gestión Financiera para consultar las evaluaciones.';return;}
        $area=FinancialAreaScopeService::forcedAreaId((new AreaRepository($db))->allReadOnly());
        $get=function(string $key)use($db,$area){
            $s=$db->prepare('SELECT archivo FROM finanzas_informe_asesor_archivos WHERE area_id=? AND anio=2027 AND clave=?');
            $s->bind_param('is',$area,$key);$s->execute();return $s->get_result()->fetch_row()[0]??'';
        };
        $team=json_decode($get('plan'),true);
        if(!$team){http_response_code(404);echo 'No hay informe anual en esta área.';return;}
        $r=$this->request;$download=(string)$r->query('annual','');
        if($download!==''){
            if(!isset($team[$download])&&!in_array($download,['equipo','mercadeo','operativo'],true)){http_response_code(404);return;}
            $this->pdf($get($download),'SKC-2027-'.$download);return;
        }
        $base=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/');
        $url=$base.self::PATH;
        $view=(string)$r->query('view','annual');$id=(int)$r->query('advisor',array_key_first($team));
        $year=(int)$r->query('year',$r->query('advisor')!==null||StrategicObjectivesService::closedMonth(2027)>0?2027:2026);
        $m=(int)$r->query('month',$view==='month'?max(1,StrategicObjectivesService::closedMonth($year)):1);
        if(!isset($team[$id])||!in_array($year,[2026,2027],true)||!isset(Review::MONTHS[$m])||!in_array($view,['annual','month','marketing'],true)){http_response_code(400);echo 'Filtro inválido.';return;}
        $csrf=$_SESSION['advisor_review_csrf']??=bin2hex(random_bytes(32));
        $error=$message='';
        $sidebarSections=(new DashboardSidebarMenuBuilder())->build(2026,12,$area,0,'','informe_anio','','','','niif',$area,2027);
        if($view==='month'){
            $s=$db->prepare('SELECT version,contenido FROM finanzas_informe_asesor_mes WHERE area_id=? AND anio=? AND mes=? AND asesor=? ORDER BY version DESC');
            $s->bind_param('iiii',$area,$year,$m,$id);$s->execute();
            $versions=$s->get_result()->fetch_all(MYSQLI_ASSOC);
            $version=(int)($versions[0]['version']??0);
            $last=json_decode($versions[0]['contenido']??'{}',true);
            if($r->query('pdf')!==null){
                foreach($versions as $v)if((int)$v['version']===(int)$r->query('pdf')){
                    $this->pdf(AdvisorMonthlyPdf::render(json_decode($v['contenido'],true)),"SKC-$year-$m-$id-v".$v['version']);return;
                }
                http_response_code(404);return;
            }
            $closed=$m<=StrategicObjectivesService::closedMonth($year);
            $scope="$area-$year-$m-$id";
            $post=$r->method()==='POST';
            $fields=['Observaciones','Recomendaciones','Compromiso, responsable y próxima revisión'];
            $notes=[];
            foreach($fields as $j=>$field)$notes[$field]=$post?trim((string)$r->post('note'.$j,'')):($last['notes'][$field]??'');
            $nonce=$post?(string)$r->post('nonce',''):bin2hex(random_bytes(16));
            $stored=$_SESSION['advisor_reviews'][$nonce]??null;
            if($post&&(!hash_equals($csrf,(string)$r->post('csrf',''))||($stored['scope']??null)!==$scope)){
                http_response_code(409);echo 'La sesión venció. Vuelve atrás y conserva tus observaciones antes de actualizar.';return;
            }
            if(!$post){
                $t=[];$a=[];$source='Plan anual de referencia';
                if($year===2027)foreach($team[$id]['targets'] as $k=>$arr)$t[$k]=$arr[$m-1];
                if($year===2027||$id<900000000){
                    try{
                        $remote=[];
                        foreach((new DashboardBudgetApi())->budgets($year) as $row){
                            if((int)$row['id_area']!==1||(int)$row['id_empleado']!==$id||(int)$row['month']!==$m||$row['tipo_valor']!=='cantidad')continue;
                            $k=(int)$row['id_tipo'];if(!in_array($k,[3,5,9,14],true))continue;
                            if(isset($remote[$k]))throw new \RuntimeException();
                            $remote[$k]=(int)$row['cantidad'];
                        }
                        $t=$remote;$source='Dashboard comercial · Arrendamientos';
                    }catch(\Throwable){$source=$year===2027?'Referencia anual guardada. No se pudo actualizar el dashboard.':'Presupuesto pendiente de consulta';}
                    if($closed)$a=Review::actual($year,$m,$id);
                }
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
                $data=['name'=>$team[$id]['name'],'period'=>Review::MONTHS[$m].' '.$year,'date'=>$date,'metrics'=>$metrics,'kpi'=>Review::indicators($a,$t),'targetRate'=>Review::pct($t[9]??null,$t[14]??null),'actual'=>$a,'source'=>$source];
                $_SESSION['advisor_reviews'][$nonce]=['scope'=>$scope,'data'=>$data,'version'=>$version];
                $_SESSION['advisor_reviews']=array_slice($_SESSION['advisor_reviews'],-24,null,true);
            }else{
                $data=$stored['data'];
                if(!$closed||!$data['actual'])$error='Faltan resultados de un mes cerrado.';
                elseif($stored['version']!==$version)$error='Existe una versión posterior. Copia tus notas antes de volver a consultar.';
                elseif(max(array_map('mb_strlen',$notes))>1200||!$notes[$fields[0]]||!$notes[$fields[1]])$error='Completa observaciones y recomendaciones, máximo 1200 caracteres por campo.';
                else{
                    $next=$version+1;$json=json_encode($data+['notes'=>$notes],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
                    try{
                        $s=$db->prepare('INSERT INTO finanzas_informe_asesor_mes(area_id,anio,mes,asesor,version,contenido) VALUES(?,?,?,?,?,?)');
                        $s->bind_param('iiiiis',$area,$year,$m,$id,$next,$json);$s->execute();
                        header('Location: '.$url.'?view=month&advisor='.$id.'&year='.$year.'&month='.$m.'&saved='.$next.'#documentos',true,303);return;
                    }catch(\Throwable){$error='No se guardó la evaluación. Conserva las notas y comprueba si otra persona guardó antes.';}
                }
            }
        }
        if($view==='marketing'){
            $record=(new BudgetAccountAnalysisRepository($db))->latestByYear($area,2027)['51951505']??[];
            $ads=Review::ads($record);
        }
        require dirname(__DIR__).'/Views/finanzas/informe_asesores.php';
    }
}
