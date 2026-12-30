<?php
$pages34=['Generalidades','Valoración comercial','Inmuebles comparables','Competitividad del precio','Preparación comercial','Condiciones de comercialización','Diagnóstico integral por inmueble','Tabla dinámica'];
?>
<style>
#panel34 [hidden]{display:none!important}
#panel34 nav,#panel34 .filters34{display:flex;gap:7px;flex-wrap:wrap;align-items:end;margin:14px 0}
#panel34 button,#panel34 select,#panel34 input{font:inherit;color:#163958;border:1px solid #bad1df;border-radius:8px;background:white;padding:9px;max-width:100%}
#panel34 button{cursor:pointer;background:#eff5fa;font-weight:600}
#panel34 button[aria-pressed=true]{background:#006d65;color:white;border-color:#006d65}
#panel34 button:hover{border-color:#00766c}
#panel34 label{display:grid;gap:4px;font-weight:600;max-width:100%}
#panel34 .guide34{border-left:4px solid #00766c;background:#eef7f7;padding:14px;margin:12px 0;line-height:1.55}
#panel34 .guide34 p{margin:5px 0}
#panel34 summary{cursor:pointer;font-weight:600}
#panel34 .scroll{max-height:510px;overflow:auto}
#panel34 th,#panel34 td{vertical-align:middle}
#panel34 button.help34{border-radius:50%;background:white;color:#075985;padding:1px 6px;margin-left:5px;font-size:14px}
#panel34 .badge34{display:inline-block;border-radius:6px;padding:4px 8px;background:#fff2cd;color:#694900}
#panel34 .ok34{background:#ddf6ef;color:#065d51}
#panel34 .off34{background:#ffe8e8;color:#922433}
#panel34 .links34{display:flex;flex-wrap:wrap;gap:14px;margin:14px 0}
</style>
<div id="panel34" data-date="<?= $h($live['date']??'') ?>">
<nav aria-label="Tipo de negocio en valoración">
<button type="button" data-line34="arriendo">Arriendos</button>
<button type="button" data-line34="venta">Ventas</button>
</nav>
<p data-scope34></p>
<nav aria-label="Valoración y preparación del inmueble">
<?php foreach($pages34 as $i34=>$name34): ?>
<button type="button" data-tab34="<?= $i34+1 ?>">3.4.<?= $i34+1 ?> <?= $h($name34) ?></button>
<?php endforeach ?>
</nav>
<div data-guide34 class="guide34"></div>
<div data-filters34 class="filters34" hidden>
<?php foreach(['zone'=>'Barrio','type'=>'Tipo','level'=>'Estrato','use'=>'Destinación','furnished'=>'Amoblamiento','range'=>'Área (m²)','status'=>'Cotización'] as $key34=>$label34): ?>
<label><?= $label34 ?><select data-filter34="<?= $key34 ?>"></select></label>
<?php endforeach ?>
<label data-codebox34>Código del inmueble<input type="search" inputmode="numeric" placeholder="Ej. 32302" maxlength="15" data-code34 size="13"></label>
<button type="button" data-clear34>Limpiar filtros</button>
</div>
<div data-pivot34 class="filters34" hidden><label>Filas<select data-x34></select></label><label>Columnas<select data-y34></select></label><label>Medida<select data-metric34><option value="count">Fichas únicas</option><option value="ready">Cotizables</option><option value="price">Mediana COP/m²</option><option value="check">Fuera de ±15 %</option></select></label></div>
<p data-info34></p>
<p data-help34 hidden class="guide34" role="status"></p>
<div data-results34></div>
<div class="links34">
<a data-action34="2,3,4,7" href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=calculadora_mercado">Calculadora de mercado en Comercial</a>
<a data-action34="5,6,7" href="https://sucasainmobiliaria.com.co/dashboard-comercial/public/index.php?tab=inmuebles&amp;property_subtab=publicos">Revisar la ficha en Comercial</a>
<?php if(!empty($mayUpdate)&&empty($personalLine)): ?>
<a data-action34="7" data-history34 href="?view=markets&amp;focus=demand&amp;trend=1&amp;line=<?= $sales?'venta':'arriendo' ?>&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>#oferta-ficha">Consultar historial por código · período seleccionado</a>
<?php endif ?>
<a data-action34="6,7" href="?view=markets&amp;focus=relaciones&amp;rel=8&amp;year=<?= (int)$year ?>&amp;month=<?= (int)$m ?>&amp;line=<?= $sales?'venta':'arriendo' ?>#relacionamiento">5.2.4 Informes a propietarios</a>
</div>
</div>
<details id="reference34" class="stock-box"><summary>Conciliación de la empresa · todas las modalidades</summary>
