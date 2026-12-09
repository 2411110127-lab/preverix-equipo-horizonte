"""Pruebas HTTP locales. No llama a modelos ni envía datos a servicios externos."""
import urllib.request,urllib.error,urllib.parse,http.cookiejar,re,json
from pathlib import Path
from dotenv import dotenv_values
ROOT=Path(__file__).resolve().parents[1];base='http://127.0.0.1:8004'
jar=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def request(path,data=None,auth=False,method=None):
 headers={}
 if auth:headers['Authorization']='Bearer '+dotenv_values(ROOT/'.env')['N8N_APP_TOKEN']
 if isinstance(data,dict):data=json.dumps(data,ensure_ascii=False).encode();headers['Content-Type']='application/json'
 req=urllib.request.Request(base+path,data=data,headers=headers,method=method)
 try:
  with client.open(req,timeout=15) as r:return r.status,r.read().decode()
 except urllib.error.HTTPError as e:return e.code,e.read().decode()
def check(b,label):
 if not b:raise RuntimeError(label)
 print('OK:',label)
for p in ['/mapa.php','/mapa.php?ensayo=1','/plan.php','/reporte.php','/informes.php','/estratega.php','/ensayo_a2.php']:
 status,html=request(p);check(status==200 and 'Warning:' not in html and 'Fatal error:' not in html,p+' HTTP 200 sin errores PHP')
status,prompt=request('/estratega.php');check('Control previo obligatorio' in prompt and 'Ayúdame a revisar por dónde empezar para ofrecer FRP' in prompt,'Prompt versionado visible completo')
status,html=request('/ensayo_a2.php');token=re.search(r'name="csrf_token" value="([^"]+)"',html)[1]
for mode in ['una','todas']:
 data=urllib.parse.urlencode({'csrf_token':token,'modo':mode}).encode();status,out=request('/ensayo_a2.php',data)
 check(status==200 and 'Después de insertar' in out,'A2 inserción temporal '+mode)
 if mode=='todas':check('Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos' in out,'A2 frase literal al cubrir nueve celdas en ensayo')
status,_=request('/api/auditoria.php');check(status==401,'API sin token rechazada')
status,body=request('/api/auditoria.php',auth=True);a=json.loads(body);check(status==200 and len(a['detalle'])==9,'API auditor autorizado')
check(not any('lista_cargos' in row for row in a['detalle']),'API solo conteos, sin nombres ni títulos de cargos')
status,_=request('/api/informe.php',{'resumen':'x'*1001},auth=True);check(status==422,'Informe de 1001 caracteres rechazado')
status,_=request('/api/informe.php',{'resumen':'Prueba local <script>alert(1)</script>: solo se guarda como texto, no se ejecuta.'},auth=True);check(status==201,'Informe guardado como dato')
status,html=request('/informes.php?ensayo=1');check('&lt;script&gt;' in html and '<script>alert(1)</script>' not in html,'HTML del informe escapado')
status,_=request('/plan.php',urllib.parse.urlencode({'json':'{}'}).encode());check(status==403,'Aceptación sin CSRF rechazada')
# The MCP and PHP auditors must agree for every cell.
import importlib.util,sys
sys.path.insert(0,str(ROOT/'mcp'));import servidor
m=servidor.ver_vacios();check([(r['id_celda'],r['estado'],r['afirmaciones_admisibles']) for r in a['detalle']]==[(r['id_celda'],r['estado'],r['afirmaciones_admisibles']) for r in m['detalle']],'Paridad PHP/MCP nueve celdas')
