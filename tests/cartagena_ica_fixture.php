<?php
declare(strict_types=1);
require __DIR__.'/income_forecast_fixture.php';
$code='51150505';$name='INDUSTRIA Y COMERCIO';
$s=$db->prepare('SELECT id FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux=? AND activo=1 LIMIT 1');$s->bind_param('s',$code);$s->execute();
if(!$s->get_result()->num_rows){$s=$db->prepare('INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo)VALUES(1,?,?,1)');$s->bind_param('ss',$code,$name);$s->execute();}
echo "Cuenta ICA preparada solo en base aislada.\n";
