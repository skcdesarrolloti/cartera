<details id="receipts23">
<summary>Entregar a Reportes los cobros de negocios recuperados</summary>
<p>Reportes dice qué negocios recuperó Mercadeo. Aquí se entrega lo que SuCasa cobró por ellos, sin impuestos ni valores de terceros. Primero se revisa y después se envía. Nada se calcula con el canon ni con el precio.</p>
<p role="status" data-status>Abra para consultar los negocios.</p>
<div data-deals class="scroll"></div>
<form hidden>
<label>Operación<br><select name="recoveryLine"><option value="arriendo">Arriendo</option><option value="venta">Venta</option></select></label>
<label>Conciliado desde<br><input type="date" name="from" required></label>
<label>Hasta<br><input type="date" name="to" required></label>
<label>Cobros (CSV)<br><input type="file" name="receipts" accept=".csv,text/csv"></label>
<label><input type="checkbox" name="none" value="1"> Se concilió y no hubo cobros</label>
<button type="submit" class="btn">Revisar</button>
<button type="button" class="btn" data-send hidden>Enviar a Reportes</button>
</form>
<p><small>Columnas: <code><?= implode(';',\App\Services\RecoveryReceipts::HEADER) ?></code>. Fecha AAAA-MM-DD HH:MM de Cartagena. Un error ya enviado se corrige con una anulación, no se borra.</small></p>
<div data-review></div>
<div data-sent class="scroll"></div>
</details>
<script>
(()=>{
 const root=document.getElementById('receipts23'),q=s=>root.querySelector(s),form=q('form'),status=q('[data-status]'),send=q('[data-send]'),review=q('[data-review]');
 const url='?view=markets&recoveryReceipts=1',ask=(...a)=>(window.marketFetch||fetch)(...a),cop=n=>Number(n).toLocaleString('es-CO',{style:'currency',currency:'COP',maximumFractionDigits:2});
 let state=null,hash='',busy=false;
 const make=(tag,text,parent)=>{const e=document.createElement(tag);e.textContent=text??'';parent?.append(e);return e};
 function table(box,heads,rows){
  box.replaceChildren();if(!rows.length)return;
  const t=make('table','',box),h=make('tr','',make('thead','',t)),b=make('tbody','',t);
  heads.forEach(x=>make('th',x,h));rows.forEach(r=>{const tr=make('tr','',b);r.forEach(c=>make('td',c??'—',tr))});
 }
 function show(){
  form.hidden=!state.token;
  const deals=state.lines.flatMap(l=>l.negocios.map(n=>[l.linea==='venta'?'Venta':'Arriendo',n.id_negocio,(n.fecha_negocio||'').slice(0,10),n.conciliar_desde,n.conciliado_hasta||'Sin conciliar',n.movimientos,n.ingreso_cop===null?'Pendiente':cop(n.ingreso_cop)]));
  table(q('[data-deals]'),['Operación','Negocio','Fecha','Conciliar desde','Conciliado hasta','Movimientos','Ingreso SuCasa'],deals);
  table(q('[data-sent]'),['Envío','Período','Negocios','Movimientos','Ingreso','Resultado'],state.sent.map(s=>[s.creado+' UTC',s.linea+' · '+s.desde+' a '+s.hasta,s.negocios,s.movimientos,cop(s.ingreso),[200,201].includes(Number(s.respuesta))?'Recibido':'No recibido · '+s.detalle]));
  status.textContent=(state.since?'Registro de Mercadeo activo desde '+state.since.slice(0,10)+'. ':'El registro de Mercadeo está en prueba en el panel comercial: todavía no hay cifra. ')+(deals.length?deals.length+' negocios recuperados.':'Sin negocios recuperados por conciliar.');
 }
 async function call(body){
  if(busy)return null;busy=true;root.querySelectorAll('button').forEach(b=>b.disabled=true);status.textContent='Consultando…';
  try{
   const r=await ask(url,body?{method:'POST',body}:{cache:'no-store'}),d=await r.json().catch(()=>({}));
   if(!r.ok)throw Error(d.message||'Consulta no disponible.');
   return d;
  }catch(e){status.textContent=e.message;return null}
  finally{busy=false;root.querySelectorAll('button').forEach(b=>b.disabled=false)}
 }
 const reset=()=>{hash='';send.hidden=true;review.replaceChildren()};
 const data=action=>{const b=new FormData(form);b.set('csrf',state.token);b.set('action',action);b.set('hash',hash);return b};
 form.oninput=reset;
 form.onsubmit=async e=>{
  e.preventDefault();reset();const d=await call(data('revisar'));if(!d)return;
  hash=d.summary.hash;send.hidden=false;status.textContent='Revise antes de enviar.';
  make('p',d.summary.deals+' negocios · '+d.summary.moves+' movimientos · '+cop(d.summary.own)+' de ingreso propio.',review);
  if(d.summary.without.length)make('p','Quedan conciliados sin cobros: '+d.summary.without.join(', ')+'.',review);
 };
 send.onclick=async()=>{
  if(!hash||!confirm('¿Enviar estos cobros a Reportes? No se pueden borrar: un error se corrige con una anulación.'))return;
  const d=await call(data('enviar'));if(!d)return;
  state=d;reset();form.reset();show();status.textContent='Cobros recibidos en Reportes.';
 };
 root.addEventListener('toggle',async()=>{if(root.open&&!state){const d=await call();if(d){state=d;show()}}});
})();
</script>
