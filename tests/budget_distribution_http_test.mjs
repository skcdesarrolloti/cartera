// Solo base local: comprueba guardar, recargar y resumen para las cinco periodicidades.
import assert from 'node:assert/strict';
const base=process.env.CARTERA_TEST_HTTP_BASE;if(base!=='http://127.0.0.1:8789')throw Error('Solo instancia aislada local');
const path='/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2049&cuenta=51100505';
let cookie='',cases=0;
async function request(url=path,options={}){const response=await fetch(base+url,{redirect:'manual',...options,headers:{...(cookie?{Cookie:cookie}:{}),...options.headers}});const session=response.headers.get('set-cookie');if(session)cookie=session.split(';')[0];return {response,body:await response.text()};}
const data=html=>JSON.parse(html.match(/id="account-analysis-data">([\s\S]*?)<\/script>/)[1]);
const hidden=(html,key)=>html.match(new RegExp(`name="${key}" value="([^"]*)"`))[1];
const schedules={monthly:[1,2,3,4,5,6,7,8,9,10,11,12],quarterly:[3,6,9,12],semiannual:[6,12],annual:[12],other:[2,5,11]};
const methods={
 monthly:[{prior_amount:1000},1010,false],annual:[{prior_amount:300000000},303000000,true],
 quantity_monthly:[{quantity:3,unit_price:100},303,false],quantity_annual:[{quantity:3,unit_price:100},303,true],
 percentage_monthly:[{base_amount:100000,rate_pct:2},2020,false],percentage_annual:[{base_amount:1000000,rate_pct:2},20200,true],
 depreciation:[{asset_cost:12000,accumulated_depreciation:0,residual_value:0,remaining_months:120,asset_start_month:1},100,false],
};
for(const [method,[fields,amount,annual]]of Object.entries(methods))for(const [frequency,months]of Object.entries(schedules)){
 const page=await request();assert.equal(page.response.status,200);
 const observations=`Observacion persistida ${method}/${frequency}; meses elegidos ${months.join(',')}`;
 const plan={foundation:'Prueba aislada de distribucion y persistencia',observations,rows:[{name:'Concepto de prueba',description:'Meses seleccionados explicitamente; periodicidad informativa',method,payment_frequency:frequency,months,increase_pct:1,participation_pct:100,adjust_from:1,observations:'Observacion por concepto',...fields}]};
 const body=new URLSearchParams({action:'save_account_analysis',area_id:'1',presupuesto_anio:'2049',cuenta:'51100505',expected:hidden(page.body,'expected'),csrf:hidden(page.body,'csrf'),payload:JSON.stringify(plan)});
 const saved=await request(path,{method:'POST',body});assert.equal(saved.response.status,303,`${method}/${frequency} guarda`);
 const location=saved.response.headers.get('location'),loaded=await request(location),stored=data(loaded.body);
 assert.ok(loaded.body.includes('id="account-saved-confirmation"'));
 assert.equal(stored.plan.observations,observations);assert.equal(stored.plan.rows[0].payment_frequency,frequency);assert.deepEqual(stored.plan.rows[0].months,months);
 assert.equal(stored.plan.rows[0].observations,'Observacion por concepto');
 const expected=annual?amount:amount*months.length;assert.equal(stored.calculation.annual,expected);assert.equal(stored.total.value,expected);
 for(let month=1;month<=12;month++)assert.equal(stored.months[month].value,stored.calculation.months[month],`Detalle y matriz mes ${month}`);
 const reload=await request(location);assert.equal(hidden(reload.body,'expected'),hidden(loaded.body,'expected'));assert.deepEqual(data(reload.body).plan,stored.plan,'Recargar mantiene periodo, meses, valores y observaciones');
 const summary=await request('/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2049&vista=resumen');
 const row=summary.body.match(/<tr[^>]*>(?:(?!<\/tr>)[\s\S])*?51100505(?:(?!<\/tr>)[\s\S])*?<\/tr>/)?.[0];assert.ok(row,'Cuenta aparece en resumen anual');
 assert.ok(row.includes(new Intl.NumberFormat('es-CO',{minimumFractionDigits:2,maximumFractionDigits:2}).format(expected)),`Total anual ${expected} visible en resumen`);cases++;
}
console.log(`OK: ${cases} guardados y recargas con resumen anual, siete metodos por cinco periodicidades, solo en base local.`);
