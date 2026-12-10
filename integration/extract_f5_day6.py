import urllib.request,urllib.error,urllib.parse,http.cookiejar,re,json,base64
from pathlib import Path
root=Path(__file__).resolve().parents[1];c=json.loads((root/'.tools/day6/config.json').read_text());base='http://127.0.0.1:8006';jar=http.cookiejar.CookieJar();cl=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def request(path,data=None):
 h={}
 if data is not None:h['Authorization']='Basic '+base64.b64encode((c['operator_user']+':'+c['operator_password']).encode()).decode();data=urllib.parse.urlencode(data).encode()
 try:
  with cl.open(urllib.request.Request(base+path,data=data,headers=h),timeout=75) as r:return r.status,r.read().decode(),r.url
 except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url
s,h,_=request('/ficha.php');assert s==200 and 'Minera Las Bambas' in h
s,h,_=request('/extraer.php?fixture=A');token=re.search(r'name="csrf_token" value="([^"]+)"',h)[1]
s,h,url=request('/extraer.php',{'csrf_token':token,'accion':'registrar','codigo':'DEMO-F5-A','tipo':'oficial_cliente','fecha':'2026-08-12','texto':(root/'tests/fixtures/texto_A.txt').read_text(encoding='utf-8').strip()});assert s==200
source=re.search(r'fuente=(\d+)',url)[1];token=re.search(r'name="csrf_token" value="([^"]+)"',h)[1]
s,h,url=request('/extraer.php',{'csrf_token':token,'accion':'extraer','fuente':source});assert s==200 and 'Resultado real de la ingesta' in h,(s,'Fallo de extractor')
(root/'docs/resultados-dia6').mkdir(exist_ok=True);(root/'docs/resultados-dia6/f5-extraccion.json').write_text(json.dumps({'fuente':int(source),'http':s,'extractor_real':True,'pasos':['ficha','registro_fuente','extraer_verificar_guardar']},indent=2));print('F5 ficha -> fuente -> extractor real: OK. Fuente',source)
s,h,_=request('/mapa.php');assert s==200 and 'Vacíos:' in h;print('F5 auditor/mapa: OK.')
