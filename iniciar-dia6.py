"""Arranca DEMO Día 6 con usuario no root. Configuración privada en .tools/day6."""
from pathlib import Path
import json,os,subprocess,sys
root=Path(__file__).resolve().parent;c=json.loads((root/'.tools/day6/config.json').read_text())
env=dict(os.environ);env.update({'PREVERIX_DAY6':'1','PREVERIX_DB_HOST':'127.0.0.1','PREVERIX_DB_NAME':c['database'],'PREVERIX_DB_USER':c['app_user'],'PREVERIX_DB_PASS':c['app_password'],'PREVERIX_OPERATOR_USER':c['operator_user'],'PREVERIX_OPERATOR_PASSWORD':c['operator_password'],'PREVERIX_PLAN_FILE':str(root/'.tools/day6/plan-propuesta.json')})
raise SystemExit(subprocess.call(['C:/xampp/php/php.exe','-d','display_errors=0','-S','127.0.0.1:8006','-t',str(root/'app/public')],env=env,cwd=root))
