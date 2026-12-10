<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$c=json_decode(file_get_contents(getenv('CARTERA_TEST_DB_CONFIG')),true,512,JSON_THROW_ON_ERROR);
if($c['host']!=='127.0.0.1'||(int)$c['port']!==13317||$c['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base aislada.');
$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],$c['port']);$db->set_charset('utf8mb4');
foreach(['41559501'=>'COMISION ADMON INMUEBLES','41559502'=>'COMISION POR CORRETAJE DE INMUEBLE','41559503'=>'COMISION VENTA DE INMUEBLES','41550506'=>'VENTA DE EDIFICACIONES','41559506'=>'AVALUOS']as$code=>$name){
 $s=$db->prepare('SELECT id FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux=? AND activo=1 LIMIT 1');$s->bind_param('s',$code);$s->execute();$id=$s->get_result()->fetch_assoc()['id']??null;
 if(!$id){$s=$db->prepare('INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo)VALUES(1,?,?,1)');$s->bind_param('ss',$code,$name);$s->execute();$id=$db->insert_id;}
 $s=$db->prepare('INSERT INTO cuentas_proyeccion_mensual(catalogo_id,anio,mes,presupuesto,resultado)VALUES(?,?,?,999999,?) ON DUPLICATE KEY UPDATE resultado=VALUES(resultado)');
 for($y=2091;$y<=2095;$y++)for($m=1;$m<=12;$m++){$v=((string)$code==='41559501'?100000.:20000.)+($y-2091)*1000+$m*100;$s->bind_param('iiid',$id,$y,$m,$v);$s->execute();}
}
echo "Fixture sintética de ingresos preparada en base aislada (2091–2095).\n";
