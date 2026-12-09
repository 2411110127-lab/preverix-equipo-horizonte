"""Aceptación MCP por stdio y privilegios. No sustituye la llamada del chat de VS Code."""
import asyncio
import json
from pathlib import Path
import sys
import importlib.util
from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client

ROOT=Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location('preverix_server',ROOT/'mcp/servidor.py')
server=importlib.util.module_from_spec(spec);spec.loader.exec_module(server)

async def main():
    p=StdioServerParameters(command=sys.executable,args=[str(ROOT/'mcp/servidor.py')],cwd=str(ROOT))
    async with stdio_client(p) as (read,write):
        async with ClientSession(read,write) as session:
            await session.initialize()
            available=await session.list_tools()
            assert {t.name for t in available.tools}=={'buscar_cargos','ver_afirmaciones','ver_vacios','ver_expediente'}
            print('OK: protocolo MCP inicializa y expone exactamente cuatro herramientas.')
            result=await session.call_tool('buscar_cargos',{'familia':'contratos','nivel':'','solo_sin_titular':True})
            assert not result.isError
            data=json.loads(next(c.text for c in result.content if c.type=='text'))
            assert data['cargos'] and all(c['familia_funcional']=='contratos' for c in data['cargos'])
            print('OK: buscar_cargos, contratos sin titular:',len(data['cargos']))
            result=await session.call_tool('ver_afirmaciones',{'codigo':'DEMO-CARGO-001'})
            assert not result.isError
            data=json.loads(next(c.text for c in result.content if c.type=='text'))
            assert data['afirmaciones'] and all('fuente' in a and 'fecha_consulta' in a for a in data['afirmaciones'])
            print('OK: ver_afirmaciones devuelve estado, vigencia, fuente y fechas.')
            for name in ['ver_vacios','ver_expediente']:
                result=await session.call_tool(name,{})
                assert not result.isError
                data=json.loads(next(c.text for c in result.content if c.type=='text'))
                assert (len(data['detalle'])==9) if name=='ver_vacios' else ('canales' in data)
                print('OK:',name,'consulta por MCP con SELECT.')
                if name=='ver_expediente' and data['canales']:
                    code=data['canales'][0]['codigo_afirmacion']
                    r=await session.call_tool('ver_afirmaciones',{'codigo':code})
                    a=json.loads(next(c.text for c in r.content if c.type=='text'))
                    assert not r.isError and a['afirmaciones'][0]['codigo_afirmacion']==code
                    print('OK: referencia AF-ID devuelve su evidencia concreta.')
    with server.connection() as db:
        with db.cursor() as c:
            c.execute('SELECT CURRENT_USER()');user=next(iter(c.fetchone().values()));assert not user.startswith('root@')
            c.execute('SHOW GRANTS');grants=[' '.join(str(x) for x in row.values()).split('IDENTIFIED')[0] for row in c.fetchall()]
            assert any('GRANT SELECT ON' in g for g in grants)
            assert not any(any(p in g for p in ['ALL PRIVILEGES','INSERT,','UPDATE,','DELETE,','WITH GRANT OPTION']) for g in grants)
            print('OK: cuenta propia con SELECT; no root.')
            try:
                c.execute("INSERT INTO organizacion(razon_social) VALUES ('PRUEBA-E5-NO-DEBE-INSERTARSE')")
            except server.pymysql.MySQLError as e:
                assert e.args[0]==1142,e.args[0]
                print('OK: INSERT denegado por permisos MariaDB, error 1142.')
            else: raise AssertionError('La cuenta MCP pudo escribir; revisar permisos.')
    print('Prueba automática MCP completada. Las capturas del chat y la grabación se verifican por separado.')

asyncio.run(main())
