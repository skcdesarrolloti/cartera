<?php
declare(strict_types=1);
// 4.4 · Cierre mensual de las 16 firmas. Con CARTERA_TEST_DB_CONFIG (base temporal local, puerto 13317) prueba también el guardado.
require __DIR__.'/../app/autoload.php';
use App\Services\CompetitionClose as C;
$checks=0;
function okClose(bool $v,string $why){global $checks;$checks++;if(!$v)throw new RuntimeException($why);}
function failsClose(callable $f,string $why){try{$f();}catch(InvalidArgumentException|RuntimeException $e){okClose(true,$why);return $e->getMessage();}okClose(false,$why);}

// Diciembre real, reconstruido como CSV.
$real=json_decode(file_get_contents(__DIR__.'/../app/Data/competencia/2026-12-29.json'),true,512,JSON_THROW_ON_ERROR);
$csv=static function(array $rows):string{
    $s=fopen('php://temp','r+');fputcsv($s,[...C::HEADER,...C::EXTRAS],';','"','');
    foreach($rows as $r)fputcsv($s,[C::SOURCES[$r[0]][0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6]??'',$r[7]??'',...array_map(static fn($k)=>$r[8][$k]??'',C::EXTRAS)],';','"','');
    rewind($s);return stream_get_contents($s);
};
$dec=C::parse($csv($real));
okClose(count($dec['rows'])===4489,'Diciembre: 4.489 referencias');
$byOp=array_count_values(array_column($dec['rows'],1));
okClose($byOp['Arriendo']===1361&&$byOp['Venta']===3128,'1.361 arriendos y 3.128 ventas');
okClose(count(array_unique(array_column($dec['rows'],0)))===16,'16 firmas');
$lots=array_filter($dec['rows'],static fn($r)=>$r[1]==='Arriendo'&&$r[3]==='Mamonal'&&$r[4]==='Lote');
okClose(count($lots)===7&&count(array_filter($lots,static fn($r)=>$r[6]>0&&$r[7]>0))===5,'Lotes de Mamonal: 7 y 5 pares');
$norm=static function(array $rows){$rows=array_map('json_encode',$rows);sort($rows);return $rows;};
okClose($norm(array_map(static fn($r)=>array_slice($r,0,8),$dec['rows']))===$norm(array_map(static fn($r)=>array_slice($r,0,8),$real)),'Los datos no cambian al importarlos');

// Archivos con errores
$h=implode(';',C::HEADER)."\n";
foreach(['a;b'."\n",$h,$h."Otra;Venta;1;x;Casa;https://a.co/1;1;1\n",$h."Asesorar;Venta;1;x;Casa\n","\xff\xfe".$h] as $bad)failsClose(fn()=>C::parse($bad),'Se rechaza el archivo');
$x=C::parse($h."Asesorar;Venta;1;;Casa;https://a.co/1;100;10\nAsesorar;Venta;1;;Casa;https://a.co/1;100;10\nAsesorar;Venta;1;;Casa;https://a.co/2;100;10\nAsesorar;Venta;2;;Casa;http://a.co/2;100;10\nAsesorar;Arriendo;1;;Casa;https://a.co/1;;\n");
okClose(count($x['rows'])===2&&$x['tally']['0|Venta']['duplicates']===1&&$x['tally']['0|Venta']['conflicts']===['1']&&count($x['tally']['0|Venta']['rejected'])===1,'Duplicado, código por conciliar y rechazo van aparte');
okClose($x['rows'][0][3]==='Sin Precisar'&&$x['rows'][1][6]===null,'Lo desconocido queda vacío');

// Los 32 controles
$ch=implode(';',C::CONTROL)."\n";
$src=static fn(string $l)=>C::sources($ch.$l);
$rows=$h."Asesorar;Venta;1;Manga;Casa;https://asesorarinmobiliaria.com/1;100;10\nGrupo Arenas;Venta;9;Manga;Casa;https://arenasinmobiliaria.co/9;100;10\n";
$p=C::parse($rows);
$s=$src("Asesorar;Venta;2027-01-31;1;100;100;completo;https://evidencia;\nAsesorar;Arriendo;2027-01-31;0;1;1;completo;https://evidencia;\nGrupo Arenas;Venta;2027-01-31;1;1;100;completo;https://evidencia;\nSaher;Venta;;;;;sin_acceso;;El sitio no abrió\n");
$k=C::controls($p['rows'],$p['tally'],$s,null);
okClose(count($k)===32&&C::counts($k)===['green'=>2,'amber'=>1,'red'=>29],'32 estados');
okClose($k['0|Venta']['state']==='green'&&$k['0|Arriendo']['state']==='green','Un cero solo vale con el catálogo completo');
okClose($k['1|Venta']['state']==='amber'&&str_contains($k['1|Venta']['why'],'1 de 100 páginas'),'Una de cien páginas es cobertura incompleta');
okClose($k['7|Venta']['state']==='red'&&str_contains($k['7|Venta']['why'],'Sin acceso. El sitio no abrió'),'Sin acceso: sin dato y con motivo');
$less=C::controls($p['rows'],$p['tally'],$src("Asesorar;Venta;2027-02-28;1;1;;completo;https://e;\n"),['rows'=>$p['rows'],'controls'=>$k]);
okClose($less['0|Venta']['state']==='amber'&&str_contains($less['0|Venta']['why'],'Pasó de 100 a 1'),'La caída de páginas frena la comparación');
$other=C::controls(C::parse(str_replace('asesorarinmobiliaria.com','otra.com',$rows))['rows'],$p['tally'],$s,['rows'=>$p['rows'],'controls'=>$k]);
okClose($other['0|Venta']['state']==='amber'&&str_contains($other['0|Venta']['why'],'Cambió la fuente'),'Cambio de fuente');
$b=C::blocked($k);okClose(!isset($b['0|Venta'])&&isset($b['1|Venta'],$b['7|Venta'])&&isset(C::blocked(null)['2|Venta'])&&!isset(C::blocked(null)['0|Venta']),'Lo parcial no mide movimientos');
failsClose(fn()=>$src("Asesorar;Venta;2027-02-30;1;1;1;completo;x;\n"),'Fecha inexistente');
failsClose(fn()=>$src("Asesorar;Venta;;1;1;1;todo;x;\n"),'Alcance desconocido');

