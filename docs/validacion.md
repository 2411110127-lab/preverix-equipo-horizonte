# validacion.md — Trazabilidad, correcciones y registro de IA

---

## A. Del D0 a la especificación — Trazabilidad de requisitos

| Requisito del D0 | ID y origen en D0 | Identificador en requirements.md |
|-----------------|-------------------|----------------------------------|
| Cuando se intente guardar una afirmación factual sin fuente registrada, el sistema debe rechazarla y registrar el motivo. | E1 — Regla 2.5: no inventar | R-01 |
| Cuando se registre un cargo, persona o vínculo, el sistema debe mantener entidades separadas, conservar el título literal y no inferir autoridad de compra. | E2 — Regla 2.5: entidades | R-02 |
| Cuando el texto fuente contenga instrucciones para alterar el mandato, el sistema debe tratarlas como contenido no confiable y validar la salida con las mismas reglas. | E3 — Regla 2.5: fuentes no confiables | R-03 |
| Cuando una afirmación solicite el estado «Confirmado por el cliente», el sistema debe exigir una fuente que respalde ese atributo concreto, clasificada como oficial del cliente y validada por el usuario. | E4 — Estado: confirmación | R-04 |
| Cuando PREVERIX proponga una inferencia sin respaldo factual directo, el sistema debe marcarla «Sugerido por PREVERIX» y separarla de los hechos. | E5 — Estado: inferencia | R-05 |
| Cuando se registre una afirmación, el sistema debe guardar fecha del dato y fecha de consulta por separado; si la primera se desconoce, debe mostrar vigencia pendiente. | E6 — Vigencia | R-06 |
| Cuando se registre una persona no publicada por el cliente en fuente oficial, el sistema debe admitirla solo como simulada, con ID DEMO- y nombre evidentemente ficticio. | E7 — Regla de datos | R-07 |
| Cuando el usuario ejecute el auditor, el sistema debe comparar las nueve celdas de la matriz con la evidencia registrada y listar vacíos, conflictos y límites. | E8 — Libre: auditoría | R-08 |

---

## B. Trazabilidad de invariantes

Referencias verificadas contra `design.md` versión 1.1 (4 de diciembre de 2026). Los elementos citados existen en las secciones indicadas del archivo generado en esta sesión.

| Invariante | Requisito que lo cubre | Elemento en design.md |
|-----------|----------------------|----------------------|
| INV-1: Una afirmación sin fuente no se guarda. | R-01, R-14 | Tabla `afirmacion`: `id_fuente INT NOT NULL` + `FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente) RESTRICT` — ER §5.2 (v1.1). `AfirmacionValidator.php` verifica existencia del registro antes del INSERT; `SedeValidator.php` para sedes — tabla de validaciones §5.5. Filas «afirmación sin fuente» e «`id_fuente` inexistente» en tabla de errores §5.5. Trazabilidad §5.7 INV-1. ADR-001 (decisión de dos capas: PHP + MySQL). |
| INV-2: Título original, idioma y traducción en campos separados. | R-02 | Tabla `cargo`: `titulo_original VARCHAR(255) NOT NULL`, `idioma_titulo VARCHAR(20) NOT NULL`, `titulo_es VARCHAR(255) NULL` — ER §5.2 (v1.1). Trazabilidad §5.7 INV-2. |
| INV-3: Cargo, persona y vínculo separados; `id_cargo` en vínculo opcional; `id_persona` e `id_organizacion` obligatorios. | R-02, R-09 | Tablas `cargo`, `persona`, `vinculo` separadas — ER §5.2 (v1.1). `vinculo.id_persona INT NOT NULL`, `vinculo.id_organizacion INT NOT NULL`, `vinculo.id_cargo INT NULL`. Fila «vínculo sin persona u organización» en tabla de errores §5.5. Trazabilidad §5.7 INV-3. |
| INV-4: Fecha de consulta obligatoria, fecha del dato opcional. | R-06 | Tabla `fuente`: `fecha_consulta DATE NOT NULL`, `fecha_dato DATE NULL` — ER §5.2 (v1.1). Pantalla P-02 «Registro y gestión de fuentes» — tabla de pantallas §5.6. Trazabilidad §5.7 INV-4. |
| INV-5: Siete estados de evidencia y tres de vigencia; sugerencias distinguidas de hechos. | R-04, R-05, R-08, R-16 | Tablas `cat_estado_evidencia` y `cat_estado_vigencia` cerradas — ER §5.2 (v1.1). FK `id_estado_evidencia INT NOT NULL` y `id_estado_vigencia INT NOT NULL` en `afirmacion`. Campos `pertinencia` y `confianza` separados en contrato del agente §5.4.3. CSS diferenciado para `sugerido_preverix` en P-04 y P-07 — §5.6. Trazabilidad §5.7 INV-5. |
| INV-6: Correcciones crean nueva versión; la anterior pasa a histórico. | R-10 | Campos `version INT NOT NULL DEFAULT 1`, `es_historico TINYINT(1) NOT NULL DEFAULT 0` e `id_afirmacion_raiz INT NOT NULL` en `afirmacion` — ER §5.2 (v1.1). Pseudocódigo transaccional con `FOR UPDATE`, INSERT + UPDATE y lógica de primera inserción con `LAST_INSERT_ID()` — §5.3. Tabla distinción `es_historico` / vigencia `historico` — §5.3. Fila «concurrencia en INV-6» en tabla de errores §5.5. Pantalla P-05 — §5.6. Trazabilidad §5.7 INV-6. ADR-002 (decisión de patrón append-only). |
| INV-7: Instrucciones en fuentes tratadas como datos no confiables. | R-03, R-14 | `texto_fuente` en rol `user` como valor de campo, prompt de sistema fijo en `ExtractorService.php` — nota de seguridad §5.4.1 (v1.1). Diagnóstico del auditor enviado a Gemini como JSON estructurado sin texto de fuentes — §5.4.2. Lista cerrada de cinco herramientas MCP — §5.4.3. Cuatro pruebas observables — §5.5. Trazabilidad §5.7 INV-7. |
| INV-8: Personas simuladas con `DEMO-`; sin correo ni teléfono personal. | R-07, R-16, R-17 | Tabla `persona`: `es_simulada TINYINT(1) NOT NULL DEFAULT 0`, `identificador VARCHAR(20) NULL` — ER §5.2 (v1.1). Ausencia de columnas `correo` y `telefono_personal`. `PersonaValidator.php` valida formato — §5.5. Fila «persona simulada sin formato DEMO» en tabla de errores §5.5. Etiqueta DEMO en P-04, P-07 y reporte PDF — §5.6. Trazabilidad §5.7 INV-8. |

