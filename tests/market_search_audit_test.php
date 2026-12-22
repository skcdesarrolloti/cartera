<?php
require __DIR__.'/../app/autoload.php';
use App\Services\MarketDemandProfile;
use App\Services\MarketSearchAudit;
function checkAudit(bool $ok):void{if(!$ok)throw new RuntimeException('Error de auditoría');}
$unit=['barrio'=>'Manga','tipo'=>'Casa','modalidad'=>'mixta','intervalos'=>[['inicio'=>'2026-01-01','vigente'=>true]]];
$supply=MarketSearchAudit::supply(['inmuebles'=>[$unit,$unit]]);
$task=['id_busqueda'=>'a','creada'=>'2026-02-03 08:00:00','estado'=>['grupo'=>'perdida'],'cierre'=>['motivo'=>'Sin respuesta'],
'demanda'=>['barrios_pedidos'=>['Manga','Centro'],'tipo_inmueble'=>'Casa'],
'hitos'=>['tarea_creada'=>'2026-02-03 08:00:00','primera_cotizacion'=>'2026-02-03 10:00:00'],
'hitos_evidencia'=>['tarea_creada'=>['tipo_hora'=>'real'],'primera_cotizacion'=>['tipo_hora'=>'real']],
'attempts'=>[strtotime('2026-02-04 10:00:00 -0500')]];
$profile=['search'=>MarketDemandProfile::profile([$task,$task],false,null,null,$supply)];
$sample=$profile['search']['crosses'][0];
checkAudit($sample['count']===1&&$sample['listed'][0]==='Con publicación'&&$sample['match'][0]==='Por verificar');
checkAudit($sample['quote'][0]==='En 2 h o menos'&&$sample['follow'][0]==='En 8 h o menos');
$task['oferta_al_solicitar']=['verificada'=>true,'fecha'=>'2026-02-03','compatibles'=>0];
$task['attempts']=null;
$other=MarketSearchAudit::measure([$task],$sample,$supply);
checkAudit($other['match'][0]==='Sin compatible'&&$other['follow'][0]==='Historial pendiente');
$year=2026;$m=0;$cut=2;$sales=false;$line='arriendo';$selectedAdvisor=0;$months=App\Services\AdvisorReview::MONTHS;
$h=static fn($s)=>htmlspecialchars((string)$s);
$money=static fn($n)=>$n;
$to=static fn()=>'';$previousTrend=[];
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados_demanda.php';
$html=ob_get_clean();
checkAudit(substr_count($html,'id="demand-series"')===1&&str_contains($html,'id="audit-row"')&&str_contains($html,'id="cross-row"'));
echo "Auditoría y tablas dinámicas verificadas\n";
$task['responsable']=['id_empleado'=>77,'nombre'=>'Prueba'];
$task['attempts']=[];
$won=$task;
$won['id_busqueda']='b';
$won['estado']=['grupo'=>'entregada','comercial'=>'Entregado'];
$won['hitos']['primer_estudio']='2026-02-03 11:00:00';
$won['hitos_evidencia']['primer_estudio']=['tipo_hora'=>'real'];
$groups=MarketDemandProfile::profile([$task,$task,$won],false,null,null,$supply)['timingGroups'];
checkAudit($groups['all']['silent']['n']===1&&$groups[77]['won']['early']===1&&$groups['all']['won']['eligible']===0);
checkAudit($groups[77]['silent']['absent']===1&&$groups['all']['silent']['eligible']===1);
checkAudit(!str_contains($html,'Por consultor · 1 sin respuesta')&&substr_count($html,'<button type="button" data-trend=')===6);
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados_tiempos.php';
checkAudit(str_contains(ob_get_clean(),'Por consultor · 1 sin respuesta'));
$simulation=MarketDemandProfile::profile([$task,$task,$won],false,null,null,$supply)['scenario'];
checkAudit($simulation['all']['n']===2&&$simulation['all']['won']===1&&$simulation['all']['affected']==0);
$task['oferta_al_solicitar']['compatibles']=1;
$profile=['search'=>MarketDemandProfile::profile([$task,$task,$won],false,null,null,$supply)];
$simulation=$profile['search']['scenario'];
checkAudit($simulation['all']['affected']==1&&$simulation['all']['strict']==1&&$simulation['all']['base']['follow']===1);
checkAudit($simulation[77]['gap']['first']===2&&$simulation[77]['gap']['follow']===1);
ob_start();
require __DIR__.'/../app/Views/finanzas/partials/mercados_demanda.php';
checkAudit(str_contains(ob_get_clean(),'Simulación de negocios adicionales · 2 búsquedas'));