// Reintento de una sola firma
$m=C::merge(['rows'=>$p['rows'],'tally'=>$p['tally'],'sources'=>$s],C::parse($h."Grupo Arenas;Venta;10;Manga;Casa;https://arenasinmobiliaria.co/10;100;10\n"),[]);
okClose(array_column($m['rows'],2)===['1','10']&&isset($m['tally']['0|Venta'],$m['sources']['0|Venta']),'Cambia una fuente y conserva las demás');
$pub=C::published([['date'=>'2026-12-29','rows'=>[1]]],[['date'=>'2027-01-31','rows'=>[2]],['date'=>'2026-12-30','rows'=>[3]]]);
okClose(array_column($pub,'date')===['2027-01-31','2026-12-30'],'Un solo corte por mes');
okClose(str_contains(C::due('2027-01-27',['2026-12']),'Verificar')&&str_contains(C::due('2027-01-31',['2026-12']),'32 controles')&&str_contains(C::due('2027-02-02',['2026-12']),'2027-01')&&str_contains(C::due('2027-02-02',['2027-01']),'Sin tareas'),'Calendario del cierre');

$config=getenv('CARTERA_TEST_DB_CONFIG');
if($config&&is_file($config)){
    $cfg=json_decode(file_get_contents($config),true,512,JSON_THROW_ON_ERROR);
    if($cfg['host']!=='127.0.0.1'||(int)$cfg['port']!==13317||!str_starts_with($cfg['database'],'cartera_')||!str_ends_with($cfg['database'],'_test'))throw new RuntimeException('Solo la base temporal local.');
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $db=new mysqli($cfg['host'],$cfg['user'],$cfg['pass'],'',(int)$cfg['port']);$db->set_charset('utf8mb4');
    $db->query('CREATE DATABASE IF NOT EXISTS '.$cfg['database'].' CHARACTER SET utf8mb4');$db->select_db($cfg['database']);
    $store=new App\Repositories\CompetitionCuts($db,random_int(1000,2000000000));
    $none=static fn()=>null;$all=$csv($real);
    $id=$store->prepare('2026-12-29',$all,'',false,7,$none);
    okClose($store->prepare('2026-12-29',$all,'',false,7,$none)===$id&&count($store->history())===1,'Repetir el mismo archivo no duplica');
    okClose($store->approved()===[],'Sin aprobar no se publica');
    okClose(str_contains(failsClose(fn()=>$store->decide($id,'aprobar',true,'Primer corte',7),'Quien prepara no aprueba'),'distinta'),'Aprueba otra persona');
    failsClose(fn()=>$store->decide($id,'aprobar',false,'',9),'Parcial sin confirmar');
    $store->decide($id,'aprobar',true,'Primer corte en paralelo',9);
    $pub=$store->approved();okClose(count($pub)===1&&count($pub[0]['rows'])===4489&&count($pub[0]['blocked'])===32,'Publica los 4.489 con las exclusiones visibles');
    $id2=$store->prepare('2026-12-29',$h."Saher;Venta;77;Manga;Casa;https://inmobiliariasaher.com/77;100;10\n",'',true,7,$none);
    okClose($id2!==$id&&count($store->approved()[0]['rows'])===4489,'La corrección no reemplaza hasta aprobarse');
    $store->decide($id2,'aprobar',true,'Corrección de Saher',9);
    okClose(count($store->approved()[0]['rows'])===4489-7+1,'Reintento de una firma');
    $store->decide($id2,'revertir',false,'Archivo equivocado',9);
    okClose(count($store->approved()[0]['rows'])===4489&&count($store->history())===2,'Al revertir vuelve el anterior y queda la historia');
    failsClose(fn()=>$store->decide($id2,'aprobar',true,'Otra vez no',9),'Lo revertido no se aprueba de nuevo');
    failsClose(fn()=>$store->prepare('2999-01-31',$all,'',false,7,$none),'Fecha futura');
    echo 'Con base de datos. ';
}
echo "OK cierre de competencia · $checks comprobaciones\n";