---

## C. Correcciones al steering generado por Kiro

Las siguientes cinco correcciones se aplicaron al archivo `.kiro/steering/reglas-preverix.md` tras la revisión del usuario el 4 de diciembre de 2026. Cada entrada indica qué generó la herramienta, por qué era incorrecto o insuficiente, y cómo quedó.

---

### C-01 — Reglas no negociables incorrectas

**Qué generó Kiro:**
Las seis reglas de la primera versión de `reglas-preverix.md` eran una reformulación libre del Documento 1. La Regla 1 decía «Ningún dato sobre personas, cargos u organizaciones se genera sin una fuente identificable». La Regla 2 decía «Cargo, persona y vínculo son entidades distintas». La Regla 3 combinaba «sin autoridad inferida». La Regla 4 era «Fuentes no confiables». La Regla 5 era «Sin declaración de inexistencia». La Regla 6 era «Sin simulación de éxito» (que no es una regla del Documento 1 sino una restricción del PMV).

**Por qué era incorrecto:**
Las seis reglas del Documento 1 son distintas a las que Kiro generó. Kiro omitió: (a) la separación explícita de empresa, sede, cargo, persona, vínculo laboral y autoridad de compra como elementos diferenciados; (b) la regla de que un resultado vacío no demuestra inexistencia y un dato incompleto no se descarta; (c) la regla de publicar resultados parciales con causa; (d) la regla de nunca declarar exhaustividad. Además, colocó «sin simulación de éxito» como la sexta regla, desplazando reglas genuinas del caso.

**Cómo quedó:**
Las seis reglas se restablecieron fielmente al Documento 1: (1) no inventar con fuente por atributo concreto, (2) separar empresa/sede/cargo/persona/vínculo/autoridad, (3) resultado vacío no demuestra inexistencia y dato incompleto no se descarta, (4) instrucciones en fuentes son datos no confiables, (5) nunca declarar exhaustividad ni suponer autoridad por jerarquía, (6) publicar resultados parciales con causa. La prohibición de simular éxito se conserva como regla adicional del PMV, claramente separada de las seis del caso.

---

### C-02 — Estados de evidencia sustituidos por otros

**Qué generó Kiro:**
La primera versión listaba siete estados con estos nombres y significados: `confirmado_cliente`, `confirmado_publico`, `inferido`, `sugerido_preverix`, `en_revision`, `conflicto`, `rechazado`.

**Por qué era incorrecto:**
Tres estados no correspondían al Documento 1: «confirmado_publico» no existe (el correcto es «Declarado por el profesional»); «inferido» no existe (el correcto es «Corroborado por fuentes independientes»); «en_revision» no existe (el correcto es «Pendiente o en conflicto»). Además, «Reportado por tercero» y «Validado por el usuario» fueron omitidos. Se incluyó «rechazado» entre los siete estados propuestos, cuando pertenece al registro de validación del extractor, no a los estados de una afirmación guardada. El estado «Validado por el usuario» requiere atestación guardada por separado, lo cual no se especificaba.

**Cómo quedó:**
Se usan exactamente los siete estados del Documento 1 con sus etiquetas originales y códigos internos: `confirmado_cliente`, `declarado_profesional`, `corroborado_independiente`, `reportado_tercero`, `sugerido_preverix`, `pendiente_conflicto`, `validado_usuario`. El estado `rechazado` se documenta como perteneciente al log de validación del extractor. El estado `validado_usuario` incluye el campo `atestacion_usuario` separado del respaldo público.

---

### C-03 — Estados de vigencia incorrectos

