((root)=>{'use strict';
function init(initial,editor,form,readOnly){
 let documents=initial;const get=id=>document.getElementById(id),make=(tag,text)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=text;return e;};
 const number=value=>{const n=InterestMoney.parse(value);return Number.isFinite(n)&&n>=0?n:null;};
 function choices(select,items,empty){if(!select)return;const selected=select.value;select.replaceChildren();const blank=make('option',empty);blank.value='';select.append(blank);for(const [value,label]of items){const o=make('option',label);o.value=String(value);select.append(o);}if([...select.options].some(o=>o.value===selected))select.value=selected;}
 function render(){const list=get('construction-document-list');list.replaceChildren();if(!documents.length)list.append(make('p','No hay respuestas ni cotizaciones cargadas para este año.'));
  const latest=new Map();for(const doc of documents)if(!latest.has(doc.serie))latest.set(doc.serie,doc);
  for(const doc of documents){const box=make('details'),title=make('summary','#'+doc.id+' · '+(doc.tipo==='quotation'?'Cotización':'Respuesta técnica')+' · '+doc.referencia+' · '+doc.fecha_documento+(latest.get(doc.serie).id===doc.id?' · vigente':' · anterior'));box.append(title);box.append(make('p',doc.proveedor+' · '+doc.nombre_original+' · '+Math.ceil(doc.tamano/1024)+' KB'),make('p','Observaciones: '+(doc.observaciones||'Sin observaciones')));if(Number(doc.anterior_id))box.append(make('p','Revisión de la versión #'+doc.anterior_id+'. La anterior se conserva.'));const a=make('a','Descargar esta versión');const u=new URL(location.href);u.searchParams.set('construction_document',String(doc.id));a.href=u.toString();box.append(a);list.append(box);}
  if(!readOnly){choices(get('construction-doc-previous'),[...latest.values()].filter(d=>d.tipo===get('construction-doc-type').value).map(d=>[d.id,'Nueva revisión de #'+d.id+' · '+d.referencia]),'Documento nuevo');choices(get('construction-review-document'),documents.filter(d=>d.tipo==='quotation').map(d=>[d.id,'#'+d.id+' · '+d.proveedor+' · '+d.referencia+' · '+d.fecha_documento]),'Selecciona una cotización');refreshRows();}
 }
 function refreshRows(){choices(get('construction-review-row'),editor.serialize().rows.filter(r=>r.included).map(r=>[r.id,(r.location?r.location+' · ':'')+r.description]),'Selecciona la partida existente');}
 render();if(readOnly)return;
 const responseBox=get('construction-responses');responseBox.addEventListener('toggle',()=>{if(responseBox.open)refreshRows();});get('construction-doc-type').addEventListener('change',render);
 get('construction-review-row').addEventListener('change',()=>{const row=editor.serialize().rows.find(r=>r.id===get('construction-review-row').value);if(!row)return;get('construction-review-quantity').value=InterestMoney.format(row.quantity);get('construction-review-unit').value=row.unit;get('construction-review-price').value=InterestMoney.format(row.unit_price);get('construction-review-confirm').checked=false;});
 for(const id of ['construction-review-quantity','construction-review-price'])get(id).addEventListener('blur',()=>{const n=number(get(id).value);if(n!==null)get(id).value=InterestMoney.format(n);});
 get('construction-upload').addEventListener('click',async()=>{
  const status=get('construction-upload-status'),file=get('construction-doc-file').files[0],button=get('construction-upload');if(!file){status.textContent='Selecciona un PDF o XLSX.';return;}if(file.size>5*1024*1024){status.textContent='El archivo supera 5 MB.';return;}
  for(const id of ['construction-doc-supplier','construction-doc-reference','construction-doc-date'])if(!get(id).value.trim()){status.textContent='Completa remitente, referencia y fecha del documento.';get(id).focus();return;}
  const previous=get('construction-doc-previous').value;const payload=new FormData();for(const key of ['csrf','area_id','expected'])payload.append(key,form.querySelector('[name="'+key+'"]').value);payload.append('action','construction_upload');payload.append('previous_document',previous||'0');payload.append('construction_file',file);
  for(const [key,id]of Object.entries({tipo:'construction-doc-type',proveedor:'construction-doc-supplier',referencia:'construction-doc-reference',fecha_documento:'construction-doc-date',observaciones:'construction-doc-notes'}))payload.append('construction_'+key,get(id).value);
  button.disabled=true;const saveButtons=[...form.querySelectorAll('[name=action]')];for(const b of saveButtons)b.disabled=true;status.textContent='Conservando archivo y versión…';
  try{const response=await fetch(location.href,{method:'POST',body:payload,credentials:'same-origin'}),result=await response.json();if(!response.ok||!result.ok)throw Error(result.error||'No se pudo conservar el soporte.');documents=result.documents;editor.setDocuments(documents);render();get('construction-doc-file').value='';status.textContent='Archivo guardado como versión #'+result.id+'. Las versiones anteriores se conservan. El presupuesto no cambió.';}
  catch(error){status.textContent=error instanceof SyntaxError?'No se pudo completar la carga. Revisa tamaño y sesión antes de reintentar.':error.message;}
  finally{button.disabled=false;for(const b of saveButtons)b.disabled=false;}
 });
 get('construction-prepare-quote').addEventListener('click',()=>{
  const status=get('construction-review-status');try{
   const doc=documents.find(d=>String(d.id)===get('construction-review-document').value),row=editor.serialize().rows.find(r=>r.id===get('construction-review-row').value);if(!doc||doc.tipo!=='quotation'||!row)throw Error('Selecciona una cotización y una partida existente.');if(!get('construction-review-confirm').checked)throw Error('Confirma la revisión de alcances e inclusiones.');
   const quantity=number(get('construction-review-quantity').value),price=number(get('construction-review-price').value);if(quantity===null||price===null||quantity>1e7||price>1e13||quantity*price>1e13)throw Error('Completa cantidad y precio válidos, sin superar el límite del presupuesto.');
   const unit=get('construction-review-unit').value;const source=(row.source?row.source+'\n':'')+'Actualización con soporte #'+doc.id+': '+doc.proveedor+' · '+doc.referencia+' · '+doc.fecha_documento;
   const notes=(row.observations?row.observations+'\n':'')+'Actualización de cotización: '+get('construction-review-notes').value.trim();if(source.length>1500||notes.length>3000)throw Error('El fundamento u observaciones supera su extensión. Resume primero el texto en la partida para conservar lo necesario.');
   const before=editor.render().estimate;editor.updateFromQuote(row.id,{quantity,unit,unit_price:price,price_basis:'quote',quote_supplier:doc.proveedor,quote_reference:doc.referencia,quote_date:doc.fecha_documento,support_document_id:doc.id,source,observations:notes});const after=editor.render().estimate;
   const money=n=>n===null?'sin definir':'$ '+InterestMoney.format(n);status.textContent='Sustitución preparada en la misma partida. Total conocido antes: '+money(before)+'; ahora: '+money(after)+'. Revisa los recargos y guarda el análisis para conservar el cambio.';get('construction-review-confirm').checked=false;
  }catch(error){status.textContent=error.message;}
 });
}
root.ConstructionDocuments={init};
})(globalThis);
