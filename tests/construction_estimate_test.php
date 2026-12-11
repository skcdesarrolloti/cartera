<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{ConstructionEstimateService as Construction,FinancingDecisionService as Decision,InterestBudgetService as Interest};
$checks=0;function check($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
$row=['id'=>'room','location'=>'Piso ejemplo','description'=>'Espacio interior de prueba','category'=>'residential','unit'=>'m2','quantity'=>10,'unit_price'=>100,'included'=>true,'source'=>'Hipótesis sintética','observations'=>'Sin duplicar cubierta'];
$c=Construction::defaults();$c['rows']=[$row];$c=Construction::validate($c);$r=Construction::calculate($c);check($r['total']===1230.&&$r['known_direct']===1000.,'Direct cost plus independent 5, 8, 10 percent provisions');
$c['adjustment_pct']=10;$r=Construction::calculate($c);check($r['total']===1353.,'Price adjustment precedes provisions without compounding provisions');
$void=$row;$void['id']='void';$void['category']='void';$void['quantity']=99;$void['unit_price']=999;$c['rows'][]=$void;$c=Construction::validate($c);check($c['rows'][1]['included']===false&&Construction::calculate($c)['total']===1353.,'Ventilation voids never charge floor area even if submitted included');
$extra=$row;$extra['id']='equipment';$extra['category']='additional';$extra['unit']='unit';$extra['quantity']=1;$extra['unit_price']=null;$extra['description']='Equipo por cotizar';$c['rows'][]=$extra;$r=Construction::calculate($c);check($r['total']===null&&$r['known_estimate']===1353.&&count($r['missing'])===1,'Unknown equipment is not zero or a falsely complete estimate');
$request=Decision::defaults();$request['purpose']='construction';$request['investment_cost']=50;$request['construction']=$c;$normalized=Decision::validate($request);check($normalized['investment_cost']===50.,'Unlinked estimate cannot overwrite investment value');
$request['construction']['use_as_investment']=true;$normalized=Decision::validate($request);check($normalized['investment_cost']===1353.,'Explicit link uses known preliminary investment');$a=Decision::analyze($normalized,[],null);check(in_array('Resolver partidas pendientes de la estimación de construcción antes de recomendar una financiación',$a['missing'],true),'Incomplete building estimate prevents definitive finance recommendation');
$cfg=Interest::defaults(2027);$cfg['financing_request']=$normalized;$cfg['loans_status']='none';$cfg['owners_status']='none';$cfg['selected_quote']=null;$r=Interest::calculate(Interest::validate($cfg));check($r['known_annual']===0.&&$r['annual']===null&&$r['groups']['new']['known'][1]===0.,'Construction is investment analysis, never interest expense or automatic borrowing');
$bad=$c;$bad['rows'][]=$row;try{Construction::validate($bad);check(false,'Duplicate ID rejected');}catch(InvalidArgumentException){check(true,'Duplicate ID rejected');}
$blank=Construction::calculate(Construction::defaults());check($blank['known_estimate']===null&&$blank['total']===null,'Empty estimate cannot masquerade as zero project cost');
echo "OK: $checks comprobaciones de áreas, provisiones, partidas pendientes y vínculo de inversión.\n";