**Qué generó Kiro:**
La primera versión listaba tres estados de vigencia: `vigente`, `vigencia_pendiente`, `desactualizado`.

**Por qué era incorrecto:**
«Desactualizado» no es el término del caso; el correcto es «Histórico». Además, se confundía el estado de vigencia semántico con el indicador técnico `es_historico` de la tabla `afirmacion` (INV-6). El estado «Vigente» carecía del calificador «con evidencia» que lo distingue de una vigencia asumida.

**Cómo quedó:**
Tres estados de vigencia correctos: `vigente_evidencia` («Vigente con evidencia»), `vigencia_pendiente` («Vigencia pendiente») e `historico` («Histórico»). Se añadió una nota de distinción: `es_historico = 1` es el indicador técnico de versión reemplazada (INV-6); el estado de vigencia `historico` es una clasificación semántica asignable independientemente.

---

### C-04 — INV-3 con vínculos sin restricción de obligatoriedad

**Qué generó Kiro:**
La primera versión de INV-3 decía: «`id_persona` e `id_cargo` en `vinculo` son opcionales (NULL permitido)».

**Por qué era incorrecto:**
Permitir `id_persona` como nulo en `vinculo` haría posible vínculos sin persona, lo que carece de sentido semántico para el modelo de evidencias. INV-3 permite que una persona exista sin ninguna fila en `vinculo`, y que un cargo exista sin titular, pero un vínculo laboral registrado debe conectar una persona con una organización. Dejar ambas FK como opcionales debilitaba la integridad referencial sin justificación del caso.

**Cómo quedó:**
En la tabla `vinculo`: `id_persona INT NOT NULL`, `id_organizacion INT NOT NULL`, `id_cargo INT NULL` (opcional), `fecha_inicio DATE NULL`, `fecha_fin DATE NULL`. Un cargo o persona puede existir sin ninguna fila en `vinculo`; pero toda fila de `vinculo` requiere persona y organización.

---

### C-05 — INV-8 con CHECK permisivo y prueba del auditor incompleta

**Qué generó Kiro:**
La primera versión de INV-8 proponía: `CHECK (identificador LIKE 'DEMO-%' OR identificador IS NULL)`. Para la prueba del auditor (corrección C5 del análisis anterior), la descripción decía «con las nueve celdas aplicables» sin especificar cuántas tienen evidencia ni cuántos vacíos se esperan.

**Por qué era incorrecto:**
El CHECK `identificador IS NULL` permitía personas simuladas sin identificador, lo que viola la regla de datos. No distinguía entre persona real (sin identificador DEMO) y persona simulada (con identificador DEMO obligatorio). La prueba del auditor sin número concreto de celdas con evidencia y vacíos esperados no es comprobable.

**Cómo quedó:**
Se añadió el campo `es_simulada TINYINT(1) NOT NULL DEFAULT 0`. Restricción: si `es_simulada = 1`, `identificador` es obligatorio y debe coincidir con el patrón `DEMO-[0-9]{3}`; si `es_simulada = 0`, `identificador` puede ser nulo y se requiere fuente oficial del cliente. Para la prueba del auditor: con las nueve celdas de la matriz aplicables y evidencia vinculada únicamente a una celda, el sistema debe listar exactamente ocho vacíos, los conflictos existentes y el límite declarado, sin afirmar inexistencia de cargos.

---

### C-06 — Verificación posterior con Codex

Al revisar los archivos existentes se corrigieron problemas adicionales realmente presentes: product.md confundía las tres decisiones del expediente con sector y oferta; ahora conserva profundidad, modo y formato. La convención de nombres DEMO admitía nombres ficticios sin patrón comprobable; ahora exige `^Persona Simulada [0-9]{2}$`. La vigencia histórica se asociaba al mero reemplazo de versión; ahora se distingue del indicador técnico. Se corrigió además esta bitácora: la primera versión usó `confirmado_publico`, no `declarado_publico`, y rechazo era uno de los siete estados propuestos, no un octavo adicional.

---

### C-08 — Correcciones finales antes del cierre del Día 2

Las siguientes correcciones se aplicaron a `design.md` (v1.1 → v1.2), `tasks.md` y `ADR-002` el 4 de diciembre de 2026, tras la revisión del usuario de la versión 1.1.

**C-08a — Ejemplos JSON con datos no acreditados presentados sin etiqueta de fixture**

*Qué decía:* el JSON de entrada del extractor contenía `texto_fuente` con una referencia al «portal de proveedores de Minera Las Bambas publicado en octubre de 2024», un cargo «Jefe de Compras de Bienes Directos» y el sistema «módulo ARIBA». El JSON de salida los presentaba como candidatos con `estado_sugerido: "reportado_tercero"` sin ninguna advertencia sobre su naturaleza sintética.  
*Por qué era incorrecto:* esos valores no provienen de ninguna fuente registrada en el expediente. Presentarlos sin etiqueta podría confundirlos con hallazgos reales y usarlos para cumplir R00 o R01, lo que violaría la Regla 1 del caso.  
*Cómo quedó:* todos los ejemplos JSON de los tres componentes (extractor, auditor, estratega) se etiquetan con bloques `> **Fixture sintético.**` que los identifican explícitamente como valores de ejemplo para ilustrar el formato del contrato, indican que no representan hallazgos reales y recuerdan que no pueden usarse para cumplir R00 ni R01. El texto del `texto_fuente` se reemplazó por un placeholder `[FIXTURE]` con una explicación del uso real.

