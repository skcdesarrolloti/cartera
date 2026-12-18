<?php
declare(strict_types=1);
// Contrato entre cartera y Reportes gerenciales, en los dos sentidos. Sin red ni base de datos.
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{ReportesApi as Api,AdvisorWeekly as W,DashboardBudgetApi};
use App\Controllers\ReportesApiController as Server;

$n=0;$check=static function(bool $ok,string $why)use(&$n){$n++;if(!$ok)throw new RuntimeException($why);};

// --- Cliente hacia reportes: solo rutas registradas y con su método.
$check(str_starts_with(Api::url('presupuestos/list',['year'=>2027]),Api::URL.'?route=presupuestos%2Flist&year=2027'),'URL de consulta');
$check(Api::url('presupuestos/create',['year'=>2027],true)===Api::URL.'?route=presupuestos%2Fcreate','En POST los datos no van en la URL');
foreach([['otra/ruta',false],['presupuestos/create',false],['presupuestos/list',true]] as [$route,$write]){
    $failed=false;try{Api::url($route,[],$write);}catch(InvalidArgumentException){$failed=true;}
    $check($failed,"Se rechaza $route ".($write?'POST':'GET'));
}
$check(Api::valid(['success'=>true])&&Api::valid(['error'=>false])&&!Api::valid(['error'=>true])&&!Api::valid(['success'=>false])&&!Api::valid('x'),'Convenciones de éxito de reportes');
$check(DashboardBudgetApi::URL===Api::URL,'Un solo origen para reportes');

// Toda ruta de reportes escrita en el código de cartera está en el contrato.
$used=[];
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__).'/app',FilesystemIterator::SKIP_DOTS)) as $file){
    if($file->getExtension()!=='php')continue;
    $code=(string)file_get_contents($file->getPathname());
    if(preg_match_all("/'route'\s*=>\s*'([a-z0-9\/_-]+)'/",$code,$m))foreach($m[1] as $r)$used[$r]=basename($file->getPathname());
    if(preg_match("/in_array\(\\\$route,\[([^\]]+)\]/",$code,$m)&&preg_match_all("/'([a-z0-9\/_-]+)'/",$m[1],$mm))foreach($mm[1] as $r)$used[$r]=basename($file->getPathname());
}
foreach($used as $route=>$file)$check(isset(Api::RUTAS[$route]),"$file usa $route y no está en ReportesApi::RUTAS");
$check(count($used)>=10,'Se encontraron las rutas usadas en el código');

// Lista espejo en reportes, si el proyecto está al lado.
$catalog=dirname(__DIR__,2).'/reportes/backend/ApiCatalogo.php';
if(is_file($catalog)){
    preg_match("/'cartera'\s*=>\s*\[(.*?)\]/s",(string)file_get_contents($catalog),$m);
    preg_match_all("/'([a-z0-9\/_-]+)'/",$m[1]??'',$mm);
    $theirs=$mm[1];sort($theirs);$mine=array_keys(Api::RUTAS);sort($mine);
    $check($theirs===$mine,'ReportesApi::RUTAS coincide con ApiCatalogo::CONSUMIDORES[cartera] de reportes');
    $client=(string)file_get_contents(dirname($catalog).'/CarteraApi.php');
    preg_match('/const RUTAS\s*=\s*\[(.*?)\];/s',$client,$m);preg_match_all("/'([a-z0-9\/_-]+)'\s*=>/",$m[1]??'',$mm);
    foreach($mm[1] as $r)$check(isset(Server::RUTAS[$r]),"Reportes usa $r de cartera y no existe en ReportesApiController::RUTAS");
}

