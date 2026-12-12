<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$c=json_decode(file_get_contents(getenv('CARTERA_TEST_DB_CONFIG')),true,512,JSON_THROW_ON_ERROR);
if($c['host']!=='127.0.0.1'||(int)$c['port']!==13317||$c['database']!=='cartera_payroll_test')throw new RuntimeException('Solo base aislada.');
$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['database'],(int)$c['port']);
$db->query("INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) SELECT 1,'42100503','RENDIMIENTOS FINANCIEROS',1 WHERE NOT EXISTS(SELECT 1 FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux='42100503' AND activo=1)");
echo "OK: cuenta de inversiones disponible en fixture local.\n";