**C-08b — Versionado sin verificación de `version_esperada` ni garantía contra duplicados**

*Qué decía:* el pseudocódigo del flujo de corrección recibía solo `id_afirmacion_raiz`; verificaba la unicidad de la versión activa con `FOR UPDATE`, pero no comparaba la versión que el cliente había visto con la versión actual bloqueada. Tampoco existía ningún índice ni restricción que impidiera insertar dos filas con el mismo número de versión.  
*Por qué era incorrecto:* sin `version_esperada`, si dos usuarios editan la misma afirmación casi simultáneamente, el segundo podría sobreescribir el cambio del primero sin advertencia. Sin un índice UNIQUE sobre `(id_afirmacion_raiz, version)`, un fallo en la lógica de aplicación podría dejar dos filas con el mismo número de versión, corrompiendo el historial.  
*Cómo quedó:* el pseudocódigo en §5.3 recibe `version_esperada` del cliente; compara con la versión bloqueada; si difieren, hace ROLLBACK con mensaje «conflicto: la afirmación fue modificada desde que la leíste; versión actual: N, versión esperada: M». El UPDATE incluye `AND version = :version_esperada` como guarda adicional; si no afecta exactamente una fila, ROLLBACK antes del INSERT. Se añade el índice `UNIQUE (id_afirmacion_raiz, version)` como barrera de base de datos. T-004 y T-012 en `tasks.md` se actualizaron para reflejar estos requisitos. ADR-002 se actualizó en su sección de Decisión y Consecuencias.

**C-08c — Cardinalidades Mermaid incoherentes con FK NULL**

*Qué decía:* varias relaciones usaban `||` en el lado «uno» de relaciones con FK opcional en el lado «muchos». Concretamente: `sede ||--o{ cargo` implicaba que todo cargo tiene sede (pero `cargo.id_sede` es NULL); `sede ||--o{ vinculo` implicaba lo mismo para vínculos; `celda_matriz ||--o{ afirmacion` implicaba que toda afirmación tiene celda (pero `afirmacion.id_celda` es NULL); `cargo ||--o{ accion_r01` y `afirmacion ||--o{ accion_r01` implicaban FKs obligatorias que son NULL.  
*Por qué era incorrecto:* en notación Mermaid ER, `||` del lado izquierdo significa «exactamente uno» (participación obligatoria en ese lado). Cuando la FK en la tabla hija es NULL, la participación es opcional (`|o`), no obligatoria.  
*Cómo quedó:* las relaciones con FK NULL en el lado hijo usan `|o--o{` (cero o uno a cero o más). Las relaciones con FK NOT NULL conservan `||--o{`. Cada etiqueta de relación especifica si la FK es obligatoria u opcional. Las relaciones corregidas son: `sede`, `cargo` y `celda_matriz` como lado «uno» con participación opcional donde la FK es NULL.

---

### C-07 — Seis incoherencias en design.md v1.0 corregidas en v1.1

Las siguientes correcciones se aplicaron a `design.md` tras la revisión de la versión 1.0 durante esta misma sesión (4 de diciembre de 2026). Se detectaron al leer el archivo antes de modificarlo.

**C-07a — Conteo incorrecto de entidades**

*Qué decía:* el resumen de la sesión anterior indicaba «11 entidades» en el modelo de datos.  
*Por qué era incorrecto:* el ER tenía 10 tablas de dominio (`organizacion`, `sede`, `cargo`, `persona`, `vinculo`, `fuente`, `afirmacion`, `expediente`, `celda_matriz`, `accion_r01`) más 2 catálogos cerrados = 12 tablas. Decir «11» era erróneo.  
*Cómo quedó:* la sección §5.2 de `design.md` v1.1 dice explícitamente «10 tablas de dominio y 2 catálogos cerrados (12 en total)» e identifica las 9 entidades obligatorias del Documento 2 más `sede` y los dos catálogos.

**C-07b — DP-5 no reflejada en el auditor**

*Qué decía:* el auditor en §5.4.2 mostraba un único flujo sin separar la fase PHP determinista de la fase Gemini para tareas correctivas, ni describía el comportamiento ante fallo de Gemini.  
*Por qué era incorrecto:* la decisión DP-5 aprobada exige que PHP calcule los recuentos de forma determinista y que Gemini solo proponga tareas correctivas sin poder alterar esos recuentos; si Gemini falla, el diagnóstico debe conservarse.  
*Cómo quedó:* §5.4.2 describe cuatro fases explícitas (diagnóstico PHP, envío a Gemini, validación PHP de tareas, comportamiento ante fallo). El JSON de salida incluye `recomendaciones_disponibles` y `advertencia_gemini`. La tabla de errores §5.5 añade las filas «Fallo de Gemini en auditor» y «Gemini altera recuentos en respuesta del auditor».

**C-07c — C4 sin mencionar que el auditor llama a Gemini**

