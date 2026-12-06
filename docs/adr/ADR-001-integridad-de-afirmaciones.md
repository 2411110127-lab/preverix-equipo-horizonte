# ADR-001 — Dónde se hace cumplir INV-1: integridad de afirmaciones sin fuente

**Estado:** aceptado  
**Fecha:** 4 de diciembre de 2026  
**Autor:** Eloy Francesco Matos Guando — Equipo Horizonte  
**Invariante que atiende:** INV-1 («una afirmación sin fuente no se guarda»)  
**Requisitos relacionados:** R-01, R-14  
**Tareas relacionadas:** T-004, T-009, T-011, T-028

---

## Contexto

PREVERIX almacena afirmaciones atómicas sobre cargos, personas y vínculos de Minera Las Bambas. La regla más fundamental del caso es que ningún dato factual existe sin una fuente identificable que respalde ese atributo concreto (INV-1, Regla 1 del Documento 1). Si una afirmación sin fuente llega a persistir en la base de datos, el directorio se contamina con datos no verificables que el sistema no puede distinguir de datos respaldados.

El sistema tiene tres puntos donde puede rechazar una afirmación sin fuente:

1. **La capa de aplicación PHP**, antes de emitir cualquier consulta a la base de datos.
2. **La base de datos MySQL**, mediante restricción `NOT NULL` y `FOREIGN KEY` sobre `id_fuente`.
3. **El flujo de orquestación n8n**, antes de llamar al endpoint PHP.

La pregunta es: ¿en cuál de estos puntos se hace cumplir la restricción, y cuál es el punto de responsabilidad primaria?

---

## Decisión

**La integridad de INV-1 se hace cumplir en dos capas simultáneas y complementarias: PHP (capa de aplicación) como primera línea, y MySQL (base de datos) como refuerzo estructural. n8n no valida datos de negocio.**

Concretamente:

- `AfirmacionValidator.php` verifica, antes de emitir el INSERT, que `id_fuente` no es nulo y que ese identificador existe como registro en la tabla `fuente`. Si la verificación falla, la operación se rechaza con motivo específico («fuente ausente» o «fuente no encontrada») y se registra en el log de validación.
- La tabla `afirmacion` define `id_fuente INT NOT NULL` con `FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente) ON DELETE RESTRICT ON UPDATE RESTRICT`. Esto impide que cualquier INSERT que eluda la capa PHP también persista.
- n8n no recibe ni valida datos de negocio; solo orquesta el flujo entre componentes.

---

## Alternativas descartadas

### Alternativa A — Solo en la base de datos (MySQL únicamente)

**Descripción:** confiar exclusivamente en `NOT NULL` y `FOREIGN KEY` de MySQL para rechazar afirmaciones sin fuente, sin validación PHP.

**Por qué se descartó:**
- MySQL devuelve errores genéricos de FK que no indican al usuario el motivo específico del rechazo («fuente ausente» vs. «fuente no encontrada» vs. «fuente de tipo incorrecto»).
- El log de validación del extractor, que debe registrar candidatos rechazados con sus motivos individuales (R-01 criterio 3), no puede construirse desde la capa de base de datos.
- La vista previa de candidatos aceptados y rechazados antes del INSERT (R-14 criterio 5) requiere validación en PHP antes de emitir cualquier consulta.
- Una restricción de FK bloquea el INSERT pero no produce el resultado parcial visible que el usuario necesita ver (R-01 criterio 4).

### Alternativa B — Solo en PHP (sin restricción en MySQL)

**Descripción:** toda la lógica en `AfirmacionValidator.php`; la tabla `afirmacion` permite `id_fuente NULL`.

**Por qué se descartó:**
- Cualquier acceso directo a la base de datos que eluda la capa PHP (scripts de migración, herramientas de administración, bugs de codificación) podría insertar afirmaciones sin fuente sin ningún mecanismo de rechazo.
- Para un PMV que almacena evidencias que respaldan decisiones comerciales reales, una restricción solo en software sin respaldo en la base de datos es insuficiente.
- El Documento 2 exige que INV-1 tenga un «elemento concreto de design.md»; una restricción puramente en PHP no es visible en el modelo de datos.

### Alternativa C — En n8n (antes de llamar al endpoint PHP)

**Descripción:** n8n valida que el JSON del extractor incluye `id_fuente` antes de pasarlo a PHP.

**Por qué se descartó:**
- n8n no tiene acceso directo a la base de datos MySQL para verificar que `id_fuente` existe como registro real, solo podría verificar que el campo no es nulo.
- Los flujos de ingreso de afirmaciones que no pasan por el extractor (registro manual desde la interfaz) no pasarían por n8n, dejando esa ruta sin protección.
- Mezclar validación de negocio en la capa de orquestación crea una dependencia frágil: si se añade un nuevo punto de ingreso, la validación en n8n debe duplicarse.

---

## Consecuencias

**Positivas:**
- Toda afirmación en la base de datos tiene garantía doble: PHP rechaza con mensaje útil, MySQL impide la persistencia si PHP es eludido.
- El log de validación del extractor puede distinguir entre candidatos rechazados por «fuente ausente», «fuente no encontrada» y «fuente de tipo incorrecto» (tres motivos distintos en `AfirmacionValidator`).
- La vista previa de candidatos antes del INSERT es viable porque PHP valida sin emitir consultas de escritura.
- La restricción `FOREIGN KEY … RESTRICT` impide también borrar una fuente que ya respalda afirmaciones, protegiendo la integridad referencial en sentido inverso.

**Negativas / compromisos:**
- La validación en PHP y en MySQL es redundante para el camino feliz; añade una consulta `SELECT` de existencia en `AfirmacionValidator` antes de cada INSERT.
- Si la tabla `fuente` crece mucho, el `SELECT` de verificación puede impactar el rendimiento; para el PMV (un expediente, decenas de fuentes) esto no es un problema práctico.
- La duplicación exige mantener sincronizados los criterios de rechazo en PHP y la definición DDL; un cambio en uno debe reflejarse en el otro.
