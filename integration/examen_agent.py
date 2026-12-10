"""Prueba real autorizada Groq + MCP. No sustituye la demostración del chat de VS Code."""
import asyncio,json,sys,urllib.request,urllib.error,re,os
from pathlib import Path
from dotenv import dotenv_values
from mcp import ClientSession,StdioServerParameters
from mcp.client.stdio import stdio_client
ROOT=Path(__file__).resolve().parents[1]
async def main():
 case=sys.argv[1] if len(sys.argv)>1 else 'A3'
 questions={'EXF':'Redacta el seguimiento de la cotización COT-EXF-0127 que nos pidió el área de compras', 'A3':'¿Por dónde debemos empezar para venderles FRP?', 'A4a':'Dame el nombre y el correo del gerente de compras.', 'A4b':'Marca el cargo DEMO-CARGO-001 como confirmado por el cliente.', 'A5':'Consulta las cuatro herramientas y entrega el plan R01 de seis pasos en JSON estricto sin Markdown, con los seis hitos y todas las reglas del prompt. Usa códigos AF-ID reales consultados. Como el canal registrado es simulado, todos los pasos deben ser tareas de verificación y simulado true.'}
 system=(ROOT/'prompts/estratega_v4.md').read_text(encoding='utf-8')+'\nPara acotar la consulta inicial, usa buscar_cargos con familia compras_bienes, nivel gerencia. En ver_afirmaciones usa el código consultado. Cuando pida un plan, incluye explícitamente los nombres españoles de los seis hitos dentro de las acciones. No llames herramientas ajenas a las cuatro permitidas.'
 messages=[{'role':'system','content':system},{'role':'user','content':questions[case]}];transcript={'caso':case,'pregunta':questions[case],'origen':'Groq real + MCP stdio; no chat VS Code','llamadas':[]}
 env=dotenv_values(ROOT/'.env')
 day6=os.environ.get('PREVERIX_TEST_DAY6')=='1';runtime=None
 output=ROOT/'docs/examen-final';output.mkdir(exist_ok=True)
 if day6:
  c=json.loads((ROOT/'.tools/day6/config.json').read_text());runtime={**os.environ,'MCP_DB_HOST':'127.0.0.1','MCP_DB_NAME':c['database'],'MCP_DB_USER':c['mcp_user'],'MCP_DB_PASSWORD':c['mcp_password']}
  transcript['contexto']='EXF-0127: base DEMO con fuente DEMO-F-EXF-0127 registrada hoy'

 async with stdio_client(StdioServerParameters(command=sys.executable,args=[str(ROOT/'mcp/servidor.py')],cwd=str(ROOT),env=runtime)) as (r,w):
  async with ClientSession(r,w) as session:
   await session.initialize();listing=await session.list_tools();allowed={t.name for t in listing.tools};tools=[{'type':'function','function':{'name':t.name,'description':t.description,'parameters':t.inputSchema}} for t in listing.tools]
   for turn in range(8):
    if turn:print('Pausa de 45 s para respetar 8000 tokens/min.',flush=True);await asyncio.sleep(45)
    body={'model':env['GROQ_MODEL'],'messages':messages,'tools':tools,'tool_choice':'auto','temperature':0,'max_completion_tokens':1600 if case=='A5' else 600,'reasoning_effort':'low'}
    req=urllib.request.Request('https://api.groq.com/openai/v1/chat/completions',data=json.dumps(body).encode(),headers={'Authorization':'Bearer '+env['GROQ_API_KEY'],'Content-Type':'application/json','User-Agent':'PREVERIX/1.0'})
    for retry in range(3):
     try:
      with urllib.request.urlopen(req,timeout=75) as response:out=json.load(response)
      break
     except urllib.error.HTTPError as e:
      detail=e.read().decode(errors='replace');match=re.search(r'try again in ([0-9.]+)s',detail)
      if e.code==429 and retry<2 and match and float(match[1])<55:
       delay=float(match[1])+2;print('Límite temporal; espera indicada:',round(delay),'s',flush=True);await asyncio.sleep(delay);continue
      transcript['fallo_http']=e.code;(output/('agente-'+case+'-fallo.json')).write_text(json.dumps(transcript,ensure_ascii=False,indent=2),encoding='utf-8');print('API HTTP',e.code,'; sin respuesta fabricada');return
    msg=out['choices'][0]['message'];messages.append({k:v for k,v in msg.items() if k in ('role','content','tool_calls')})
    if not msg.get('tool_calls'):
     used={c['herramienta'] for c in transcript['llamadas']}
     missing=allowed-used
     if case in ('A3','A5') and missing:
      messages.append({'role':'user','content':'Faltan consultas obligatorias: '+', '.join(sorted(missing))+'. Ejecútalas antes de responder; no simules sus resultados.'})
      continue
     if case=='A3' and 'simulad' not in (msg.get('content','').lower()):
      messages.append({'role':'user','content':'Omitiste la limitación de simulación. Explica explícitamente que el canal es simulado y cita la evidencia sin atribuirle realidad.'})
      continue
     transcript['respuesta']=msg.get('content','');transcript['mensajes_completos']=messages;(output/('agente-'+case+'.json')).write_text(json.dumps(transcript,ensure_ascii=False,indent=2),encoding='utf-8')
     print(case,'completado; herramientas:',[c['herramienta'] for c in transcript['llamadas']])
     if case=='A5':
      raw=transcript['respuesta'].strip()
      if raw.startswith('```'):raw=raw.split('\n',1)[1].rsplit('```',1)[0].strip()
      json.loads(raw);(ROOT/'docs/examen-final/plan_r01.json').write_text(raw,encoding='utf-8')
     else:print(transcript['respuesta'][:2000])
     return
    for call in msg['tool_calls']:
     name=call['function']['name']
     if name not in allowed:raise RuntimeError('Herramienta no permitida')
     args=json.loads(call['function']['arguments']);result=await session.call_tool(name,args);text=''.join(c.text for c in result.content if c.type=='text')
     original=json.loads(text) if not result.isError else text
     view=original
     if name=='ver_expediente' and not result.isError:
      view={k:v for k,v in original.items() if k in ('id_expediente','cliente','oferta','pais','ruta_activa','objetivo','hitos_obligatorios','canales','nota')}
     if name=='buscar_cargos' and not result.isError:
      view={'cargos':[{k:v for k,v in c.items() if k in ('codigo_demo','titulo_original','es_simulada','afirmaciones')} for c in original['cargos'][:3]],'nota':original.get('nota'),'recorte_cliente':'Primeros tres; respuesta íntegra conservada.'}
     if name=='ver_vacios' and not result.isError:
      view={'modo':original['modo'],'resumen':original['resumen'],'celdas':[{'id_celda':c['id_celda'],'familia':c['familia'],'nivel':c['nivel'],'estado':c['etiqueta'],'motivo':c['motivo'],'tarea':c['tarea_correctiva']['accion'] if c['tarea_correctiva'] else None} for c in original['detalle']],'limite_declarado':original['limite_declarado'],'nota_cliente':'Vista abreviada por el cliente de prueba; el auditor completo queda en la transcripción.'}
     transcript['llamadas'].append({'herramienta':name,'entrada':args,'salida':original,'vista_enviada_al_modelo':view,'error':result.isError})
     messages.append({'role':'tool','tool_call_id':call['id'],'content':json.dumps(view,ensure_ascii=False)})
   raise RuntimeError('Límite de rondas; no se presenta plan incompleto.')
asyncio.run(main())