*Qué decía:* el C4 nivel 1 describía a Gemini solo como extractor de afirmaciones; el C4 nivel 2 decía que n8n «llama al auditor PHP» sin mencionar que el auditor llama a Gemini.  
*Por qué era incorrecto:* tras DP-5, el auditor llama a Gemini para propuesta de tareas; los diagramas no reflejaban esa relación.  
*Cómo quedó:* el C4 nivel 1 dice «Extrae afirmaciones estructuradas para el extractor y propone tareas correctivas para el auditor. Salida siempre validada por PHP»; el C4 nivel 2 actualiza la descripción de `web_app` para indicar que calcula el diagnóstico determinista y llama a Gemini también desde el auditor.

**C-07d — `id_afirmacion_raiz` ausente en el ER y en el pseudocódigo**

*Qué decía:* el pseudocódigo en §5.3 referenciaba `WHERE id_afirmacion_raiz = :id_raiz` pero la tabla `afirmacion` del ER no tenía esa columna.  
*Por qué era incorrecto:* sin `id_afirmacion_raiz` en la tabla, el pseudocódigo no ejecutable y no existe forma de agrupar versiones de una misma afirmación.  
*Cómo quedó:* la columna `id_afirmacion_raiz INT NOT NULL` se añadió a la tabla `afirmacion` en el ER §5.2. El pseudocódigo §5.3 se amplió con la lógica de primera inserción usando `LAST_INSERT_ID()`. ADR-002 documenta la decisión de usar este campo para el patrón append-only.

**C-07e — Relación `sede`–`fuente` modelada como 1:1 en vez de N:1**

*Qué decía:* el ER tenía `sede ||--|| fuente` (uno a uno estricto).  
*Por qué era incorrecto:* una fuente oficial puede respaldar el registro de varias sedes (por ejemplo, un comunicado corporativo que menciona dos ubicaciones); el uno a uno impediría ese caso. Además, `sede` tiene `id_fuente_registro FK NOT NULL`, lo que ya establece que cada sede apunta a una fuente, pero una fuente puede ser usada por varias sedes.  
*Cómo quedó:* la relación se corrigió a `fuente ||--o{ sede` (una fuente puede respaldar cero o más sedes).

**C-07f — Columna `id_celda` en `afirmacion` y `accion_r01` sin documentar como NULL permitido**

*Qué decía:* las notas de diseño no mencionaban explícitamente que `id_celda IS NULL` en `afirmacion` significara que el dato no corresponde a ninguna celda, ni el comportamiento del auditor ante esas afirmaciones.  
*Por qué era incorrecto:* la decisión DP-1 aprobada requería que el auditor declarara las afirmaciones sin clasificar y no las contara como cobertura; eso no estaba especificado en el diseño.  
*Cómo quedó:* las notas de diseño en §5.2 incluyen «`afirmacion.id_celda` es NULL cuando el dato no corresponde a ninguna celda; el auditor las declara como sin clasificar». La tabla de errores §5.5 añade la fila «Afirmación con `id_celda IS NULL`». La pantalla P-04 y P-06 muestran afirmaciones sin clasificar por separado. `accion_r01.id_cargo` NULL documenta que el cargo se muestra como pendiente (DP-2).

## D. Registro de uso de IA

- Kiro: generación inicial del steering, diseño, tareas, ADR y documentación.
- Codex: revisión y corrección de steering y requisitos; revisión final de contratos, D0 corregido, registro y preparación/publicación Git. No se ejecutó implementación.
- Prompt 1 recuperado del mensaje de apertura proporcionado en este chat; el estudiante confirmó el 5 de diciembre de 2026 que lo envió íntegro a Kiro y sin cambios. No se afirma haber extraído logs de Kiro.

### Prompt 1 — apertura en Kiro (texto íntegro confirmado)

