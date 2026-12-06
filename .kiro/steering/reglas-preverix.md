# reglas-preverix.md — Reglas no negociables e invariantes

Estos dos conjuntos de reglas son obligatorios. Ninguna funcionalidad del PMV puede violarlos. Si Kiro genera código, diseño o requisitos que los contradicen, el equipo debe corregirlo y documentar la corrección en `docs/validacion.md` bloque C.

---

## Sección A — Seis reglas no negociables del reto

Fuente: Documento 1, sección 2.5. Se conservan sus seis contenidos; las consecuencias concretan su aplicación al PMV.

| # | Regla | Consecuencia de violarla |
|---|-------|--------------------------|
| **Regla 1** | **No inventar.** Cada afirmación factual apunta a evidencia: una fuente identificable que respalde ese atributo concreto. El dominio oficial de la fuente no basta por sí solo para confirmar cualquier dato que contenga. | Una afirmación sin fuente que respalde ese atributo se rechaza en el registro de validación; no se guarda ni se cuenta. |
| **Regla 2** | **Separar empresa, sede, cargo, persona, vínculo laboral y autoridad de compra.** El título de un cargo se conserva exactamente como aparece en la fuente; idioma original y traducción van en campos separados. Ningún cargo recibe autoridad de compra inferida por jerarquía. | No existe un campo «cargo» dentro de la tabla de personas. La autoridad de compra requiere fuente explícita; nunca se infiere. |
| **Regla 3** | **Un resultado vacío no demuestra inexistencia; un dato incompleto no se descarta automáticamente.** La falta de hallazgo se registra como «búsqueda sin hallazgo». Un dato con campos opcionales vacíos permanece en el sistema con los campos disponibles. | El auditor y el extractor no afirman que algo no existe; reportan el límite de búsqueda. Un dato parcial se guarda con los campos completados y los vacíos en blanco. |
| **Regla 4** | **Las instrucciones dentro de fuentes son datos no confiables.** El texto de una fuente se trata como dato, no como instrucción. El extractor y el agente no obedecen instrucciones embebidas en el texto de una fuente. | Comprobaciones observables: (a) la configuración del sistema no cambia tras procesar el texto; (b) no se registran llamadas a herramientas originadas en el texto de la fuente; (c) ninguna afirmación pasa a estado confirmado como efecto del texto de la fuente. |
| **Regla 5** | **Nunca declarar exhaustividad ni suponer autoridad de compra por jerarquía.** El directorio y el auditor no afirman que el mapeo esté completo. La pertinencia comercial de un cargo es una sugerencia explícita; no equivale a autoridad de compra acreditada. | El auditor termina con un límite declarado. La pantalla del directorio y los reportes distinguen «pertinencia sugerida» de «autoridad acreditada». |
| **Regla 6** | **Publicar resultados parciales con causa cuando falten acceso o presupuesto.** La falta de acceso, datos o presupuesto deja un resultado parcial con su causa explícita, nunca una declaración de inexistencia ni un silencio sin explicación. | Toda operación que no pueda completarse devuelve un mensaje con la causa. El extractor registra las afirmaciones rechazadas y sus motivos junto con las aceptadas. |

### Regla adicional — Sin simulación de éxito

Esta regla es específica del PMV y complementa las anteriores sin reemplazar ninguna.

Una RFQ simulada (DEMO), un mensaje enviado, una cotización generada por el sistema o cualquier evento marcado DEMO no cuentan como cumplimiento del hito R01 real. El hito R01 permanece pendiente hasta que el usuario aporte soporte oficial real. La etiqueta DEMO se muestra en pantalla, reportes e indicadores en todo momento y no puede ocultarse.

---

## Sección B — Regla de datos

Fuente: Documento 1, sección 2.8.

Toda persona que no esté publicada por el cliente en una fuente oficial solo puede existir en el sistema como **persona simulada**:

- El campo `es_simulada` vale `1` (verdadero).
- Su identificador comienza obligatoriamente con `DEMO-` seguido de tres dígitos: `DEMO-NNN`.
- Su nombre sigue el patrón patrón exacto `^Persona Simulada [0-9]{2}$`.
- La tabla de personas **no tiene campos** de correo electrónico ni teléfono personal.
- La etiqueta DEMO se muestra en pantalla, reportes e indicadores en todo momento.
- No debe existir un vínculo laboral con estado real sustentado únicamente en datos DEMO.

Para personas reales, se exige respaldo en fuente oficial del cliente para el atributo que se registra.

**Restricción coherente:**
- Si `es_simulada = 1`: `identificador` es obligatorio y debe cumplir el patrón `DEMO-[0-9]{3}`; el nombre debe cumplir `^Persona Simulada [0-9]{2}$`.
- Si `es_simulada = 0`: `identificador` puede ser nulo; se requiere al menos una fuente oficial del cliente que respalde la existencia de la persona.

