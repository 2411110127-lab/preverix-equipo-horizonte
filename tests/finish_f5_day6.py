import urllib.request,urllib.error,urllib.parse,http.cookiejar,re,json,base64
from pathlib import Path
root=Path(__file__).resolve().parents[1];c=json.loads((root/'.tools/day6/config.json').read_text());base='http://127.0.0.1:8006';jar=http.cookiejar.CookieJar();cl=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def req(path,data=None):
 h={}
 if data is not None:h['Authorization']='Basic '+base64.b64encode((c['operator_user']+':'+c['operator_password']).encode()).decode();data=urllib.parse.urlencode(data).encode()
 try:
  with cl.open(urllib.request.Request(base+path,data=data,headers=h),timeout=30) as r:return r.status,r.read().decode(),r.url
 except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url
s,h,_=req('/mapa.php');assert s==200
s,h,_=req('/plan.php?propuesta=1');assert s==200 and 'plan_r01' in h;token=re.search(r'name="csrf_token" value="([^"]+)"',h)[1];raw=(root/'.tools/day6/plan-propuesta.json').read_text(encoding='utf-8')
s,h,_=req('/plan.php',{'csrf_token':token,'json':raw,'accion':'validar'});assert s==200 and 'Propuesta validada' in h
s,h,_=req('/plan.php',{'csrf_token':token,'json':raw,'accion':'aceptar','confirmo':'1','usuario':'Operador DEMO - prueba automatizada F5'});assert s==200 and 'aceptado' in h
plan=re.search(r'Plan (\d+) aceptado',h)[1];s,h,url=req('/reporte.php?plan='+plan);assert s==200 and h.count('Estado: pendiente')==6
result={'prueba':'F5','plan':int(plan),'estado':'aprobado técnicamente','aceptacion':'Prueba automatizada identificada como DEMO, no aceptación atribuida al estudiante','pasos':['ficha','fuente','extraccion real','auditor y mapa','plan validado','aceptacion prueba','reporte'],'reporte':url};(root/'docs/resultados-dia6/f5-recorrido.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8');print('F5 validación, aceptación DEMO y reporte: OK. Plan',plan)