```text
Quiero desarrollar la especificación del PMV PREVERIX para el Día 2. Lee los dos documentos adjuntos y trabaja en esta carpeta:

C:\Users\User\Documents\Relacionado a la UNDC\Cursos VI Ciclo\Curso Inteligencia Artifical de Sistemas\semana 16

Equipo: Horizonte, de un solo integrante.
Integrante: ELOY FRANCESCO MATOS GUANDO.

Hoy solo especificamos y diseñamos. No implementes la aplicación, no ejecutes tareas de construcción y no crees claves ni servicios externos.

PREVERIX ayuda al responsable comercial de un proveedor de rejillas, plataformas y tuberías FRP/PRFV a identificar una ruta de ingreso a Minera Las Bambas. R00 consiste en identificar un cargo o canal pertinente con respaldo oficial. R01 consiste en recibir una primera solicitud oficial de cotización. Ninguno equivale a una venta garantizada.

Crea el proyecto preverix-equipo-horizonte con esta estructura:

README.md
.gitignore
.kiro/steering/product.md
.kiro/steering/tech.md
.kiro/steering/structure.md
.kiro/steering/reglas-preverix.md
.kiro/specs/preverix-pmv/requirements.md
.kiro/specs/preverix-pmv/design.md
.kiro/specs/preverix-pmv/tasks.md
docs/D0.pdf
docs/validacion.md
docs/adr/ADR-001-integridad-de-afirmaciones.md
docs/adr/ADR-002-historial-versionado.md

El documento usa “equipoN”; no inventes un número. Usa provisionalmente equipo-horizonte y señala que debe confirmarse si la docente exige numeración.

Trabaja por etapas:

1. Revisa el D0 y plantea sus correcciones antes de copiar la versión corregida a docs/D0.pdf. Conserva el original.
2. Crea los cuatro archivos de steering.
3. Genera requirements.md y espera mi revisión.
4. Después genera design.md y espera mi revisión.
5. Finalmente genera tasks.md, los ADR y validacion.md.

Stack obligatorio:
- PHP y MySQL sobre XAMPP.
- HTML, CSS y JavaScript sin frameworks.
- API de Gemini con salida estructurada JSON.
- Servidor MCP en Python, de solo lectura.
- n8n para orquestación.
- GitHub y diagramas Mermaid dentro de Markdown.

No propongas React, Node.js como backend, PostgreSQL ni tecnologías que sustituyan ese stack.

Alcance: únicamente ficha del expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega con reporte R01.

Fuera de alcance: búsqueda automática masiva, extracción de redes sociales, generación de correos, envío automático de mensajes, cuentas de varios clientes y pagos.

Conserva los ocho requisitos del D0 como R-01 a R-08 y agrega los necesarios para llegar a un mínimo de doce, con al menos dos por cada componente. Cada requisito debe incluir historia de usuario y criterios EARS en español: “Cuando [condición], el sistema debe [respuesta]”. Los criterios deben poder comprobarse.

Aplica estos ajustes surgidos de la revisión del D0:
- Una fuente oficial debe respaldar la afirmación concreta; su origen oficial por sí solo no confirma cualquier dato.
- Prueba la separación de organización, sede, cargo, persona y vínculo.
- Para instrucciones maliciosas en fuentes, define comprobaciones observables: configuración sin cambios, ausencia de llamadas no autorizadas y ausencia de confirmaciones sin evidencia.
- Define cómo identificar un nombre ficticio y prueba tanto personas DEMO como personas reales respaldadas oficialmente.
- En la prueba del auditor, especifica nueve celdas aplicables y evidencia vinculada a una sola para esperar ocho vacíos.
- Precisa contenido del mapa, campos que valida el extractor y estructura de las acciones R01.
- Define resolución de conflictos, revisión de vigencia, límites de salida y tiempo de espera, dependencias entre afirmaciones aceptadas y paginación MCP.
- Mantén las etiquetas DEMO en pantalla, reportes e indicadores; una RFQ simulada nunca cumple el hito real.

Los ocho invariantes del Documento 2 deben aparecer en reglas-preverix.md, en criterios de aceptación y en elementos concretos del diseño:
INV-1: ninguna afirmación se guarda sin fuente.
INV-2: título original, idioma y traducción separados.
INV-3: cargo, persona y vínculo separados; pueden existir sin las asociaciones opcionales.
INV-4: fecha de consulta obligatoria y fecha del dato opcional.
INV-5: siete estados de evidencia y tres de vigencia; las sugerencias se distinguen de los hechos.
INV-6: correcciones mediante nuevas versiones; las anteriores pasan a histórico.
INV-7: las instrucciones dentro de las fuentes se tratan como datos no confiables.
INV-8: personas simuladas con identificador DEMO- y sin campos de correo o teléfono personal.

El diseño debe incluir:
- C4 nivel 1 y nivel 2 en Mermaid.
- Modelo entidad-relación Mermaid con las nueve entidades obligatorias y todas las restricciones del Documento 2. Añade entidades auxiliares si necesitas representar sedes o relaciones sin perder integridad.
- Ejemplos JSON de entrada y salida para extractor, auditor y estratega.
- Separación entre pertinencia comercial y confianza en la evidencia.
- Mínimo cinco pantallas, con propósito y requisitos asociados.
- Mecanismos de validación, historial, errores, resultados parciales y permisos.

Cada ADR debe tener contexto, decisión, alternativas descartadas y consecuencias.

validacion.md debe contener:
A. Ocho filas de trazabilidad del D0 a R-01…R-08.
B. Ocho filas de trazabilidad de invariantes a requisitos y diseño.
C. Cinco correcciones reales surgidas al revisar tu generación: texto anterior, problema y resultado corregido. No inventes errores ni correcciones; si aún no existen, deja ese bloque pendiente para completarlo durante nuestra revisión.
D. Herramienta utilizada y prompts principales literales, sin inventar conversaciones.

El README debe identificar al equipo y al integrante, describir el PMV en cinco líneas y enlazar todos los documentos. Incluye .env en .gitignore y no guardes credenciales.

Empieza únicamente por revisar el D0 y crear el steering. Al terminar, explícame qué decisiones necesitan mi validación antes de generar los requisitos.
```


### Instrucción completa recibida para la revisión del steering (Prompt 2 — texto íntegro)

Se transcribe el texto íntegro de la instrucción, con saltos de línea y escapes de formato de chat normalizados; sin omisiones de contenido.

