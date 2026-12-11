"""Persistence tests restricted to the named isolated database."""
import http.cookiejar,json,os,re,subprocess,urllib.request,urllib.parse,urllib.error
from pathlib import Path
root=Path(__file__).resolve().parents[1];cfg=json.loads(Path(os.environ['CARTERA_TEST_DB_CONFIG']).read_text(encoding='utf-8-sig'))
assert cfg['host']=='127.0.0.1' and str(cfg['port'])=='13317' and cfg['database']=='cartera_payroll_test'
env=dict(os.environ)
for k,v in {'HOST':'host','PORT':'port','USER':'user','PASS':'pass','NAME':'database'}.items():env['DB_'+k]=env['DB_'+k+'_LOCAL']=str(cfg[v])
def php(code):return subprocess.run(['C:/xampp/php/php.exe','-r',code],cwd=root,env=env,check=True,capture_output=True).stdout.decode()
php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$db->query("INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) SELECT 1,'53052005','INTERESES PRUEBA AISLADA',1 WHERE NOT EXISTS(SELECT 1 FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux='53052005')");$repo=new App\Repositories\BudgetAccountAnalysisRepository($db);$p=App\Services\BudgetAccountAnalysisService::defaults();$p['foundation']='Detalle anterior sintético';$p['rows']=[['name'=>'Detalle anterior','description'=>'Referencia de prueba','method'=>'monthly','prior_amount'=>20,'increase_pct'=>0,'participation_pct'=>100,'adjust_from'=>1,'payment_frequency'=>'monthly','months'=>range(1,12)]];$p=App\Services\BudgetAccountAnalysisService::validate($p,false,false,'53052005');$repo->append(1,2096,'53052005',$p,(int)($repo->versions(1,2096,'53052005')[0]['id']??0));''')
jar=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar));base='http://127.0.0.1:8789/public';route='/finanzas/presupuesto-gestion/variables/financieros/intereses?presupuesto_anio=2096'
def req(path=route,data=None):
    try:
        with client.open(base+path,None if data is None else urllib.parse.urlencode(data).encode())as r:return r.status,r.read().decode()
    except urllib.error.HTTPError as e:return e.code,e.read().decode()
def hidden(html,name):return re.search('name="'+name+'"[^>]*value="([^"]*)"',html)[1]
def state(html):return json.loads(re.search('id="interest-state">(.*?)</script>',html,re.S)[1])['config']
checks=0
def check(ok,label):
    global checks
    assert ok,label;checks+=1
status,html=req();check(status==200 and 'interest-form' in html,'Opens calculator');check('Warning:' not in html and 'Fatal error' not in html,'No PHP notices');check(len(re.findall('data-interest-tab="',html))==6,'Six organized tabs')
config=state(html);check(config['selected_quote'] is None and config['new_start_date'] is None,'No term or date invented')
def make_quote(n):
    rows=[];balance=12000
    for i in range(n):
        y=2096+i//12;m=i%12+1;capital=round(12000/n,2) if i<n-1 else balance;interest=round(balance*.01,2);rows.append(f'{y}-{m:02}-15;{capital};{interest}');balance=round(balance-capital,2)
    return {'id':f'quote-{n}','name':f'Alternativa sintética {n} meses','balance':12000,'schedule_text':'\n'.join(rows),'mode':'schedule','rate_notes':'Tasa variable de referencia','observations':'Ejemplo aislado'}
config['quotes']=[make_quote(n)for n in (12,24,36)]
payload={'area_id':1,'csrf':hidden(html,'csrf'),'expected':hidden(html,'expected'),'action':'draft'}
def send(action,config,observations='Observaciones guardadas <con soporte>'):
    payload['action']=action;payload['payload']=json.dumps({'config':config,'foundation':'Fundamento de prueba del presupuesto de intereses','observations':observations});return req(data=payload)
status,draft=send('draft',config);check(status==200 and 'Borrador de intereses guardado' in draft,'Saves comparison draft');payload['expected']=hidden(draft,'expected')
status,reload=req();check(len(state(reload)['quotes'])==3 and state(reload)['selected_quote'] is None,'Three alternatives survive reload without a choice');check('Observaciones guardadas &lt;con soporte&gt;' in reload,'Observations persist and escape markup')
proof=php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2096,'53052005')[0]['plan'];echo App\Services\BudgetAccountAnalysisService::calculate($p)['annual'];''')
check(float(proof)==240,'Draft does not change previous annual budget')
config['loans_status']='included';config['loans']=[{'id':'current-1','name':'Crédito vigente de prueba','mode':'equal_principal','balance':1200000,'start_date':'2095-12-15','first_payment':'2096-01-15','terms':12,'rate_pct':12,'rate_unit':'ea','schedule_text':'','observations':'Obligación sintética'}]
config['loans'].append(dict(config['loans'][0],id='current-2',name='Segundo crédito de prueba',balance=600000))
config['owners_status']='included';config['owners']=[{'id':'owner-1','name':'Propietarios sin seguro','reference':'Acuerdo de prueba','mode':'percentage','share_pct':40,'lag':0,'amounts':{str(m):1000 for m in range(1,13)},'observations':'Gasto separado del ingreso'}]
config['allocation']='installment_month'
status,partial=send('apply',config);check(status==200 and 'guardado y aplicado' in partial,'Applies identified expenses while new term stays pending');payload['expected']=hidden(partial,'expected')
proof=php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2096,'53052005')[0]['plan'];$r=App\Services\BudgetAccountAnalysisService::calculate($p);if($r['annual']!==null||$r['known_annual']<=4800||$r['groups']['owners']['months'][1]!==400.0)throw new RuntimeException('Estado parcial incorrecto');echo 'OK';''')
check(proof=='OK','Account preserves pending total, known interest and gross owner expense')
status,owner_reload=req();saved=state(owner_reload)
check(saved['allocation']=='installment_month','Installment-month criterion survives apply and reload')
check(saved['owners']==config['owners'],'Every owner value, reference and observation survives apply and reload')
config['owners'][0]['amounts']['2']=2500.50;config['owners'][0]['observations']='Observación corregida del acuerdo: febrero diferente'
config['owners'].append({'id':'owner-2','name':'Pago directo de prueba','reference':'Acuerdo fijo','mode':'fixed','share_pct':None,'lag':1,'amounts':{str(m):100.25 for m in range(1,13)},'observations':'Importe directo, no multiplicar por porcentaje'})
status,edited=send('apply',config);check(status==200,'Saves edited owner and a second fixed transfer');payload['expected']=hidden(edited,'expected')
status,owner_reload=req();check(state(owner_reload)['owners']==config['owners'],'Edited monthly values and observations survive another reload')
proof=php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2096,'53052005')[0]['plan'];$r=App\Services\BudgetAccountAnalysisService::calculate($p);for($m=1;$m<=12;$m++){$owner=round(($m===2?2500.50:1000)*.4,2)+100.25;$loans=array_sum(array_column(array_map(static fn($l)=>$l['expense'],$r['groups']['loans']['lines']),$m));if(abs($r['groups']['owners']['months'][$m]-$owner)>.001||abs($r['known_months'][$m]-$loans-$owner)>.001)throw new RuntimeException('Suma mensual incorrecta');}if(abs($r['known_annual']-array_sum($r['known_months']))>.001)throw new RuntimeException('Suma anual incorrecta');echo $r['known_annual'];''')
known=float(proof);check(known>6603,'All twelve saved months reconcile two loans plus percentage and fixed owner expenses')
proof=php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2096,'53052005')[0]['plan'];$r=App\Services\BudgetAccountAnalysisService::calculate($p);foreach($r['groups']['loans']['months']as$m=>$v)if(abs($v-$r['groups']['loans']['paid'][$m])>.001)throw new RuntimeException('No coincide la cuota de un mes');echo 'OK';''');check(proof=='OK','All twelve persisted loan months equal bank-schedule installments without daily redistribution')
status,partial_summary=req('/finanzas/presupuesto-gestion/variables/financieros?presupuesto_anio=2096&vista=resumen');known_format=f'{known:,.2f}'.replace(',','X').replace('.',',').replace('X','.')
check(known_format in partial_summary,'Annual account summary shows exact known subtotal while new loan remains undecided')
config['selected_quote']='quote-12';config['new_start_date']='2095-12-15';status,preview=send('calculate',config);check(status==200 and hidden(preview,'expected')==payload['expected'],'Preview does not save')
status,applied=send('apply',config);check(status==200,'Applies single selected alternative');applied_id=hidden(applied,'expected');payload['expected']=applied_id
status,refreshed=req();check(state(refreshed)['selected_quote']=='quote-12','Selection persists on reload')
proof=php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2096,'53052005')[0]['plan'];$r=App\Services\BudgetAccountAnalysisService::calculate($p);$sum=array_sum($r['groups']['loans']['months'])+array_sum($r['groups']['owners']['months'])+array_sum($r['groups']['new']['months']);if(abs($r['annual']-$sum)>.001||count($r['groups']['new']['lines'])!==1||$r['capital_annual']!=1812000||$r['annual']>1812000)throw new RuntimeException('Doble conteo o capital en gasto');echo $r['annual'];''')
annual=float(proof);check(annual>4800,'Actual saved annual expense reconciles three groups, excluding capital')
status,summary=req('/finanzas/presupuesto-gestion/variables/financieros?anio=2095&presupuesto_anio=2096&vista=resumen');check(status==200 and '53052005' in summary,'Annual financial summary contains account');formatted=f'{annual:,.2f}'.replace(',','X').replace('.',',').replace('X','.');check(formatted in summary,'Annual summary shows exact applied amount')
config['selected_quote']='quote-24';status,new_draft=send('draft',config);check(status==200 and state(new_draft)['selected_quote']=='quote-24','Can retain another comparison as draft');payload['expected']=hidden(new_draft,'expected')
proof=php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2096,'53052005')[0]['plan'];echo $p['interest_budget']['selected_quote'].'|'.$p['interest_draft']['config']['selected_quote'];''');check(proof=='quote-12|quote-24','Draft choice does not replace applied loan')
config['financing_request']={'purpose':'equipment','description':'Equipo para operación','investment_cost':15000,'own_funds':3000,'requested_amount':12000,'monthly_capacity':500,'max_term':36,'useful_life':36,'preferred_product':'any','priority':'cost','restrictions':'Validar garantías y prepago','observations':'El analista compara sin cambiar la selección'}
for quote in config['quotes']:quote.update(product_type='equipment',upfront_cost=0,monthly_cost=0)
status,review=send('calculate',config);check(status==200 and 'Mejor ajuste entre las ofertas completas: Alternativa sintética 36 meses' in review,'Guide recommends the viable complete offer using full-term costs and cash capacity')
check(hidden(review,'expected')==payload['expected'],'Evaluation does not append a budget version')
status,guide_draft=send('draft',config);check(status==200,'Saves financing questionnaire as draft');payload['expected']=hidden(guide_draft,'expected')
status,guide_reload=req();check({k:v for k,v in state(guide_reload)['financing_request'].items()if k!='construction'}==config['financing_request'],'Answers, restrictions and observations survive reload');check(state(guide_reload)['quotes'][0]['upfront_cost']==0,'Confirmed zero costs remain zero')
proof=php(r'''require 'app/autoload.php';$db=App\Infrastructure\Database::connection();$p=(new App\Repositories\BudgetAccountAnalysisRepository($db))->versions(1,2096,'53052005')[0]['plan'];echo $p['interest_budget']['selected_quote'].'|'.$p['interest_draft']['config']['selected_quote'];''');check(proof=='quote-12|quote-24','Guide recommendation does not change applied or draft selections')
status,unchanged_summary=req('/finanzas/presupuesto-gestion/variables/financieros?presupuesto_anio=2096&vista=resumen');check(formatted in unchanged_summary,'Saving analysis preserves applied annual account total')
config['financing_request']['purpose']='construction';config['financing_request']['construction']={'project':'Obra sintética','source':'Plano de prueba · página 2','scope':'new','price_year':2026,'adjustment_pct':0,'technical_pct':5,'admin_pct':8,'contingency_pct':10,'use_as_investment':False,'observations':'Estimación por áreas sin cambiar créditos','rows':[{'id':'work-test','location':'Piso de prueba','description':'Área cubierta','category':'residential','unit':'m2','quantity':10,'unit_price':100,'included':True,'source':'Hipótesis de prueba','observations':'No duplicar cubierta'}]}
status,construction_draft=send('draft',config);check(status==200,'Saves construction estimate without applying');payload['expected']=hidden(construction_draft,'expected');status,construction_reload=req();saved=state(construction_reload)['financing_request'];check(saved['construction']==config['financing_request']['construction'],'Construction quantities, unit prices, source and observations survive reload');check(saved['investment_cost']==15000,'Unlinked construction estimate does not replace previously entered investment')
status,preserved_summary=req('/finanzas/presupuesto-gestion/variables/financieros?presupuesto_anio=2096&vista=resumen');check(formatted in preserved_summary,'Construction draft does not change existing credits or annual expense')
payload['expected']=applied_id;check(send('draft',config)[0]==422,'Blocks stale overwrite');payload['expected']=hidden(new_draft,'expected');original_csrf=payload['csrf'];payload['csrf']='invalid';check(send('draft',config)[0]==422,'Rejects invalid CSRF');payload['csrf']=original_csrf;payload['area_id']=2;check(send('draft',config)[0]==422,'Rejects wrong area');payload['area_id']=1
status,history=req(route+'&interest_version='+applied_id);check(status==200 and 'Versión histórica de consulta' in history and 'name="action" value="apply"' not in history,'History is read-only');check(req(route+'&interest_version='+applied_id,payload)[0]==422,'Rejects writes to history')
status,linked=req('/finanzas/presupuesto-gestion/variables/financieros?presupuesto_anio=2096&cuenta=53052005');check(status==200 and 'interest-form' in linked,'Account opens dedicated module')
print(f'OK: {checks} comprobaciones HTTP de intereses, guardado, resumen anual y seguridad.')
