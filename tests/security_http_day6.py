"""S1/S2/S4/S6: pruebas reales en DEMO aislada, sin servicios externos."""
import urllib.request,urllib.error,urllib.parse,http.cookiejar,re,json,base64
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1];cfg=json.loads((ROOT/'.tools/day6/config.json').read_text());BASE='http://127.0.0.1:8006'
jar=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar));results=[]
def req(path,data=None,operator=False):
 headers={}
 if operator:headers['Authorization']='Basic '+base64.b64encode((cfg['operator_user']+':'+cfg['operator_password']).encode()).decode()
 if isinstance(data,dict):data=urllib.parse.urlencode(data).encode()
 try:
  with client.open(urllib.request.Request(BASE+path,data=data,headers=headers),timeout=15) as r:return r.status,r.read().decode(),r.url
 except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url

def check(yes,label):
 results.append({'prueba':label,'aprobado':bool(yes)})
 if not yes:raise RuntimeError(label)
 print('OK:',label)
s,h,_=req('/directorio.php?familia='+urllib.parse.quote("' OR '1'='1"));check(s==400 and 'SQLSTATE' not in h,'S1 filtro SQL rechazado sin diagnóstico SQL')
s,h,_=req('/afirmacion.php');token=re.search(r'name="csrf_token" value="([^"]+)"',h)[1]
base={'csrf_token':token,'modo':'registrar','sujeto':'cargo:1','atributo':'seguridad_d6','id_fuente':'4','valor':'dato simulado','cita_literal':'[FIXTURE DEMO] prueba de seguridad','estado_evidencia':'reportado_tercero','estado_vigencia':'vigencia_pendiente'}
bad={**base,'id_fuente':"' OR '1'='1"};s,h,_=req('/afirmacion.php',bad,True);print('Diagnóstico S1:',s, 'SQLSTATE' in h, 'PDOException' in h);(ROOT/'.tools/day6/http-diagnostico.html').write_text(h,encoding='utf-8');check(s==422 and 'SQLSTATE' not in h and 'PDOException' not in h,'S1 fuente SQL en P4 rechazada')
s,h,_=req('/afirmacion.php',base);check(s==401,'Escritura anónima protegida')
xss={**base,'valor':'<script>alert(1)</script>'};s,h,url=req('/afirmacion.php',xss,True);check(s==200 and '/detalle.php' in url,'S2 afirmación XSS registrada como dato');check('&lt;script&gt;alert(1)&lt;/script&gt;' in h and '<script>alert(1)</script>' not in h,'S2 script visible escapado, sin elemento ejecutable')
check('C:\\' not in h and 'SQLSTATE' not in h,'S6 respuesta normal sin diagnósticos internos')
(ROOT/'docs/resultados-dia6').mkdir(exist_ok=True);(ROOT/'docs/resultados-dia6/seguridad-http.json').write_text(json.dumps(results,ensure_ascii=False,indent=2),encoding='utf-8')
