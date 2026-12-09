"""Auditor de lectura con las mismas reglas PHP; comprobado por paridad en tests."""
CIERRE='Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos'
LABELS={'no_aplica':'No aplica','sin_evidencia':'Sin evidencia','solo_sugerida':'Solo sugerida','evidencia_parcial':'Evidencia parcial','con_evidencia_cliente':'Con evidencia del cliente'}
def state(applicable,rows):
 if not applicable:return 'no_aplica'
 if not rows:return 'sin_evidencia'
 states={r['estado'] for r in rows}
 if states & {'confirmado_cliente','corroborado_independiente'}:return 'con_evidencia_cliente'
 if states <= {'sugerido_preverix','pendiente_conflicto'}:return 'solo_sugerida'
 return 'evidencia_parcial'
def audit(db):
 with db.cursor() as c:
  c.execute('SELECT * FROM celda_matriz WHERE id_expediente=1 ORDER BY id_celda');cells=c.fetchall()
  c.execute('SELECT c.* FROM cargo c JOIN expediente e ON e.id_organizacion=c.id_organizacion WHERE e.id_expediente=1');cargos=c.fetchall()
  c.execute('SELECT a.*,ee.codigo estado,ev.codigo vigencia,f.es_simulada fuente_simulada FROM afirmacion a JOIN fuente f ON f.id_fuente=a.id_fuente JOIN cat_estado_evidencia ee ON ee.id_estado_evidencia=a.id_estado_evidencia JOIN cat_estado_vigencia ev ON ev.id_estado_vigencia=a.id_estado_vigencia WHERE a.id_expediente=1 AND a.es_historico=0');claims=c.fetchall()
  c.execute("SELECT * FROM vinculo WHERE id_cargo IS NOT NULL AND estado_vinculo<>'inactivo'");links=c.fetchall()
 if len(cells)!=9:raise ValueError('Se requieren nueve celdas')
 detail=[];gaps=[]
 for cell in cells:
  cs=[c for c in cargos if c['familia_funcional']==cell['familia_funcional'] and c['nivel_jerarquico']==cell['nivel_jerarquico']];ids={c['id_cargo'] for c in cs};allrows=[];eligible=[]
  for a in claims:
   direct=a['tipo_sujeto']=='cargo' and a['id_sujeto'] in ids
   matched=[l for l in links if l['id_cargo'] in ids and ((a['tipo_sujeto']=='persona' and a['id_sujeto']==l['id_persona']) or (a['tipo_sujeto']=='vinculo' and a['id_sujeto']==l['id_vinculo']))]
   if not direct and not matched:continue
   allrows.append(a)
   simulated=a['fuente_simulada'] or any(l['es_simulada'] for l in matched) or any(c['es_simulada'] for c in cs if direct and c['id_cargo']==a['id_sujeto'])
   if not simulated and a['vigencia']=='vigente_evidencia':eligible.append(a)
  st=state(cell['aplicable'],eligible)
  reasons={'no_aplica':'Celda marcada como no aplicable.','sin_evidencia':'Sin afirmaciones vigentes admisibles; DEMO no acredita cobertura real.','solo_sugerida':'Solo sugerencias o datos pendientes.','evidencia_parcial':'Respaldo parcial sin confirmación vigente del cliente o corroboración independiente.','con_evidencia_cliente':'Existe respaldo vigente confirmado o corroborado.'}
  f={'compras_bienes':('compras','procurement'),'contratos':('contratos','contracts'),'materiales_almacenes':('materiales almacenes','materials warehouse')}[cell['familia_funcional']]
  n={'gerencia':('gerente','manager'),'jefatura_superintendencia':('jefatura superintendencia','head superintendent'),'profesional':('especialista','specialist')}[cell['nivel_jerarquico']]
  task=None if st in ('no_aplica','con_evidencia_cliente') else {'motivo':reasons[st],'consulta_es':f'"Minera Las Bambas" "{f[0]}" "{n[0]}"','consulta_en':f'"Las Bambas" "{f[1]}" "{n[1]}"','origen':'codigo','accion':'Investigar fuentes públicas oficiales y verificar el atributo antes de confirmar.'}
  critical={'compras_bienes/jefatura_superintendencia':('"Minera Las Bambas" "compras" "jefe"','"Las Bambas" "procurement" "head"'),'compras_bienes/profesional':('"Minera Las Bambas" "comprador"','"Las Bambas" "buyer"'),'materiales_almacenes/jefatura_superintendencia':('"Minera Las Bambas" "almacenes" "superintendente"','"Las Bambas" "warehouse" "superintendent"')}
  if task and cell['familia_funcional']+'/'+cell['nivel_jerarquico'] in critical:task['consulta_es'],task['consulta_en']=critical[cell['familia_funcional']+'/'+cell['nivel_jerarquico']]
  row={'id_celda' :cell['id_celda'],'familia':cell['familia_funcional'],'nivel':cell['nivel_jerarquico'],'estado':st,'etiqueta':LABELS[st],'motivo':reasons[st],'cargos':len(cs),'afirmaciones':len(allrows),'afirmaciones_admisibles':len(eligible),'tarea_correctiva':task}
  detail.append(row)
  if task:gaps.append(row)
 return {'id_expediente':1,'modo':'evidencia_real','detalle':detail,'vacios':gaps,'resumen':{'celdas_con_evidencia':sum(c['estado']=='con_evidencia_cliente' for c in detail),'celdas_vacias':sum(c['estado']=='sin_evidencia' for c in detail),'total_vacios':len(gaps),'cobertura_total':False,'recomendaciones_disponibles':True},'limite_declarado':{'nota':'La ausencia de evidencia no implica inexistencia; la investigación no es exhaustiva.' if gaps else CIERRE}}