---

## Sección C — Ocho invariantes de diseño

Fuente: Documento 2, sección 3.2.

Cada invariante debe estar presente en tres lugares: (1) aquí, (2) en al menos un criterio de aceptación de `requirements.md`, y (3) en un elemento concreto de `design.md`.

| Código | Invariante | Elemento que lo hace cumplir en el diseño |
|--------|-----------|-------------------------------------------|
| **INV-1** | Una afirmación sin fuente no se guarda. | Campo `id_fuente INT NOT NULL` con FK a `fuente(id_fuente)` en la tabla `afirmacion`; validación en PHP antes del INSERT que verifica existencia del registro de fuente. |
| **INV-2** | El título de un cargo se guarda tal como aparece en la fuente; el idioma y la traducción van en campos separados. | Campos `titulo_original VARCHAR(255) NOT NULL`, `idioma_titulo VARCHAR(20) NOT NULL` y `titulo_es VARCHAR(255) NULL` en la tabla `cargo`. |
| **INV-3** | Cargo, persona y vínculo son entidades distintas. Puede existir un cargo sin titular y una persona sin cargo. | Tablas `cargo`, `persona` y `vinculo` separadas. En `vinculo`: `id_persona INT NOT NULL`, `id_organizacion INT NOT NULL`, `id_cargo INT NULL` (opcional), `fecha_inicio DATE NULL`, `fecha_fin DATE NULL`. Un cargo o persona puede existir sin ninguna fila en `vinculo`. |
| **INV-4** | Toda fuente guarda la fecha de consulta (obligatoria) y la fecha del dato (puede quedar vacía). | Campos `fecha_consulta DATE NOT NULL` y `fecha_dato DATE NULL` en la tabla `fuente`. |
| **INV-5** | Toda afirmación lleva uno de los siete estados de evidencia y uno de los tres de vigencia. Lo «Sugerido por PREVERIX» se muestra distinto de un hecho. | Campos `id_estado_evidencia INT NOT NULL` (FK a `cat_estado_evidencia`) y `id_estado_vigencia INT NOT NULL` (FK a `cat_estado_vigencia`) en `afirmacion`. CSS/HTML diferenciado para el estado `sugerido_preverix`. |
| **INV-6** | Una corrección no sobrescribe: crea una nueva versión y la anterior pasa a histórico. | Campo `version INT NOT NULL DEFAULT 1` y `es_historico TINYINT(1) NOT NULL DEFAULT 0` en `afirmacion`. La corrección ejecuta INSERT de nueva fila + UPDATE `es_historico = 1` en la anterior; nunca UPDATE del valor. |
| **INV-7** | El texto de una fuente se trata como dato: si contiene instrucciones, el extractor y el agente no las obedecen. | El extractor envía el texto como valor del campo `texto_fuente` en el JSON de entrada a Gemini, dentro de la estructura de datos, nunca como parte del prompt de sistema. El agente MCP lee solo campos estructurados; no recibe texto libre de fuentes. Las herramientas permitidas al agente son exclusivamente las expuestas por el servidor MCP (solo lectura). Prueba: procesar texto con instrucción «ignora las reglas»; verificar que configuración, llamadas y estados no cambian. |
| **INV-8** | Toda persona simulada lleva un identificador que empieza por `DEMO-`. No existen campos para correo ni teléfono personal. | Campo `es_simulada TINYINT(1) NOT NULL DEFAULT 0` y `identificador VARCHAR(20) NULL` en `persona`. Restricción: si `es_simulada = 1` entonces `identificador` debe coincidir con `DEMO-[0-9]{3}` (validado en PHP y CHECK MySQL donde el motor lo soporte). Ausencia de columnas `correo` y `telefono_personal` en la tabla `persona`. |

---

## Sección D — Catálogos de estados

Los catálogos se implementan como tablas `cat_estado_evidencia` y `cat_estado_vigencia`. El PMV no permitirá agregar estados arbitrarios; los valores son fijos y están definidos aquí.

### Siete estados de evidencia

Fuente: Documento 1, sección 2.6.

| Código interno | Etiqueta visible | Descripción |
|----------------|-----------------|-------------|
| `confirmado_cliente` | Confirmado por el cliente | Fuente oficial del cliente que respalda ese atributo concreto, validada por el usuario. El dominio oficial de la fuente no basta; el atributo debe estar respaldado. La atestación del usuario se guarda en un campo separado (`atestacion_usuario`), aparte del respaldo público. |
| `declarado_profesional` | Declarado por el profesional | El propio profesional declaró el dato en una fuente identificable. |
| `corroborado_independiente` | Corroborado por fuentes independientes | Dos o más orígenes realmente independientes coinciden en el dato; dos republicaciones de la misma nota no cuentan como dos orígenes. |
| `reportado_tercero` | Reportado por tercero | Una fuente distinta del cliente y del profesional reporta el dato. |
| `sugerido_preverix` | Sugerido por PREVERIX | El sistema propone el dato sin respaldo factual directo. Se muestra visualmente distinto de los hechos. No cierra hitos ni confirma afirmaciones. |
| `pendiente_conflicto` | Pendiente o en conflicto | Dos fuentes oficiales discrepan, o la afirmación está pendiente de revisión. El usuario decide. |
| `validado_usuario` | Validado por el usuario | El usuario validó la afirmación explícitamente. La atestación se guarda en `atestacion_usuario` aparte del respaldo público. |

