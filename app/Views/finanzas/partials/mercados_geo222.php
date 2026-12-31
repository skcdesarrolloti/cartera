<?php
$geoData=$closed&&!empty($search['count'])?$search:[];
$areas=$map222=$types222=$monthly222=$segments222=[];
$alt222=$unknown222=0;
foreach($geoData['crosses']??[] as $item){
    [$zone,$origin]=$item['area'];
    $areas[$zone]??=['direct'=>0,'note'=>0,'ad'=>0,'missing'=>0];
    $areas[$zone][$origin]+=$item['count'];
    $kind=$item['type'][0]??'Sin dato';
    $types222[$zone][$kind]=($types222[$zone][$kind]??0)+$item['count'];
    $keys=$item['districts']??[];
    $month222=substr($item['month'][0]??'',0,7);
    if(preg_match('/^\d{4}-\d{2}$/D',$month222)){
        $monthly222[$zone][$month222]=($monthly222[$zone][$month222]??0)+$item['count'];
        if(count($keys)===1&&$keys[0]!=='*'&&($item['type'][1]??'missing')!=='missing'){
            $key222=\App\Services\DistrictCoverage::key($zone).'|'.\App\Services\DistrictCoverage::key($kind);
            $segments222[$key222]??=['zone'=>$zone,'type'=>$kind,'months'=>[]];
            $segments222[$key222]['months'][$month222]=($segments222[$key222]['months'][$month222]??0)+$item['count'];
        }
    }
    if(count($keys)>1)$alt222+=$item['count'];
    elseif(!$keys||$keys[0]==='*')$unknown222+=$item['count'];
    else $map222[$keys[0]]=($map222[$keys[0]]??0)+$item['count'];
}
uasort($areas,static fn($a,$b)=>array_sum($b)<=>array_sum($a));
$geoUnits=$geoData['behavior']['concentration']??[];
$geoTabs=['context'=>'Generalidades','zones'=>'Concentración histórica','change'=>'Evolución territorial','map'=>'Mapa de demanda','units'=>'Concentración por inmueble','stock'=>'Demanda e inventario','ahead'=>'Anticipación territorial'];
$geoPending=!$closed?'El período aún no tiene cierre.':(($search['count']??null)===0?'Sin búsquedas en este período.':'Falta conciliar las búsquedas de la API.');
?>
<style>
#trend-geo [hidden]{display:none!important}
#trend-geo [data-geo222]{border:1px solid #c0d9e1;background:white;color:#13486a;padding:8px 12px;border-radius:7px}
#trend-geo [data-geo222][aria-pressed=true]{background:#104e78;color:white}
#trend-geo .geo-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:12px;margin:14px 0}
#trend-geo .geo-facts div{background:#eff6fa;border-radius:8px;padding:14px;line-height:1.5}
#trend-geo .geo-facts strong{display:block;color:#006961;margin-bottom:5px}
#trend-geo .scroll{max-height:480px;overflow:auto}
#trend-geo .geo-bar{display:block;height:5px;background:#07847a;border-radius:5px;margin-top:5px}
</style>
<h3>2.2.2 · Concentración geográfica · <?= $h($label) ?> · <?= $h($range) ?> <?= $year ?></h3>
<nav aria-label="Detalle del 2.2.2" style="flex-wrap:wrap;gap:6px">
<?php $index222=0;foreach($geoTabs as $code222=>$caption222): ?>
<button type="button" data-geo222="<?= $code222 ?>" aria-controls="geo222-<?= $code222 ?>" aria-pressed="<?= $code222==='context'?'true':'false' ?>">2.2.2.<?= ++$index222 ?> <?= $caption222 ?></button>
<?php endforeach ?>
</nav>
<?php if(!$geoData && $closed): ?><p class="warn"><?= $geoPending ?></p><?php endif ?>
<div id="geo222-context" data-panel222>
<div class="geo-facts">
<div><strong>¿Qué medimos?</strong>Cómo se distribuyen las búsquedas únicas entre barrios y grupos de barrios que el cliente acepta.</div>
<div><strong>¿Para qué?</strong>Identificar dónde conviene revisar la oferta antes de invertir en publicidad o solicitar captaciones.</div>
<div><strong>¿Qué incluye?</strong>La línea y los meses cerrados seleccionados. Se prioriza la ficha del cliente, luego las notas y por último el anuncio consultado.</div>
<div><strong>¿Cómo lo usa Mercadeo?</strong>Permite distinguir si el interés se reparte entre varios inmuebles del barrio o se concentra en una sola ficha.</div>
</div>
<?php if($geoData): ?>
<p><strong><?= $number($geoData['count']) ?> búsquedas únicas</strong> · <?= $number(array_sum($map222)) ?> con una zona · <?= $number($alt222) ?> con alternativas · <?= $number($unknown222) ?> sin zona específica.</p>
<?php endif ?>
</div>
<div id="geo222-zones" data-panel222 hidden>
<p>Una búsqueda cuenta una vez. Los barrios alternativos permanecen juntos. La ubicación del anuncio es una pista y requiere confirmación.</p>
<?php if($areas): ?>
<div class="scroll"><table data-guide="geo"><thead><tr><th>Barrio o alternativas</th><th>Búsquedas</th><th>Del total</th><th>Declaradas</th><th>Por notas</th><th>Por anuncio</th><th>Sin dato</th><th>Tipo más frecuente</th></tr></thead><tbody>
<?php foreach($areas as $zone=>$counts): $peak=max($types222[$zone]); ?>
<tr><td class="wrap"><?= $h((string)$zone) ?></td><td><?= $number(array_sum($counts)) ?></td><td><?= $shareOf(array_sum($counts),$geoData['count']) ?><span class="geo-bar" style="width:<?= 100*array_sum($counts)/array_sum(reset($areas)) ?>%"></span></td>
<?php foreach($counts as $qty):?><td><?= $number($qty) ?></td><?php endforeach ?><td class="wrap"><?= $h(implode(' / ',array_keys($types222[$zone],$peak,true))) ?> (<?= $peak ?>)</td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?>
</div>
<div id="geo222-change" data-panel222 hidden>
<p>Compara búsquedas por mes de la última tarea. El cambio corresponde al último mes frente al anterior. Para comparar varios meses selecciona «Todo el año».</p>
<?php if($monthly222): $timeline222=[];for($i222=$m?:1;$i222<=($m?:$cut);$i222++)$timeline222[]=sprintf('%04d-%02d',$year,$i222); ?>
<div class="scroll"><table><thead><tr><th>Barrio o alternativas</th><?php foreach($timeline222 as $date222): ?><th><?= $date222 ?></th><?php endforeach ?><th>Cambio</th></tr></thead><tbody>
<?php foreach($areas as $zone=>$_counts222): $values222=array_replace(array_fill_keys($timeline222,0),$monthly222[$zone]??[]); $last222=end($values222); ?>
<tr><td><?= $h((string)$zone) ?></td><?php foreach($values222 as $qty222): ?><td><?= $qty222 ?></td><?php endforeach ?><td><?= count($values222)>1?sprintf('%+d',$last222-prev($values222)):'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php endif ?>
</div>
<div id="geo222-map" data-panel222 hidden>
<p>El mapa usa únicamente búsquedas con una zona. Las alternativas se conservan en Concentración histórica. Selecciona el nombre de un barrio en la lista para ampliarlo y consultar sus unidades cotizables. El color mide búsquedas del período. La oferta corresponde al corte actual. Sin coincidencia muestra las zonas que faltan por ubicar.</p>
<p><a id="coverage222" class="btn" target="_blank" rel="noopener noreferrer" href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?<?= $h(http_build_query(['tab'=>'mapa_barrios','line'=>$line,'year'=>(int)$year,'month'=>(int)$m,'month_to'=>(int)($m?:$cut)])) ?>">Abrir Mapa de cobertura en Comercial ↗</a></p>
<p><small>Acceso temporal en otra pestaña. Aquí se conservan la operación, el período y el rango de demanda. Comercial muestra el inventario actual con sus propios filtros.</small></p>
<?php if($map222): ?>
<div data-report-market="mapa" data-zones222="<?= $h(json_encode($map222,JSON_UNESCAPED_UNICODE)) ?>">Consultando cartografía de barrios…</div>
<?php elseif($geoData): ?><p>Sin búsquedas de zona única para ubicar.</p><?php endif ?>
</div>
<div id="geo222-units" data-panel222 hidden>
<p>¿Cuánto interés concentra el anuncio más consultado del barrio? <button type="button" class="deal-question" popovertarget="geo222-help" aria-label="Explicar concentración por inmueble">?</button></p>
<div id="geo222-help" class="deal-note" popover>Búsquedas distintas del anuncio líder divididas por búsquedas que consultaron alguna ficha identificada en ese barrio. Se excluyen las cotizaciones sin consulta. Si hay empate se muestra un ejemplo. Por verificar indica un código comercial ausente o ambiguo. Una sola consulta da 100 % y aporta evidencia insuficiente.<p><button type="button" popovertarget="geo222-help">Cerrar</button></p></div>
<p>Se usa el barrio de la ficha. Cada búsqueda cuenta una vez por barrio, aunque visite varios anuncios. Puede aparecer en más de un barrio. Las filas no se suman.</p>
<?php if($geoUnits): ?>
<div class="scroll"><table data-guide="geoUnits"><thead><tr><th>Barrio</th><th>Búsquedas con ficha</th><th>Inmuebles</th><th>Código del inmueble líder</th><th>Tipo</th><th>Búsquedas del líder</th><th>Concentración</th></tr></thead><tbody>
<?php foreach($geoUnits as $g): ?>
<tr><td><?= $h($g['zone']) ?></td><td><?= $number($g['total']) ?></td><td><?= $number($g['units']) ?></td><td><?= $g['code']!==null?'#'.$h($g['code']):'Por verificar' ?><?= $g['ties']>1?' · empate entre '.$g['ties']:'' ?></td><td><?= $h($g['type']) ?></td><td><?= $number($g['n']) ?></td><td><?= $shareOf($g['n'],$g['total']) ?><span class="geo-bar" style="width:<?= 100*$g['n']/$g['total'] ?>%"></span></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php elseif($geoData): ?><p>Sin referencias conciliadas con barrio para calcular la concentración.</p><?php endif ?>
</div>
<?php require __DIR__.'/territorial222.php'; ?>
<p>El diagnóstico se consulta aquí. Registra responsables, fechas y tareas en <a id="geoActions222" href="#acciones-mercadeo">Acciones de Mercadeo · Estrategias y tareas</a>.</p>
<script>
(()=>{
 const root=document.getElementById('trend-geo'),buttons=root.querySelectorAll('[data-geo222]')
 root.querySelector('#geoActions222').addEventListener('click',()=>{
   const url=new URL(location.href)
   url.searchParams.delete('actions')
   history.replaceState(history.state,'',url)
 })
 function choose(b,save){
   for(const btn of buttons)btn.setAttribute('aria-pressed',String(btn===b))
   for(const pane of root.querySelectorAll('[data-panel222]'))pane.hidden=pane.id!==b.getAttribute('aria-controls')
   root.dispatchEvent(new CustomEvent('geoSelection',{detail:b.dataset.geo222}))
   const urls=[...document.querySelectorAll('#comportamiento nav a[href*="trend=1"]')]
   if(save)urls.push(null)
   for(const a of urls){
     const u=new URL(a?a.href:location.href)
     u.searchParams.set('geo222',b.dataset.geo222)
     if(a)a.href=u.href
     else history.replaceState(history.state,'',u)
   }
 }
 const initial=new URL(location.href).searchParams.get('geo222')
 for(const b of buttons){
   b.addEventListener('click',()=>choose(b,true))
   if(b.dataset.geo222===initial)choose(b,false)
 }
})()
</script>
