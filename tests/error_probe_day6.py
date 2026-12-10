import subprocess,os,json,urllib.request,urllib.error,time
from pathlib import Path
root=Path(__file__).resolve().parents[1];c=json.loads((root/'.tools/day6/config.json').read_text());env=dict(os.environ);env.update({'PREVERIX_DAY6':'1','PREVERIX_DB_HOST':'127.0.0.1','PREVERIX_DB_PORT':'1','PREVERIX_DB_NAME':c['database'],'PREVERIX_DB_USER':c['app_user'],'PREVERIX_DB_PASS':c['app_password']})
p=subprocess.Popen(['C:/xampp/php/php.exe','-d','display_errors=0','-S','127.0.0.1:8007','-t',str(root/'app/public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL,creationflags=subprocess.CREATE_NO_WINDOW)
try:
 for attempt in range(20):
  try:
   with urllib.request.urlopen('http://127.0.0.1:8007/mapa.php',timeout=5) as r:status=r.status;body=r.read().decode();break
  except urllib.error.HTTPError as e:status=e.code;body=e.read().decode();break
  except urllib.error.URLError:time.sleep(.15)
 else:raise RuntimeError('Servidor de prueba no disponible')
 assert status==503 and all(s not in body for s in ['SQLSTATE','PDOException','C:\\Users',c['app_password']])
 (root/'docs/resultados-dia6/error-controlado.json').write_text(json.dumps({'estado_http':status,'mensaje':body,'aprobado':True}),encoding='utf-8');print('S6: HTTP 503 controlado, sin rutas, SQL ni secretos.')
finally:p.terminate();p.wait(timeout=10)
