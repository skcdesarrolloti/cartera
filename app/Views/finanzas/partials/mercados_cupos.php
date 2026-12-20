<?php use App\Services\MarketInventory; ?>
<section id="cupos">
<h2>Auditoría de portales · Configuración actual</h2>
<p>La asignación interna viene del directorio de funcionarios. Para verificar el contrato usa el mismo paquete, unidad y fecha de corte en ambos soportes. Las casillas vacías quedan pendientes.</p>
<p class="warn">Faltan los contratos y las publicaciones confirmadas por cada portal. Esta comprobación es local, sin guardar ni cambiar la pauta.</p>
<div class="scroll"><table id="packages">
<thead><tr><th>Portal y producto</th><th>Asignados</th><th>Contratados</th><th>Usados válidos</th><th>Uso</th><th>Por utilizar</th></tr></thead>
<tbody><?php foreach(MarketInventory::PACKAGES as $key=>$label):?>
<tr><td><details><summary><?= $h($label) ?></summary><?php foreach($insight['agents'][$key]??[] as $agent):?><div><?= $h($agent) ?></div><?php endforeach ?></details></td>
<td><?= $insight['quotas'][$key]??'—' ?></td>
<?php foreach(['Contratados','Usados válidos'] as $field):?><td><input type="number" aria-label="<?= $h($field.' · '.$label) ?>" min="0" step="1" placeholder="—" style="font:inherit;width:6em;padding:7px;border:1px solid #aec7d9;border-radius:6px"></td><?php endforeach ?>
<td>—</td><td>Pendiente</td></tr>
<?php endforeach ?></tbody></table></div>
<p>El objetivo es aprovechar todos los cupos pagados con anuncios vigentes y correctos. Separa destacados simultáneos de ascensos consumidos durante el mes. Abre cada producto para revisar su distribución.</p>
<details><summary>Conciliar anuncios con el inventario actual</summary>
<p>Usa una exportación por portal separada por punto y coma. Incluye únicamente anuncios activos y su referencia de Reportes, después de vincularla al código del portal. Una fila por anuncio y operación. La revisión detecta diferencias en los publicados. Una propiedad ausente solo es un faltante si estaba destinada a ese portal.</p>
<button type="button" id="catalog-download">Descargar base de comparación</button>
<label>Listado del portal · CSV UTF-8<input type="file" accept=".csv" id="listing-file"></label>
<p class="muted">Columnas requeridas · ref;operacion;precio. Usa arriendo o venta y el precio en pesos enteros sin separadores. En arriendo compara el canon sin administración. La base contiene todas las operaciones elegibles y sirve como plantilla.</p>
<p id="listing-result" role="status"></p>
<div class="scroll" style="max-height:310px"><table><thead><tr><th>Referencia</th><th>Operación</th><th>Hallazgo</th><th>Precio de ficha</th></tr></thead><tbody id="listing-diff"></tbody></table></div>
</details>
<details><summary>Guía semanal para Mercadeo</summary>
<p>1. Comprueba en cada cuenta si el inventario llega desde el sitio web, un integrador o una carga manual. Registra el último envío, la recepción y los rechazos.</p>
<p>2. Valida código, operación, canon o precio, administración, fotos y disponibilidad. Prioriza anuncios retirados que siguen visibles y ofertas solicitadas que faltan.</p>
<p>3. Revisa promociones con fecha de inicio y vencimiento. Reasigna cupos libres a fichas completas con demanda y compara tareas, estudios y entregas antes y después.</p>
<p>4. Solicita impresiones, visitas, contactos, identificador del anuncio y costo facturado. Evalúa cada canal por operación con el costo por negocio atribuible, sin sumar el mismo contrato dos veces.</p>
</details>
<script>
(()=>{
const el=id=>document.getElementById(id);
el('packages').addEventListener('input',e=>{
 const row=e.target.closest('tr'),[a,b]=row.querySelectorAll('input'),n=a.valueAsNumber,u=b.valueAsNumber;
 const valid=a.validity.valid&&b.validity.valid&&Number.isSafeInteger(n)&&Number.isSafeInteger(u);
 row.cells[4].textContent=valid&&n?(100*u/n).toLocaleString('es-CO',{maximumFractionDigits:1})+' %':'—';
 row.cells[5].textContent=!valid?'Pendiente':u>n?'Revisar exceso':!n?'Sin contrato':u===n?'Completo':n-u;
 row.cells[5].className=valid&&u!==n?'warn':'';
});
const base=new Map();
for(const r of window.skcMarketCatalog||[]){
 if(!/^[a-z0-9_-]+$/i.test(r.ref))continue;
 if(r.rent)base.set(r.ref+';arriendo',Number(r.canon)||0);
 if(r.sale)base.set(r.ref+';venta',Number(r.price)||0);
}
el('catalog-download').disabled=!base.size;
el('listing-file').disabled=!base.size;
el('catalog-download').onclick=()=>{
 const data=['ref;operacion;precio',...[...base].map(([k,v])=>k+';'+(v?Math.round(v):''))];
 const a=document.createElement('a');a.href=URL.createObjectURL(new Blob(['\ufeff'+data.join('\r\n')],{type:'text/csv;charset=utf-8'}));
 a.download='Oferta-SKC-operaciones.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);
};
el('listing-file').onchange=async e=>{
 const f=e.target.files[0],out=el('listing-result'),tbody=el('listing-diff');
 tbody.replaceChildren();out.textContent='';
 if(!f)return;
 if(f.size>2000000){out.textContent='El archivo supera 2 MB.';return}
 const lines=(await f.text()).trim().split(/\r?\n/);
 if(lines.shift()!=='ref;operacion;precio'||!lines.length||lines.some(x=>!/^[a-z0-9_-]+;(arriendo|venta);\d*$/i.test(x))){
    out.textContent='Revisa las columnas y los importes de la plantilla.';return;
 }
 const seen=new Set(),diff=[];let ok=0;
 for(const line of lines){
   const [ref,op,value]=line.split(';'),k=ref+';'+op.toLowerCase(),price=base.get(k);
   const issue=seen.has(k)?'Repetido':price===undefined?'Verificar disponibilidad u operación':!price||!Number(value)?'Falta precio':Math.round(price)!==Number(value)?'Precio distinto':'';
   seen.add(k);
   if(issue)diff.push([ref,op,issue,price?price.toLocaleString('es-CO'):'—']);else ok++;
 }
 const alerts=diff.length;
 for(const k of base.keys())if(!seen.has(k))diff.push([...k.split(';'),'Sin coincidencia · validar selección',base.get(k).toLocaleString('es-CO')]);
 out.textContent=ok+' coincidencias · '+alerts+' alertas en el portal · '+(diff.length-alerts)+' operaciones de la base sin coincidencia.';
 for(const row of diff){const tr=tbody.insertRow();for(const cell of row)tr.insertCell().textContent=cell}
};
})();
</script>
</section>
