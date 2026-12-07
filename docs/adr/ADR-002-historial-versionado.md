# ADR-002 — Cómo se implementa el historial sin sobrescritura (INV-6)

**Estado:** aceptado  
**Fecha:** 4 de diciembre de 2026  
**Autor:** Eloy Francesco Matos Guando — Equipo Horizonte  
**Invariante que atiende:** INV-6 («una corrección no sobrescribe: crea una nueva versión y la anterior pasa a histórico»)  
**Requisitos relacionados:** R-10  
**Tareas relacionadas:** T-004, T-012, T-022, T-030

---

## Contexto

PREVERIX registra evidencias que respaldan decisiones comerciales. Una afirmación sobre un cargo o canal puede cambiar a medida que se consultan nuevas fuentes: el dato antiguo no desaparece, sino que queda como registro de lo que se sabía en un momento dado. El sistema debe permitir corregir una afirmación sin perder la versión anterior, y sin que el directorio muestre datos obsoletos como vigentes.

El caso plantea una restricción explícita (INV-6): una corrección no sobrescribe. La versión anterior pasa a «histórico». Adicionalmente, el estado de vigencia semántico «Histórico» es distinto del indicador técnico de versión reemplazada, y ambos deben poderse asignar independientemente.

Existen tres patrones principales para implementar historial inmutable en una base de datos relacional:

1. **Tabla de versiones separada** (*shadow table*): una tabla `afirmacion` con solo la versión actual, y una tabla `afirmacion_historial` que recibe las versiones desplazadas.
2. **Tabla única con columnas de versión** (*append-only* con indicador): todas las versiones coexisten en la misma tabla `afirmacion`; una columna `es_historico` distingue la versión activa de las históricas.
3. **Tabla de diferencias** (*delta table*): almacena solo los campos que cambian entre versiones, reconstruyendo el estado actual aplicando deltas en orden.

---

## Decisión

**Se implementa el patrón de tabla única con columnas de versión (`append-only`) usando `id_afirmacion` como ID numérico de cada fila y `version`, `es_historico` e `id_afirmacion_raiz BINARY(16)` para agrupar la historia.**

El mecanismo concreto es:

- Cada fila de `afirmacion` conserva `id_afirmacion BIGINT UNSIGNED AUTO_INCREMENT` como identificador de esa versión, `version INT NOT NULL DEFAULT 1`, `es_historico TINYINT(1) NOT NULL DEFAULT 0` e `id_afirmacion_raiz BINARY(16) NOT NULL`.
- En el alta de v1, el servidor PHP genera una raíz de 16 bytes mediante `random_bytes(16)` y la enlaza con un parámetro preparado. Si `random_bytes` falla, el alta se cancela antes de cualquier INSERT y no se usa fallback. Las versiones posteriores reutilizan la raíz almacenada; el navegador no envía una raíz arbitraria.
- `id_afirmacion_raiz_referencia` es NULL en v1 y, en versiones posteriores, es una FK al `id_afirmacion` numérico de la fila v1. Las referencias a versiones concretas también usan `id_afirmacion`.
- El cliente envía el `id_afirmacion` de una versión concreta y `version_esperada` (la versión que vio antes de editar). La transacción bloquea esa fila con `FOR UPDATE`, obtiene de ella la raíz, compara `version_esperada` y rechaza la operación si difieren. Esto implementa control de concurrencia optimista sin confiar en una raíz suministrada por el navegador.
- El UPDATE de la versión anterior incluye `AND version = :version_esperada` como guarda adicional. Si el UPDATE no afecta exactamente una fila, la transacción hace ROLLBACK antes del INSERT.
- El trigger valida que v1 inicie una raíz nueva y que cada versión posterior use la misma raíz binaria, sujeto, atributo y numeración consecutiva.
- Un índice `UNIQUE (id_afirmacion_raiz, version)` en MariaDB actúa como última barrera: si la lógica de aplicación fallara y se intentara insertar una versión duplicada, la base rechaza el INSERT con error de clave duplicada, que provoca ROLLBACK.
- El directorio en vista normal muestra solo filas con `es_historico = 0`. El historial completo está disponible consultando por `id_afirmacion_raiz`.
- El estado de vigencia `historico` del catálogo es una clasificación semántica asignada por el usuario; no está acoplada a `es_historico`. Asignar ese estado genera una nueva versión (INV-6), lo que marca la anterior como `es_historico = 1`.

### Enmienda D3-9 — raíz binaria compatible con MariaDB 10.4.32

La primera importación temporal produjo `ERROR 1901 (HY000)`: MariaDB 10.4.32 no permite usar una columna `AUTO_INCREMENT` dentro de la expresión de una columna generada. Por ello, la raíz generada desde `id_afirmacion` queda descartada. La raíz `BINARY(16)` creada por PHP en v1 preserva el ID numérico de cada versión, evita valores provisionales y permite que la columna generada de versión actual dependa solo de `id_afirmacion_raiz` y `es_historico`.

---

## Alternativas descartadas

### Alternativa A — Tabla de versiones separada (`afirmacion` + `afirmacion_historial`)

