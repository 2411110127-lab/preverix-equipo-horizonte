"""Exponer únicamente la DEMO 8006. Requiere cuenta y token del usuario."""
from pathlib import Path
import os,sys,subprocess
root=Path(__file__).resolve().parent;sys.path.insert(0,str(root/'mcp/.venv/Lib/site-packages'))
from dotenv import dotenv_values
v=dotenv_values(root/'.env');token=v.get('NGROK_AUTHTOKEN','')
if not token:raise SystemExit('Falta NGROK_AUTHTOKEN en .env. No se ha abierto ningún túnel.')
env={**os.environ,'NGROK_AUTHTOKEN':token}
raise SystemExit(subprocess.call([str(root/'.tools/ngrok/bin/ngrok.exe'),'http','http://127.0.0.1:8006','--log=stdout','--log-format=json'],env=env,cwd=root))