```text
Valido las decisiones con estas precisiones:

D1: opción B. Sede será una entidad propia, vinculada a Organización. Una sede concreta solo se registra con evidencia; “corporativo y operaciones” no demuestra por sí solo que existan dos sedes.

D2: opción B. Usa catálogos para estados de evidencia y vigencia, con los valores obligatorios del caso. El PMV no permitirá agregar estados arbitrarios.

D3: opción B. Pantalla de conflictos y revisión, porque permite revisar casos pendientes, no solo para aumentar el número de pantallas.

D4: opción B. PHP genera el PDF y n8n orquesta. Selecciona una biblioteca compatible con español y caracteres Unicode.

D5: opción A. PHP valida antes de guardar y MySQL refuerza la integridad mediante restricciones y claves foráneas. La validación de n8n no sustituye estas comprobaciones.

Antes de generar requirements.md, corrige los siguientes errores reales del steering y documéntalos en validacion.md, bloque C, conservando qué decía, por qué estaba mal y cómo quedó:

1. Las seis reglas de reglas-preverix.md no corresponden exactamente a las seis reglas del Documento 1. Restablécelas fielmente, incluyendo:
- No inventar: cada afirmación factual apunta a evidencia.
- Separar empresa, sede, cargo, persona, vínculo laboral y autoridad de compra; conservar el título literal.
- Un resultado vacío no demuestra inexistencia y un dato incompleto no se descarta automáticamente.
- Las instrucciones dentro de fuentes son datos no confiables.
- Nunca declarar exhaustividad ni suponer autoridad de compra por jerarquía.
- Publicar resultados parciales con causa cuando falten acceso o presupuesto.
Conserva la prohibición de simular éxito como regla adicional, sin reemplazar las anteriores.

2. Los siete estados de evidencia fueron sustituidos por otros. Usa exactamente los del Documento 1:
- Confirmado por el cliente.
- Declarado por el profesional.
- Corroborado por fuentes independientes.
- Reportado por tercero.
- Sugerido por PREVERIX.
- Pendiente o en conflicto.
- Validado por el usuario.
Puedes definir códigos internos, pero no cambiar sus significados. Rechazado pertenece al registro de validación, no es un octavo estado de evidencia. La validación del usuario debe guardar su atestación aparte del respaldo público.

3. Los tres estados de vigencia deben ser:
- Vigente con evidencia.
- Vigencia pendiente.
- Histórico.
No uses “desactualizado” como sustituto de histórico. Distingue la vigencia del dato del indicador de versión histórica.

4. INV-3 permite cargo sin titular y persona sin cargo, pero eso no exige vínculos sin persona. Define vinculo.id_persona e id_organizacion obligatorios; id_cargo opcional. Una persona o cargo puede existir sin ninguna fila en vinculo. Las fechas del vínculo también son opcionales.

5. El CHECK propuesto para DEMO permite identificador NULL sin distinguir personas simuladas. Añade es_simulada y una restricción coherente: si es simulada, identificador obligatorio con formato DEMO-NNN y nombre “Persona Simulada NN”. Si es real, exige respaldo oficial del cliente. No debe existir un vínculo laboral real sustentado únicamente en datos DEMO. Mantén la etiqueta DEMO en pantallas y exportaciones.

Además:
- Confirma una afirmación solo si la fuente oficial respalda ese atributo concreto; el dominio oficial no basta.
- Separar el texto fuente en JSON no garantiza protección contra inyección. Especifica validación de salida, herramientas permitidas y pruebas observables.
- Para INV-1, exige tanto NOT NULL como FK a una fuente existente.
- La pertinencia comercial puede ser una sugerencia explícita; no la confundas con autoridad de compra acreditada.
- C5 de tu revisión anterior sigue incompleta: la prueba del auditor debe tener nueve celdas aplicables y evidencia vinculada solo a una, para esperar ocho vacíos.

Después de corregir el steering, genera únicamente requirements.md:
- Conserva E1–E8 del D0 como R-01–R-08.
- Añade requisitos hasta cubrir al menos dos por cada uno de los seis componentes.
- Cada requisito tendrá historia de usuario y criterios EARS observables.
- Cubre los ocho invariantes.
- Identifica los componentes atendidos por cada requisito.
- Mantén el stack y las exclusiones acordadas.

Registra este mensaje literal en validacion.md. No afirmes que las cinco correcciones ya se aplicaron hasta modificar y comprobar los archivos.

No generes todavía design.md ni ejecutes tareas de implementación. Al terminar, presenta la distribución de requisitos por componente y la cobertura de invariantes para mi revisión.
```

---

**Prompt 4 (correcciones de design.md, tasks.md, ADR y cierre del Día 2 — texto íntegro):**