**Descripción:** `afirmacion` contiene solo la versión actual de cada afirmación. Al corregir, la fila actual se mueve a `afirmacion_historial` y se inserta la nueva en `afirmacion`.

**Por qué se descartó:**
- Requiere mover filas entre tablas (DELETE + INSERT en `afirmacion_historial`), lo que complica las transacciones y el bloqueo pesimista.
- Las FK desde otras tablas (p.ej. `accion_r01.id_afirmacion_sustento`) apuntan a `afirmacion`; si la fila se mueve a `afirmacion_historial`, esas FK quedan rotas o deben actualizarse.
- Las consultas de historial requieren UNION o JOIN entre dos tablas, lo que añade complejidad a las vistas de directorio y auditor.
- Para el PMV (un expediente, decenas de afirmaciones), la complejidad de mantenimiento supera el beneficio de tener la tabla principal más pequeña.

### Alternativa B — Tabla de diferencias (`delta table`)

**Descripción:** cada corrección almacena solo los campos que cambian. El estado actual de una afirmación se reconstruye aplicando todos los deltas en orden desde la versión base.

**Por qué se descartó:**
- La reconstrucción del estado actual requiere una consulta acumulativa (fold/reduce sobre todos los deltas), que es más costosa y compleja que un SELECT directo.
- El modelo de datos se vuelve más difícil de auditar: para ver el valor actual de una afirmación hay que ejecutar lógica de aplicación, no solo leer una fila.
- Los criterios de aceptación de R-10 exigen que el directorio muestre «únicamente las afirmaciones con `es_historico = 0`», lo que implica un indicador de versión activa directo en la fila, no derivado de deltas.
- INV-6 se expresa en términos de «nueva versión» y «versión anterior pasa a histórico», semántica que encaja naturalmente con el patrón append-only, no con deltas.

### Alternativa C — UPDATE directo con columna `fecha_modificacion`

**Descripción:** actualizar el valor de la fila existente y registrar la fecha de modificación. No conservar el valor anterior.

**Por qué se descartó:**
- Viola explícitamente INV-6: «una corrección no sobrescribe».
- Impide auditar qué se sabía antes de la corrección, lo que es esencial en un sistema de evidencias para decisiones comerciales.
- Si la fuente original fue una página web que ya no existe, el valor anterior es el único registro de lo que decía; perderlo equivale a perder la evidencia.
- El Documento 2 lo prohíbe directamente: «crea una nueva versión y la anterior pasa a histórico».

---

## Consecuencias

**Positivas:**
- Toda la historia de una afirmación está en una sola tabla, accesible por `id_afirmacion_raiz` sin JOINs adicionales; el UUID binario se puede mostrar o transportar como hexadecimal validado de 32 caracteres.
- Las FK desde otras tablas (`accion_r01.id_afirmacion_sustento`) apuntan a filas concretas que nunca se mueven ni se borran; la integridad referencial es estable.
- El control de concurrencia optimista (`version_esperada`) produce mensajes de error comprensibles: el usuario sabe exactamente qué versión tiene actualmente y cuál esperaba editar, sin necesidad de reintentar a ciegas.
- El bloqueo `FOR UPDATE` sobre la fila activa más el índice UNIQUE `(id_afirmacion_raiz, version)` forman una doble barrera: la lógica de aplicación previene duplicados, y la restricción de BD los hace imposibles incluso si la lógica falla.
- La distinción entre `es_historico` (técnico) y el estado de vigencia `historico` (semántico) permite que el usuario marque un dato como superado sin que eso implique automáticamente que hubo una corrección técnica del valor.
- El directorio en vista normal es eficiente: `WHERE es_historico = 0` es un filtro indexable.

**Negativas / compromisos:**
- La tabla `afirmacion` crecerá con cada corrección. Para el PMV (un expediente, decenas de afirmaciones con pocas correcciones esperadas) esto no es un problema práctico; a escala mayor requeriría una política de archivo.
- La raíz de 16 bytes debe generarse en el servidor y enlazarse como parámetro binario preparado. Un fallo de `random_bytes` cancela el alta; no se permite fallback ni INSERT parcial.
- Consultas que necesiten «la versión activa de cada afirmación distinta» requieren un GROUP BY o un índice parcial; sin un índice sobre `(id_afirmacion_raiz, es_historico)`, esas consultas pueden ser lentas con muchas versiones.
- El estado de vigencia `historico` del catálogo y el campo `es_historico` tienen nombres similares pero semánticas diferentes; esto debe documentarse con claridad para el Día 3 y en el código.

## Precisión de revisión final

Para T-004/T-012 e INV-6, implementar la unicidad de la raíz actual mediante columna generada e índice UNIQUE, además de UNIQUE(raíz, versión), bloqueo y versión esperada. Ver `design.md` §5.3 y §5.8. No inicializar con raíz 0/NULL ni con UPDATE posterior: v1 recibe su raíz binaria antes del INSERT. En corrección, el servidor obtiene la raíz de la fila bloqueada. Un conflicto o error debe hacer rollback completo.

La identidad del sujeto debe validarse por tipo e ID contra entidad existente, no por nombre. El alta de persona real exige afirmación de identidad respaldada oficialmente. Estas precisiones no marcan ninguna tarea como realizada.