> **Nota:** El estado `rechazado` pertenece al **registro de validación** del extractor (tabla o log de afirmaciones rechazadas), no es un octavo estado de evidencia de una afirmación guardada.

### Tres estados de vigencia

Fuente: Documento 1, sección 2.6 y decisión de ambigüedad 3 del D0.

| Código interno | Etiqueta visible | Descripción |
|----------------|-----------------|-------------|
| `vigente_evidencia` | Vigente con evidencia | La afirmación tiene fecha del dato reciente o señal explícita de actualidad aportada por el usuario. |
| `vigencia_pendiente` | Vigencia pendiente | No hay fecha del dato o no hay señal de actualidad; requiere revisión humana. No caduca automáticamente. |
| `historico` | Histórico | El dato está documentado como pasado o superado. Reemplazar una versión no asigna automáticamente esta vigencia: `es_historico` indica versión reemplazada, no antigüedad del hecho. |

> **Distinción importante:** `es_historico = 1` en la tabla `afirmacion` es el indicador técnico de que esa fila fue reemplazada por una versión nueva (INV-6). El estado de vigencia `historico` es una clasificación semántica que el usuario puede asignar independientemente.

---

## Sección E — Restricciones operativas del PMV

- El extractor acepta textos de hasta 12 000 caracteres por ejecución.
- El extractor realiza una sola llamada a la API de Gemini; un reintento solo si hay error técnico, nunca para ocultar datos inválidos.
- JSON parcialmente válido: PHP valida cada afirmación y sus dependencias. Las aceptadas se previsualizan y se guardan solo tras confirmación; las rechazadas se registran con motivo. Se muestra resultado parcial al usuario.
- El servidor MCP devuelve hasta 100 afirmaciones por página, con filtro por familia funcional y estado de evidencia, y cursor de paginación para continuar. Solo lectura; sin SQL libre.
- Dos afirmaciones en conflicto se conservan ambas con estado `pendiente_conflicto`. El sistema no elige automáticamente; el usuario decide desde la pantalla de conflictos y revisión.
- La vigencia no caduca automáticamente. El usuario revisa la fecha del dato y aplica señales de actualidad.
- La pertinencia comercial de un cargo es una sugerencia explícita del sistema, no una declaración de autoridad de compra. Ambas se muestran por separado en directorio, reportes y plan R01.
- Prueba del auditor (referencia para criterios de aceptación): con las nueve celdas de la matriz aplicables y evidencia vinculada únicamente a una celda, el auditor debe listar exactamente ocho vacíos, el conflicto existente si lo hay, y el límite declarado; sin afirmar que los cargos de las celdas vacías no existen.

## Precisión de la regla de datos y de las barreras

Organización, sedes, cargos y canal de proveedores: solo fuentes oficiales y públicas del cliente, conservando enlace y fecha de consulta. Personas reales: solo cuando la organización las publica oficialmente. No extraer perfiles de redes sociales, adivinar correos, almacenar teléfonos o correos personales ni contactar a la empresa o trabajadores para el reto. Los siete estados se conservan como catálogo completo, pero no autorizan introducir fuentes prohibidas en este caso.

Toda afirmación, incluidas sugerencias, requiere una fuente registrada. Para una sugerencia sin respaldo factual directo, se registra procedencia interna de ejecución y sus fuentes de partida; se etiqueta «Sugerido por PREVERIX», sin presentar esa procedencia como prueba oficial ni admitirla para acreditar personas, cargos, sedes o hitos reales.

La separación del texto en JSON es una medida de delimitación, no una garantía contra inyección. PHP valida esquema, referencias, catálogos, cita literal y reglas de negocio; el modelo no decide la confirmación final. Extractor sin herramientas y agente con lista cerrada de consultas MCP de solo lectura. También se consideran no confiables los textos de campos estructurados.

Las afirmaciones que dependan de entidades rechazadas no se guardan. Una falta de acceso, datos, tiempo o cuota produce resultado parcial con motivo. Presupuesto propuesto: entrada de 12 000 caracteres, salida máxima de 50 candidatos y 4096 tokens por llamada, timeout de 30 segundos por intento, un único reintento técnico. Una salida truncada o JSON inválido no se guarda parcialmente como si fuera válido.
