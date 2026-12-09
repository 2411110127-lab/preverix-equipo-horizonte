"""Arranque local sin imprimir tokens. Conserva la instalación de semana 12."""
from pathlib import Path
import os,sys,subprocess
root=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(root/'mcp/.venv/Lib/site-packages'))
from dotenv import dotenv_values
v=dotenv_values(root/'.env');env=dict(os.environ)
env.update({'N8N_USER_FOLDER':str(root/'.tools/n8n-user'),'PREVERIX_N8N_TOKEN':v.get('N8N_APP_TOKEN',''),'N8N_BLOCK_ENV_ACCESS_IN_NODE':'false','N8N_DIAGNOSTICS_ENABLED':'false','N8N_LISTEN_ADDRESS':'127.0.0.1','GENERIC_TIMEZONE':'America/Lima'})
bin=root/'.tools/n8n/node_modules/n8n/bin/n8n'
args=sys.argv[1:] or ['start']
if args[0]=='execute':env['N8N_RUNNERS_ENABLED']='false';env['N8N_RUNNERS_BROKER_PORT']='5681'
raise SystemExit(subprocess.call(['node',str(bin),*args],env=env,cwd=root))