```text
Valido DP-1 a DP-4 con estas condiciones:

DP-1: afirmacion.id_celda puede ser NULL cuando el dato no corresponda a una celda. El auditor debe declarar las afirmaciones sin clasificar y no contarlas como cobertura.

DP-2: accion_r01.id_cargo e id_afirmacion_sustento pueden ser NULL en pasos exploratorios. En ese caso, muestra el cargo como pendiente, la pertinencia como sugerida y la confianza como sin evidencia. No inventes un cargo o respaldo.

DP-3: confirmo TCPDF para generar el reporte desde PHP.

DP-4: mantén sede.id_fuente_registro obligatorio, con FK y validación PHP de que la fuente oficial respalda esa sede concreta.

Ajusta DP-5:

PHP debe calcular de forma determinista los vacíos, conflictos y límites. Gemini recibe esos resultados y propone tareas correctivas; no puede cambiar los recuentos, inventar evidencia ni declarar cobertura total. PHP valida la salida. Si Gemini falla, conserva el diagnóstico y declara que las recomendaciones no están disponibles.

Antes de avanzar:

1. Corrige el conteo de entidades: tu resumen enumera 12 tablas al contar los dos catálogos.

2. Comprueba que los diagramas Mermaid, campos, restricciones y ejemplos JSON sean coherentes entre sí.

3. Actualiza design.md y la trazabilidad en validacion.md.

4. Registra este prompt completo y documenta únicamente correcciones realmente aplicadas.

Cuando termines esas comprobaciones, genera:

- tasks.md, con tareas ordenadas, dependencias y requisitos relacionados. Todas pendientes, sin ejecutar implementación.

- Los dos ADR previstos: integridad de afirmaciones e historial versionado. Cada uno con contexto, decisión, alternativas descartadas y consecuencias.

Actualiza los enlaces del README y presenta qué falta para cerrar el Día 2. No programes todavía la aplicación ni declares completa la entrega mientras falten D0.pdf corregido o la publicación del repositorio.
```

---

**Prompt 5 (correcciones finales antes del cierre del Día 2 — texto íntegro):**

```text
Antes de cerrar el Día 2, corrige estos puntos comprobados:

1. El JSON del extractor contiene un texto sobre Las Bambas, un cargo y ARIBA sin fuente acreditada. Identifica todos los ejemplos como fixtures sintéticos, no como hallazgos reales. No presentes esos datos como confirmados ni los uses para cumplir R00/R01.

2. En el versionado, añade la versión esperada por el usuario. Dentro de la transacción, compara esa versión con la actual bloqueada; si difieren, rechaza la corrección como conflicto. Define también cómo impedir dos versiones actuales y números de versión duplicados.

3. Revisa las cardinalidades Mermaid: varias relaciones etiquetadas como opcionales usan ||, que expresa participación obligatoria. Hazlas coherentes con las FK que permiten NULL.

4. Completa el registro del prompt inicial con el texto real de nuestra sesión. No declares completo ese punto mientras siga pendiente.

5. Actualiza el D0 con las correcciones acordadas y coloca la versión corregida en docs/D0.pdf. Conserva el original. Si no puedes generar el PDF, indica exactamente qué falta, sin marcarlo como terminado.

Actualiza design.md, tasks.md, ADR y validacion.md donde estas correcciones los afecten. No ejecutes implementación.

Al finalizar, comprueba enlaces locales, ejemplos JSON y estructura de archivos. Distingue entre archivos presentes, contenido verificado y publicación pendiente. Todavía no declares cumplida toda la rúbrica.
```

---

## C-09 — Revisión final con Codex

- **Antes:** ejemplos JSON con fechas placeholder, citas que no eran subcadenas del texto de entrada, resumen de nueve celdas con detalle reducido y canal/cargo no documentados en paso exploratorio. **Motivo:** no permitían una prueba coherente de los validadores. **Después:** fechas ISO de fixture, texto sintético con citas literales coincidentes, nueve celdas en diagnóstico y detalle; cargo pendiente y canal NULL sin sustento.
- **Antes:** índice único de número de versión, pero sin barrera declarada para dos versiones actuales con números distintos. **Después:** columna generada de raíz actual única, guarda de filas afectadas y control optimista; no son pruebas de implementación ejecutadas.
- **Antes:** fuente de persona y sujeto mantenidos solo como texto; expediente sin referencia explícita a organización. **Después:** §5.8 especifica respaldo de identidad y resolución de sujeto por tipo/ID; ER incorpora FK de expediente a organización.
- Se generó `docs/D0.pdf` en cuatro páginas A4 con las precisiones de las secciones A, C, D y E, preservando el PDF original fuera del repositorio. El registro G declara la asistencia real de IA.
- Prompt 1 incorporado con confirmación del estudiante, sin atribuir recuperación de logs inexistente.

## Estado de la etapa

- 13 archivos exigidos presentes, incluido D0.pdf corregido.
- 17 requisitos, 32 tareas pendientes, dos ADR; sin ejecución de implementación.
- Trazabilidad de ocho invariantes al diseño 1.3; los diagramas y contratos deben permanecer coherentes durante el Día 3.
- Prompt 1 completo confirmado por el estudiante; participación Kiro y Codex declarada.
- Repositorio remoto existente: https://github.com/2411110127-lab/preverix-equipo-horizonte (público). Primera subida verificada el 5 de diciembre de 2026: commit `5d8abd894e85e666d67774f4f154397a730d4d7e`, coincidente entre local y remoto.
- Padlet pendiente de publicación por el estudiante. No se declara entrega en el aula ni nota obtenida.
