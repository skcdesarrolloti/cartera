"""Private attachment versions and budget linkage in the isolated database only."""
import copy, io, json, runpy, urllib.error, urllib.request, uuid, zipfile
from pathlib import Path

ctx=runpy.run_path(str(Path(__file__).with_name('construction_quote_http_test.py')))
req,state,hidden,proof=map(ctx.get,['req','state','hidden','proof'])
client,base,route=map(ctx.get,['client','base','route'])
checks=0
def check(ok,label):
    global checks
    assert ok,label
    checks+=1

def upload(kind='quotation',previous=0,data=None,name='quote.pdf',extra=None):
    status,html=req()
    fields={'area_id':'1','csrf':hidden(html,'csrf'),'expected':hidden(html,'expected'),'action':'construction_upload','previous_document':str(previous),'construction_tipo':kind,'construction_proveedor':'PROVEEDOR DE PRUEBA AISLADA','construction_referencia':'DOC-'+uuid.uuid4().hex[:8],'construction_fecha_documento':'2026-12-11','construction_observaciones':'Versión de soporte <sin aplicar importes>'}
    fields.update(extra or {})
    data=data if data is not None else (Path(__file__).parents[1]/'public/plantillas/solicitud_tecnica_cierre_inversion.pdf').read_bytes()
    boundary='test-'+uuid.uuid4().hex
    body=b''
    for k,v in fields.items():body+=f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
    body+=f'--{boundary}\r\nContent-Disposition: form-data; name="construction_file"; filename="{name}"\r\nContent-Type: application/octet-stream\r\n\r\n'.encode()+data+f'\r\n--{boundary}--\r\n'.encode()
    request=urllib.request.Request(base+route,body,headers={'Content-Type':'multipart/form-data; boundary='+boundary})
    try:
        with client.open(request) as response:return response.status,json.loads(response.read())
    except urllib.error.HTTPError as error:return error.code,json.loads(error.read())

status,html=req();budget_before=state(html);expected_before=hidden(html,'expected')
status,a=upload();check(status==200 and a['ok'],'PDF quotation uploads');first=a['id']
status,b=upload(previous=first);check(status==200 and b['ok'],'Second version preserves first');second=b['id']
saved={int(d['id']):d for d in b['documents']};check(saved[second]['serie']==saved[first]['serie'] and int(saved[second]['anterior_id'])==first,'Versions form the same chain')
status,html=req();check(state(html)==budget_before and hidden(html,'expected')==expected_before,'Uploading revisions changes no budget or budget version')
original=(Path(__file__).parents[1]/'public/plantillas/solicitud_tecnica_cierre_inversion.pdf').read_bytes()
for doc_id in [first,second]:
    with client.open(base+route+'&construction_document='+str(doc_id)) as response:
        check(response.read()==original and response.headers.get('X-Content-Type-Options')=='nosniff','Every version downloads exact original bytes')
check(upload(previous=first)[0]==422,'Stale document revision cannot overwrite newer support')
check(upload(kind='response',previous=second)[0]==422,'Response cannot replace a quotation chain')
check(req('/finanzas/presupuesto-gestion/variables/financieros/intereses?area_id=1&presupuesto_anio=2098&construction_document='+str(first))[0]==404,'Another year cannot download the support')
check(upload(data=b'<?php not a pdf ?>'*5,name='fake.pdf')[0]==422,'False PDF is rejected')
check(upload(name='fake.exe')[0]==422,'Executable extension is rejected')
check(upload(extra={'csrf':'wrong'})[0]==422,'Uploads require valid CSRF')
check(upload(extra={'area_id':'2'})[0]==422,'Uploads reject another destination area')
book=io.BytesIO()
with zipfile.ZipFile(book,'w',zipfile.ZIP_DEFLATED) as z:
    z.writestr('[Content_Types].xml','<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>')
    z.writestr('xl/workbook.xml','<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"/>')
status,x=upload(kind='response',data=book.getvalue(),name='cantidades.xlsx');check(status==200 and x['ok'],'XLSX quantity response can be retained without parsing or changing budget')
bad=io.BytesIO()
with zipfile.ZipFile(bad,'w',zipfile.ZIP_DEFLATED) as z:
    z.writestr('[Content_Types].xml','x');z.writestr('xl/workbook.xml','x');z.writestr('xl/vbaProject.bin','macro')
check(upload(data=bad.getvalue(),name='macros.xlsx')[0]==422,'Macro payload rejected')
status,html=req();config=state(html);line=config['financing_request']['construction']['rows'][0];line['support_document_id']=second
status,applied=ctx['send'](html,config);check(status==200,'Reviewed quotation can link the existing budget line')
status,html=req();linked=state(html)['financing_request']['construction']['rows'];check(len(linked)==1 and linked[0]['support_document_id']==second and proof()['known_estimate']==11070000,'Support persists without adding a second provision or altering amounts')
config=state(html);config['financing_request']['construction']['rows'][0]['support_document_id']=x['id'];check(ctx['send'](html,config)[0]==422,'General response cannot masquerade as quotation support')
config['financing_request']['construction']['rows'][0]['support_document_id']=99999999;check(ctx['send'](html,config)[0]==422,'Unknown support cannot be linked')
check(proof()['known_estimate']==11070000,'Rejected links preserve last valid budget')
print(f'OK: {checks} attachment HTTP checks: versions, exact downloads, scoped access, validation and non-duplicating budget links.')
