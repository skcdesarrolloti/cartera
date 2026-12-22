<?php
require __DIR__.'/../app/autoload.php';
use App\Services\InventoryStrategy as S;
if(S::window(2027,0,'2026-12-21')!==['2027-01-01',null]||
   S::window(2026,11,'2026-12-21')!==['2026-11-01','2026-11-30']||
   S::window(2026,0,'2026-12-21')!==['2026-01-01','2026-12-21']||
   S::window(2028,2,'2028-03-01')!==['2028-02-01','2028-02-29'])throw new Exception('Ventana');
if(S::furnishing(null)!=='Sin confirmar'||S::furnishing(false)!=='Sin amoblar'||
   S::furnishing('Sí')!=='Amoblado'||S::furnishing('Parcial')!=='Parcial')throw new Exception('Mobiliario');
$span=['inicio'=>'2025-12-15','vigente'=>true];
if(S::age(['intervalos'=>[$span]],'2026-01-15')!==31||
   S::age(['intervalos'=>[$span,$span]],'2026-01-15')!==null||
   S::elapsed('2026-02-30','2026-04-01')!==null)throw new Exception('Vitrina');
$row=['_ID'=>1,'fecha_entrega'=>'2026-01-05','tipo_inmueble'=>'Casa','valor_canon'=>2000000,'destinacion'=>'Vivienda','estrato'=>5];
$plan=['year'=>2027,'area'=>'Arrendamientos','tipo_presupuesto'=>'Numero de negocios','tipo_valor'=>'cantidad','value'=>10];
$r=['ref'=>'abc','tipo'=>'Casa','barrio'=>'Centro','modalidad'=>'mixta','intervalos'=>[
    ['inicio'=>'2026-01-01','fin'=>'2026-01-08','motivo_fin'=>'Arrendado'],
    ['inicio'=>'2026-01-11','fin'=>'2026-01-22','motivo_fin'=>'Vendido']]];
$data=['inventoryPlan'=>['presupuestos'=>[['month'=>1]+$plan,['month'=>2]+$plan]],
    'inventoryDeals'=>['items'=>[['detalle'=>[$row,$row]]]],'current'=>['inmuebles'=>[$r,$r]]];
$s=S::build($data,2027,1,'2026-12-21');
if($s['uses']['Vivienda']['n']!==1||$s['uses']['Vivienda']['sum']!=2000000)throw new Exception('Uso');
if($s['plan']['rent']!=10||$s['high']!==1||count($s['exits'])!==1||$s['exits'][0]['days']!==11)throw new Exception('Unicidad y período');
if(S::build($data,2027,2,'2026-12-21')['types'])throw new Exception('Corte');
echo "OK inventario y retos\n";
