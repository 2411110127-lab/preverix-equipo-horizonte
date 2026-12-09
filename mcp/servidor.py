"""MCP stdio. Cuatro herramientas; cuenta local de SELECT, nunca root."""
from pathlib import Path
import re
import os
import pymysql
from dotenv import dotenv_values
from mcp.server.fastmcp import FastMCP

ROOT = Path(__file__).resolve().parents[1]
mcp = FastMCP('PREVERIX solo lectura')

def settings():
    values = {**dotenv_values(ROOT / '.env'), **{k:v for k,v in os.environ.items() if k.startswith('MCP_DB_')}}
    if not values.get('MCP_DB_USER') or values['MCP_DB_USER'].lower()=='root':
        raise RuntimeError('Configura una cuenta MCP propia de SELECT; root está prohibido.')
    return values

def connection():
    v = settings()
    return pymysql.connect(host=v.get('MCP_DB_HOST','127.0.0.1'),port=int(v.get('MCP_DB_PORT','3306')),
        user=v['MCP_DB_USER'],password=v.get('MCP_DB_PASSWORD',''),database=v['MCP_DB_NAME'],
        charset='utf8mb4',cursorclass=pymysql.cursors.DictCursor,connect_timeout=5,read_timeout=10,autocommit=True)

def claims(db,kind,identifier,only=None):
    with db.cursor() as c:
        c.execute('''SELECT a.id_afirmacion,a.atributo,a.valor,a.cita_literal,a.version,
        e.etiqueta estado,v.etiqueta vigencia,f.url_o_documento fuente,
        CAST(f.fecha_dato AS CHAR) fecha_dato,CAST(f.fecha_consulta AS CHAR) fecha_consulta,
        f.codigo_demo codigo_fuente,f.es_simulada simulado
        FROM afirmacion a JOIN fuente f ON f.id_fuente=a.id_fuente
        JOIN cat_estado_evidencia e ON e.id_estado_evidencia=a.id_estado_evidencia
        JOIN cat_estado_vigencia v ON v.id_estado_vigencia=a.id_estado_vigencia
        WHERE a.tipo_sujeto=%s AND a.id_sujeto=%s AND a.es_historico=0 AND (%s IS NULL OR a.id_afirmacion=%s)
        ORDER BY a.id_afirmacion LIMIT 100''',(kind,identifier,only,only))
        rows=c.fetchall()
        for row in rows: row['codigo_afirmacion']='AF-'+str(row['id_afirmacion'])
        return rows

@mcp.tool()
def buscar_cargos(familia: str='', nivel: str='', solo_sin_titular: bool=False) -> dict:
    """Consulta cargos con filtros permitidos. No escribe ni infiere titulares. Máximo 100 resultados."""
    families=['','compras_bienes','contratos','materiales_almacenes']
    levels=['','gerencia','jefatura_superintendencia','profesional']
    if familia not in families or nivel not in levels: raise ValueError('Familia o nivel no permitido.')
    where=[];params=[]
    if familia: where.append('c.familia_funcional=%s');params.append(familia)
    if nivel: where.append('c.nivel_jerarquico=%s');params.append(nivel)
    if solo_sin_titular: where.append("NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.id_cargo=c.id_cargo AND v.estado_vinculo<>'inactivo')")
    sql='SELECT c.id_cargo,c.codigo_demo,c.titulo_original,c.idioma_titulo,c.titulo_es,c.familia_funcional,c.nivel_jerarquico,c.es_simulada FROM cargo c'
    if where: sql+=' WHERE '+' AND '.join(where)
    sql+=' ORDER BY c.id_cargo LIMIT 101'
    with connection() as db:
        with db.cursor() as c: c.execute(sql,params);rows=c.fetchall()
        more=len(rows)>100;rows=rows[:100]
        for row in rows:
            row['afirmaciones']=claims(db,'cargo',row['id_cargo'])
            row['estado']=[x['estado'] for x in row['afirmaciones']] or ['Sin afirmación directa documentada']
            row['codigo']=row['codigo_demo'] or 'CARGO-'+str(row['id_cargo'])
    return {'cargos':rows,'hay_mas':more,'limite':100,'nota':'Datos no exhaustivos. Simulado no acredita hechos reales. No se infiere autoridad de compra.'}

@mcp.tool()
def ver_afirmaciones(codigo: str) -> dict:
    """Recibe AF-ID de afirmación, código DEMO de cargo/persona o CARGO-ID/PERSONA-ID; devuelve evidencia y fechas."""
    if not re.fullmatch(r'[A-Za-z0-9-]{1,40}',codigo): raise ValueError('Código inválido.')
    with connection() as db:
        if codigo.startswith('AF-') and codigo[3:].isdigit():
            with db.cursor() as c:
                c.execute('SELECT tipo_sujeto,id_sujeto FROM afirmacion WHERE id_afirmacion=%s AND es_historico=0',(int(codigo[3:]),));row=c.fetchone()
            return {'codigo':codigo,'afirmaciones':claims(db,row['tipo_sujeto'],row['id_sujeto'],int(codigo[3:])) if row else [],'nota':'Una marca Simulado no acredita hechos reales.'}
        for table,field in [('cargo','codigo_demo'),('persona','identificador')]:
            with db.cursor() as c:
                c.execute(f'SELECT id_{table} id FROM {table} WHERE {field}=%s',(codigo,));r=c.fetchone()
                if not r and codigo.startswith(table.upper()+'-') and codigo.split('-')[-1].isdigit():
                    c.execute(f'SELECT id_{table} id FROM {table} WHERE id_{table}=%s',(int(codigo.split('-')[-1]),));r=c.fetchone()
            if r:return {'tipo':table,'codigo':codigo,'afirmaciones':claims(db,table,r['id']),'limite':100}
    return {'codigo':codigo,'afirmaciones':[],'nota':'Sin hallazgo para el código indicado; no prueba inexistencia.'}

@mcp.tool()
def ver_vacios() -> dict:
    """Auditor determinista de nueve celdas; consultas SELECT con la misma cuenta MCP. No usa IA."""
    import sys
    sys.path.insert(0,str(ROOT/'mcp'))
    from auditor import audit
    with connection() as db:return audit(db)

@mcp.tool()
def ver_expediente() -> dict:
    """Ficha, seis hitos R01 y canales con códigos AF-ID. Los datos simulados no son canales reales acreditados."""
    with connection() as db:
        with db.cursor() as c:
            c.execute('SELECT id_expediente,id_organizacion,cliente,oferta,pais,ruta_activa,objetivo FROM expediente ORDER BY id_expediente LIMIT 1')
            e=c.fetchone()
            if not e:return {'nota':'Expediente no registrado'}
            c.execute('SELECT id_accion,paso,estado_accion,canal,confianza,pertinencia FROM accion_r01 WHERE id_expediente=%s ORDER BY id_accion',(e['id_expediente'],))
            e['acciones_r01']=c.fetchall()
        e['hitos_obligatorios']=['registro','categoría','interlocutor','presentación','evaluación','solicitud de cotización']
        e['afirmaciones_organizacion']=claims(db,'organizacion',e['id_organizacion'])
        e['canales']=[a for a in e['afirmaciones_organizacion'] if a['atributo']=='canal']
        e['advertencia']='El plan no garantiza una solicitud de cotización. No se infiere autoridad de compra ni contactos personales.'
        return e

if __name__=='__main__':
    mcp.run(transport='stdio')