// --- API de cartera para reportes.
$key=str_repeat('k',32);
$repo=new class{
    public array $calls=[];
    public function indicatorAreas(int $y,int $m):array{$this->calls[]="areas $y-$m";return [3,1];}
    public function indicatorRows(int $y,int $m,?int $a):array{$this->calls[]="rows $y-$m-".($a??'todas');return [['indicador'=>'RECAUDO TOTAL','presupuesto'=>'10.00','resultado'=>($a??0).'.00']];}
    public function credits(int $y):array{return [['year'=>(string)$y,'month'=>'1','budget_count'=>'2.00','placed_count'=>'1.00','budget_value'=>'5.00','placed_value'=>'4.00']];}
    public function account(int $y,string $c):array{return ['nombre'=>"Cuenta $c",'filas'=>[]];}
    public function updatedAt(string $t):?string{return '2026-12-01 08:00:00';}
};
$call=static function(array $get,string $given='',string $method='GET')use($key,$repo){
    $_GET=$get;$server=new Server(App\Http\Request::fromGlobals(),static fn()=>$repo);
    return $server->respond((string)($get['ruta']??''),$method,$given,$key);
};
[$s,$b]=$call(['ruta'=>'catalogo']);
$check($s===200&&$b['ok']&&$b['version']===Server::VERSION&&isset($b['rutas']['compensacion/indicadores'])&&$b['consume_de_reportes']['rutas']===Api::RUTAS,'El catálogo no pide clave y publica las dos listas');
$check($call(['ruta'=>'nada'])[0]===404,'Ruta desconocida');
$check($call(['ruta'=>'compensacion/indicadores','anio'=>2026,'mes'=>1],$key,'POST')[0]===405,'Solo lectura');
$check($call(['ruta'=>'compensacion/indicadores','anio'=>2026,'mes'=>1],'otra')[0]===401,'Clave equivocada');
$check((new Server(App\Http\Request::fromGlobals()))->respond('compensacion/indicadores','GET','','')[0]===503,'Sin clave configurada responde 503 y reportes usa la base de datos');
$check($call(['ruta'=>'compensacion/indicadores','anio'=>2026,'mes'=>13],$key)[0]===422,'Mes inválido');
$check($call(['ruta'=>'financiero/resumen','anio'=>1990],$key)[0]===422,'Año inválido');
[$s,$b]=$call(['ruta'=>'compensacion/indicadores','anio'=>2026,'mes'=>11],$key);
$check($s===200&&array_column($b['por_area'],'area_id')===[3,1]&&$b['por_area'][0]['filas'][0]['resultado']==='3.00'&&$b['todas'][0]['resultado']==='0.00','Indicadores por área en el orden de la base y de todas las áreas');
$check($repo->calls===['areas 2026-11','rows 2026-11-3','rows 2026-11-1','rows 2026-11-todas'],'Una consulta por área y una total');
[$s,$b]=$call(['ruta'=>'financiero/resumen','anio'=>2026,'cuentas'=>'42100502,42100501'],$key);
$check($s===200&&$b['creditos'][0]['placed_value']==='4.00'&&$b['cuentas']['42100501']['nombre']==='Cuenta 42100501'&&$b['cuentas_actualizado']!==null,'Resumen financiero con cuentas');
$check($call(['ruta'=>'financiero/resumen','anio'=>2026,'cuentas'=>'4210;DROP'],$key)[0]===422,'Las cuentas solo aceptan dígitos');
$check($call(['ruta'=>'financiero/resumen','anio'=>2026,'cuentas'=>'1,2,3,4,5,6'],$key)[0]===422,'Máximo cinco cuentas');
$md=tempnam(sys_get_temp_dir(),'dbmd');file_put_contents($md,"host = x\nreportes_clave = abc123\n");
putenv('CARTERA_API_CLAVE');$check(Server::key($md)==='abc123','La clave se lee de db.md');
putenv('CARTERA_API_CLAVE=desde-variable');$check(Server::key($md)==='desde-variable','La variable de entorno tiene prioridad');
putenv('CARTERA_API_CLAVE');unlink($md);
$check(strlen(Server::huella())===12,'Huella de la API de cartera');

// --- Vista semanal: metas del acuerdo frente a presupuestos de reportes.
$plan=[5=>['deals'=>array_fill(1,12,2),'studies'=>array_fill(1,12,4)]];
$team=[5=>['name'=>'Asesora A']];
$budgets=[];
foreach(range(1,12) as $m){
    $budgets[]=['id_area'=>1,'id_tipo'=>9,'tipo_valor'=>'cantidad','id_empleado'=>5,'month'=>$m,'cantidad'=>'2'];
    $budgets[]=['id_area'=>1,'id_tipo'=>14,'tipo_valor'=>'cantidad','id_empleado'=>5,'month'=>$m,'cantidad'=>4];
    $budgets[]=['id_area'=>1,'id_tipo'=>9,'tipo_valor'=>'valor','id_empleado'=>5,'month'=>$m,'cantidad'=>0,'amount'=>9e6];
}
$check(W::reconcile($plan,$budgets,$team)===['diff'=>[],'extra'=>[]],'Acuerdo y reportes coinciden');
$budgets[2]['cantidad']=7;$budgets[]=['id_area'=>1,'id_tipo'=>9,'tipo_valor'=>'cantidad','id_empleado'=>77,'month'=>3,'cantidad'=>5];
$budgets[]=['id_area'=>2,'id_tipo'=>9,'tipo_valor'=>'cantidad','id_empleado'=>88,'month'=>3,'cantidad'=>5];
$r=W::reconcile($plan,$budgets,$team);
$check(count($r['diff'])===0&&$r['extra']===[77=>5],'Una meta en valor no se compara; otra área no cuenta');
$budgets[0]['cantidad']=3;
$r=W::reconcile($plan,$budgets,$team);
$check($r['diff']===[['id'=>5,'name'=>'Asesora A','metric'=>'deals','month'=>1,'plan'=>2,'api'=>3]],'Mes con meta distinta');
$r=W::reconcile([5=>['deals'=>array_fill(1,12,1)]],[],$team);
$check(count($r['diff'])===12&&$r['diff'][0]['api']===null,'Meta sin publicar en reportes');

echo "OK: $n comprobaciones del contrato con Reportes gerenciales.\n";
