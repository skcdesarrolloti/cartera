import http.cookiejar, urllib.request, urllib.error, urllib.parse, re, html, json

base='http://127.0.0.1:8789'
opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
path='/public/finanzas/presupuesto-gestion/variables/costos-gastos/dotaciones?presupuesto_anio=2117'
checks=0
def check(ok,label):
 global checks
 assert ok,label
 checks+=1
def request(path,data=None):
 try:
  response=opener.open(base+path,data=urllib.parse.urlencode(data).encode() if data is not None else None)
  return response.status,response.read().decode('utf-8')
 except urllib.error.HTTPError as error:return error.code,error.read().decode('utf-8')
def hidden(body,name):return html.unescape(re.search('name="'+name+'" value="([^"]*)"',body).group(1))
status,body=request(path);check(status==200,'Abre configuración de cuenta')
data={'csrf':hidden(body,'csrf'),'area_id':'1','expected':hidden(body,'expected'),'base_minimum':'1750905','increase_pct':'10','enabled':'1','observations':'Dotación ANUAL de prueba <texto> & observación'}
status,saved=request(path,data);check(status==200 and 'Presupuesto de dotaciones guardado' in saved,'Guarda tres meses y confirma')
check('577.798,65' in saved and '192.599,55' in saved,'Concilia anual y tres entregas al recargar')
check('Dotación ANUAL de prueba &lt;texto&gt; &amp; observación' in saved,'Observaciones guardadas y escapadas')
check(hidden(saved,'expected')!=data['expected'],'Crea versiones reales de las tres nóminas')
status,summary=request('/public/finanzas/presupuesto-gestion/variables/costos-gastos?presupuesto_anio=2117&vista=resumen')
check(status==200 and '577.798,65' in summary and summary.count('192.599,55')>=3,'Resumen anual incluye tres meses y total')
status,monthly=request('/public/finanzas/presupuesto-gestion/variables/costos-gastos/nomina?anio=2117&mes=4')
check(status==200 and 'Fórmula anual / 3' in monthly,'Cuadro mensual muestra valores automáticos')
payroll=json.loads(re.search(r'id="monthly-payroll-data">([\s\S]*?)</script>',monthly).group(1))
check(payroll['plan']['people'][0]['arl']==.522 and payroll['plan']['people'][0]['salary']==1750905,'No cambia ARL ni salario')
status,_=request(path,data);check(status==422,'Conflicto de versión rechaza guardado antiguo')
fresh={'csrf':hidden(saved,'csrf'),'area_id':'1','expected':hidden(saved,'expected'),'base_minimum':'1750905','increase_pct':'20','enabled':'1','observations':'Segundo escenario aislado'}
status,changed=request(path,fresh);check(status==200 and '630.325,80' in changed and '210.108,60' in changed,'Incremento del analista actualiza tres entregas')
fresh['csrf']='invalido';status,_=request(path,fresh);check(status==422,'Rechaza CSRF inválido')
print(f'OK: {checks} comprobaciones HTTP de guardado, recarga y resumen anual de dotación.')
