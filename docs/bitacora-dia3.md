# Bitácora PREVERIX — Día 3

**Equipo:** Horizonte  
**Integrante:** ELOY FRANCESCO MATOS GUANDO  
**Fecha de revisión inicial:** 2026-12-06  
**Etapa actual:** D3-13 aplicada. P1–P4 están disponibles desde el único servidor local `127.0.0.1:8001`, conectado a la nueva base de video `preverix_video_dia3`, importada desde `schema.sql` y `seed.sql`. Se conservan sin borrar `preverix_demo_dia3`, `preverix_aceptacion_dia3_p4` y las demás bases históricas. Las pruebas P4 de escritura siguen documentadas contra su base de aceptación original; no se mezclaron con la base limpia de video. Las explicaciones personales y evidencias frente a cámara siguen pendientes; no se declara terminado el Día 3.

## A. Prompts

### Prompt 1 — Revisión del diseño y propuesta del esquema

**Herramienta:** Copilot SDK en VS Code.

```text
[Reto PREVERIX - Documento 3 - Dia 3 Base de evidencias y aplicacion.docx](file:///c%3A/Users/User/Downloads/Reto%20PREVERIX%20-%20Documento%203%20-%20Dia%203%20Base%20de%20evidencias%20y%20aplicacion.docx)
Vamos a construir el Día 3 de PREVERIX. Lee el Documento 3 adjunto y estos archivos actuales:

.kiro/specs/preverix-pmv/design.md
.kiro/specs/preverix-pmv/requirements.md
.kiro/specs/preverix-pmv/tasks.md
.kiro/steering/reglas-preverix.md
.kiro/steering/tech.md

Equipo Horizonte.
Integrante único: ELOY FRANCESCO MATOS GUANDO.

Trabaja en el mismo repositorio. Hoy construiremos únicamente:
- Ficha de expediente.
- Base de evidencias.
- Directorio y detalle.
- Registro y corrección de afirmaciones.

No conectes Gemini, MCP ni n8n todavía. No construyas el extractor, auditor o estratega.

PRIMERA ETAPA: revisar el diseño y proponer el esquema.
Todavía no escribas schema.sql ni ejecutes cambios en la base.

1. Comprueba qué instalación de XAMPP existe y qué versiones reales de PHP y del servidor de base de datos utiliza. Si es MariaDB, indícalo; no lo presentes como MySQL 8. No cambies contraseñas ni configuraciones del sistema.

2. Contrasta el diseño con los requisitos del Día 3. Revisa especialmente:
- País y objetivo obligatorios en el expediente.
- Código DEMO y condición de simulación para cargos, personas y fuentes cuando corresponda.
- Personas exclusivamente simuladas en seed.sql.
- Afirmaciones sobre personas simuladas respaldadas por fuentes simuladas.
- Siete estados de evidencia y tres de vigencia exactos, restringidos también en la base.
- Conservación del título original, idioma y traducción.
- Cargo opcional en vínculo.
- Fecha de consulta obligatoria y fecha del dato opcional.
- Correcciones mediante nuevas versiones, sin sobrescribir valores anteriores.

3. Conserva las entidades del diseño, incluidos Sede y los catálogos. No reduzcas el modelo a nueve tablas solo porque la guía enumera nueve entidades mínimas.

4. Para los estados, explica cómo impedirás valores adicionales directamente en la base. Si mantienes catálogos, una FK por sí sola no garantiza que solo existan los siete y tres valores: propone la restricción adicional compatible con el motor instalado.

5. Presenta una tabla:
Invariante | tabla/campo | restricción de base | validación PHP | prueba directa prevista.

Incluye INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8. INV-7 se probará el Día 4.

6. Si faltan campos o restricciones en design.md, presenta primero las enmiendas necesarias, con:
qué decía, qué debe decir y por qué.
No cambies el diseño en silencio.

7. Prepara docs/bitacora-dia3.md con sus cinco bloques:
A. Prompts.
B. Tres explicaciones.
C. Estado de tareas.
D. Enmiendas al diseño.
E. Fuentes oficiales.

Registra este prompt completo. Deja pendientes las explicaciones, pruebas y fuentes que aún no se hayan realizado; no inventes resultados.

No generes datos reales sobre Las Bambas ni datos semilla todavía. Primero necesitaremos tres fuentes oficiales consultadas y documentadas.

Al terminar, muéstrame las enmiendas y la tabla de restricciones. Espera mi confirmación antes de generar database/schema.sql.
```

### Prompt 2 — Aprobación de enmiendas y generación del esquema

**Herramienta:** Copilot SDK en VS Code.

```text
Apruebo las enmiendas D3-1 a D3-8 y la generación de database/schema.sql, con estas precisiones:

1. Entorno
Usa sintaxis compatible con PHP 8.0.30 y MariaDB 10.4.32 de mi XAMPP. Conserva el stack del curso y documenta la diferencia con MySQL 8. No uses características exclusivas de PHP 8.1.

2. Diseño y trazabilidad
Aplica primero las enmiendas en design.md, requirements.md y tasks.md. Registra en bitacora-dia3.md qué decía cada elemento, cómo quedó y por qué. Conserva los identificadores existentes; no marques tareas como hechas solo por redactarlas.

3. Simulación
Cargo y fuente tendrán marca y código de simulación. Persona conserva es_simulada e identificador DEMO-NNN. Define también cómo identificar vínculos simulados.
En CHECK, exige explícitamente código IS NOT NULL cuando sea simulado: una expresión que produzca NULL no debe permitir el registro.
Las ocho personas del futuro seed serán exclusivamente simuladas.

4. Integridad de fuentes
La afirmación tendrá fuente obligatoria y existente.
La referencia al sujeto debe validarse también en la base: no basta con una etiqueta de texto o validación PHP.
Una afirmación sobre persona simulada debe usar fuente simulada. Protege esa regla tanto al insertar como ante cambios posteriores de fuente, sujeto o condición de simulación. Puedes impedir esos cambios cuando existan referencias.

5. Estados
Mantén los dos catálogos con códigos ENUM exactos, UNIQUE y CHECK contra vacío. Los siete estados de evidencia y tres de vigencia son los del caso, sin sustituciones.
La carga inicial completa de ambos catálogos debe quedar resuelta antes de insertar afirmaciones.

6. Versionado
Prohíbe modificar valor, atributo, sujeto, fuente y demás contenido de una versión existente. Usa comparaciones seguras para campos NULL.
Permite únicamente la transición técnica necesaria para marcar una versión anterior como histórica.
Resuelve expresamente la inicialización de id_afirmacion_raiz: el trigger de inmutabilidad no debe bloquear la primera inserción ni dejar una raíz provisional persistida.
Conserva transacción, bloqueo, version_esperada, unicidad raíz/versión y unicidad de versión actual.

7. Pantallas
Delimita las cuatro pantallas del Día 3 sin eliminar del diseño general las integraciones previstas para días posteriores.

Genera ahora database/schema.sql con InnoDB, utf8mb4, restricciones e índices y los triggers necesarios. No uses DROP DATABASE ni borres datos existentes.

Antes de importarlo, presenta:
- Las enmiendas efectivamente aplicadas.
- Las tablas y restricciones generadas.
- Cómo se inicializan las raíces del historial.
- Cómo se probará cada invariante directamente en la base.

Todavía no generes seed.sql ni la aplicación. No importes el esquema sin mi siguiente confirmación. Registra este prompt completo y distingue claramente entre revisión estática y pruebas ejecutadas.
```

### Prompt 3 — Datos semilla

**Herramienta:** Copilot SDK en VS Code.

```text
Apruebo continuar con los datos semilla, previa enmienda explícita del nombre comercial.

1. Nombre comercial y alias
- nombre_comercial debe admitir NULL mientras no exista respaldo suficiente.
- No guardes “No confirmado” como si fuera un nombre.
- La interfaz mostrará la razón social cuando nombre_comercial sea NULL e indicará “nombre comercial no documentado”.
- Conserva los alias ES/EN como normalizaciones internas de búsqueda, claramente diferenciados de nombres oficiales o traducciones acreditadas.
- Documenta esta enmienda en diseño, esquema, requisitos afectados y bitácora. Prueba el esquema revisado en una base temporal nueva; no borres las anteriores.

2. Fuentes
Conserva F1–F3 con URL, autor, sección, fecha de consulta y fecha del dato cuando se conozca.
Clasifica MMG como fuente corporativa del grupo operador, explicando la relación con Las Bambas; no afirmes que sea un dominio propio de la subsidiaria.
Conserva el límite de acceso al dominio enlazado y no deduzcas contenido que no pudiste consultar.
No asignes vigencia actual automáticamente a datos de informes de años anteriores.

3. Genera database/seed.sql con:
- 1 organización real y 1 expediente.
- 6 fuentes: las 3 oficiales documentadas y 3 simuladas con DEMO.
- 10 cargos, cubriendo las tres familias y los tres niveles. Todos simulados, pues no investigamos cargos oficiales. Dos con título inglés y traducción; al menos dos sin titular.
- 8 personas, exclusivamente simuladas.
- 8 vínculos simulados: seis con cargo y dos con cargo NULL. Las dos personas sin cargo conocido deben poder identificarse claramente.
- Al menos 25 afirmaciones lógicas, más la fila adicional necesaria para que una tenga dos versiones.
- Tres afirmaciones reales, atómicas, sobre la organización, cada una con respaldo oficial concreto.
- Cobertura de los siete estados de evidencia y tres de vigencia mediante fixtures simulados claramente identificados. Un estado de ejemplo no convierte una afirmación DEMO en un hecho real.
- 9 celdas de la matriz del D0.
- 6 acciones pendientes: registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización.

4. Integridad
Toda afirmación sobre persona simulada debe apuntar a fuente simulada. Los cargos ficticios tampoco deben atribuirse a fuentes reales.
Usa raíces binarias fijas de fixture, diferenciadas por afirmación lógica y reutilizadas solo en sus versiones. No las presentes como generadas por PHP.
Conserva todos los triggers y restricciones.

5. Verificación
Importa esquema y seed exclusivamente en la nueva base temporal, deteniéndote ante el primer error.
Ejecuta conteos y consultas que comprueben cada mínimo, las asociaciones opcionales, etiquetas DEMO, fuentes correctas y el historial.
Registra resultados obtenidos, no solo esperados, en bitacora-dia3.md.

Todavía no construyas la aplicación ni importes en una base definitiva. Presenta los conteos, las tres afirmaciones reales y cualquier error o limitación pendiente.
```

### Prompt 4 — Aplicación (solicitud inicial)

**Estado:** la solicitud inicial aplazaba la aplicación. La instrucción posterior del Prompt 6 aprobó únicamente infraestructura local y P1; P2–P4 permanecen pendientes.

### Prompt 5 — Revisión de invariantes

**Estado en ese corte:** pruebas directas de INV-1–INV-6 e INV-8 ejecutadas en bases temporales, con límites documentados abajo. INV-7 y la prueba concurrente de T-030 seguían pendientes en ese momento; la concurrencia se ejecutó después durante P4.

### Prompt 6 — Infraestructura PHP y pantalla P1

**Herramienta:** Copilot SDK en VS Code.

```text
Apruebo continuar con la aplicación del Día 3. Construye únicamente la infraestructura PHP necesaria y P1: Ficha del expediente.

Lee primero el diseño, los requisitos, las tareas y la bitácora actuales. Respeta PHP 8.0.30 y MariaDB 10.4.32, sin frameworks y sin integrar Gemini, MCP o n8n.

1. Configuración y acceso
- Crea app/config.example.php sin credenciales reales.
- El archivo real de configuración debe estar en .gitignore antes de crearlo.
- Usa PDO, utf8mb4, excepciones y sentencias preparadas.
- No concatenes valores del usuario en SQL.
- Escapa los datos al mostrarlos en HTML.
- Protege las operaciones de escritura con token CSRF.
- No expongas contraseñas, consultas ni trazas internas en mensajes al usuario.

2. Base para la demostración
No reutilices ni alteres las bases de prueba existentes.
Comprueba si ya existe una base destinada a la aplicación. Si no existe, crea una base local nueva llamada preverix_demo_dia3 e importa schema.sql y seed.sql, deteniéndote ante el primer error.
No sobrescribas una base existente ni cambies contraseñas o configuraciones de XAMPP.
Documenta la conexión utilizada sin publicar credenciales.

3. Pantalla P1
Implementa la creación y edición del expediente con:
- Cliente, país, oferta y objetivo obligatorios.
- Sector y notas según el diseño.
- Profundidad, modo y formato del reporte conservados.
- Nombre comercial pendiente cuando sea NULL, mostrando la razón social como alternativa.
- Mensajes claros de validación y confirmación.
- Fecha de última modificación.
- Persistencia comprobable al recargar.

El seed ya contiene un expediente. Respeta el alcance de un único expediente: no permitas duplicarlo para demostrar la creación. Propón un recorrido reproducible de alta inicial y otro de edición, usando una base de aceptación separada y vacía de expedientes cuando sea necesario.

4. Interfaz
Diseña una página sencilla, ordenada y adaptable, con navegación prevista para las cuatro pantallas. Las pantallas todavía no construidas deben identificarse como pendientes, sin simular funcionamiento.

5. Pruebas
Comprueba:
- Rechazo de campos obligatorios ausentes o compuestos solo por espacios.
- Alta y edición válidas.
- Persistencia después de recargar.
- Rechazo de duplicación del expediente.
- Texto HTML mostrado como texto, sin ejecutarse.
- Rechazo de escritura sin token CSRF.

No declares resultados que no hayas ejecutado.

6. Documentación
Actualiza README.md con instrucciones reales de instalación y URL local.
Registra este prompt completo, los resultados y las tareas efectivamente realizadas en bitacora-dia3.md.
Indica archivo y líneas donde se aplican las validaciones relevantes.
Si necesitas modificar el diseño, documenta la enmienda.

No construyas P2, P3 ni P4 todavía. Al terminar, presenta la URL para probar P1, los archivos creados y los resultados de las pruebas.
```

### Prompt 7 — Directorio P2

**Herramienta:** Copilot SDK en VS Code.

```text
Continuamos con P2: Directorio. Conserva P1 y la infraestructura existentes. Lee primero el esquema, seed, diseño, requisitos y bitácora actuales.

Construye únicamente P2, sin Gemini, MCP ni n8n y sin implementar todavía P3 o P4.

1. Directorio contra la base
Muestra cargos y personas, incluyendo:
- Familia funcional y nivel del cargo.
- Título original, idioma y traducción separados.
- Estado de evidencia y vigencia de cada afirmación mostrada.
- Código DEMO y etiqueta «Simulado».
- «Titular no documentado» para cargos sin vínculo.
- «Cargo no documentado» para personas sin cargo.

No omitas registros por usar JOIN obligatorios. Una persona con vínculo cuyo id_cargo sea NULL también debe aparecer correctamente.

2. Filtros
Implementa familia, nivel, estado de evidencia y vigencia, combinables y con opción «Todos».
Añade un filtro de tipo: cargos, personas o ambos.

Define cómo se filtran personas sin cargo: deben seguir visibles en «Todos», pero no asignarles una familia o nivel inventados.

Los estados y vigencias pertenecen a atributos concretos, no a una persona completa. Si varios filtros se refieren a afirmaciones, deben coincidir sobre la misma afirmación, no sobre atributos diferentes.

3. Presentación
Distingue «Sugerido por PREVERIX» con texto e indicador visual, sin depender solo del color.
Los registros DEMO deben conservar «Simulado» incluso si su fixture utiliza «Confirmado por el cliente». Eso no acredita un hecho real.
No reclasifiques las fuentes corporativas de MMG como fuentes propias de la subsidiaria para forzar una demostración.

Muestra solo versiones actuales por defecto; una versión actual puede tener vigencia histórica, y ambas condiciones deben distinguirse.

4. Calidad técnica
Usa PDO y parámetros preparados; listas permitidas para filtros; escape HTML; errores sin datos internos.
Mantén la configuración real ignorada por Git.
Conserva el diseño adaptable y la navegación de P1.

5. Pruebas ejecutadas
Comprueba contra el seed:
- Cargos sin titular.
- Personas sin cargo.
- Cada filtro y combinaciones.
- Resultado vacío con mensaje claro.
- Sugerencias visualmente diferenciadas.
- Etiquetas DEMO presentes.
- Exclusión de versiones reemplazadas.
- Ausencia de duplicados visuales causados por múltiples vínculos o afirmaciones.
- P1 sigue funcionando.

Actualiza README, tareas y bitácora con resultados reales y líneas relevantes. Registra este prompt completo.

No declares ejecutada V3 o V5 frente a cámara: esas evidencias se grabarán al final.
Si necesitas cambiar el diseño, documenta la enmienda.

Al terminar, presenta la URL de P2 y los resultados. No construyas P3 ni P4 todavía.
```

### Prompt 8 — Detalle P3 con evidencia

**Herramienta:** Copilot SDK en VS Code.

```text
Construye únicamente P3: Detalle con evidencia, conservando P1 y P2.

Lee el esquema, seed, diseño, requisitos y bitácora actuales. No integres Gemini, MCP ni n8n.

1. Acceso desde el directorio
Añade «Ver detalle» para cada cargo y persona.
Valida tipo e ID con listas permitidas y parámetros preparados.
Devuelve HTTP 400 para parámetros inválidos y 404 para registros inexistentes, sin mostrar errores internos.

2. Información del registro
Para cargos, muestra título original, idioma y traducción por separado; familia, nivel y titular documentado.
Para personas, muestra los vínculos disponibles o «Cargo no documentado».
Conserva código DEMO y etiqueta «Simulado», también en vínculos simulados.

3. Evidencia por atributo
Muestra cada afirmación actual con:
- Atributo y valor.
- Estado de evidencia.
- Vigencia del dato.
- Cita literal.
- Fuente, autor y sección disponibles.
- Fecha del dato y fecha de consulta separadas.
- Número de versión.

Una fecha del dato NULL debe verse como «Desconocida», sin sustituirse por la fecha de consulta.
La atestación del usuario debe mostrarse aparte del respaldo público.

4. Historial
Permite desplegar todas las versiones de una afirmación, agrupadas por raíz.
Distingue «Versión actual» de «Versión reemplazada» y, por separado, la vigencia del dato.
Comprueba que v1 conserva su contenido y v2 muestra la corrección.

5. Enlaces y seguridad
Solo convierte en enlaces las URL con protocolo HTTP o HTTPS permitido.
Una fuente simulada o referencia documental sin URL válida se muestra como texto, sin inventar enlaces.
Escapa todos los valores y conserva los estilos diferenciados para sugerencias y datos simulados.

6. Pruebas
Ejecuta y registra:
- Cargo con título inglés y traducción.
- Cargo sin titular.
- Persona sin cargo.
- Afirmación con fecha del dato desconocida.
- Historial v1/v2.
- Diferenciación de sugerencias y etiquetas DEMO.
- Parámetros inválidos y registro inexistente.
- Vista móvil y navegación de regreso al directorio.
- P1 y P2 continúan funcionando.

Actualiza README, tasks y bitacora-dia3 con el prompt completo, pruebas reales y líneas relevantes.
Documenta cualquier enmienda necesaria al diseño.

No implementes P4 todavía ni marques V2 como grabada frente a cámara. Al terminar, indica la URL de P3 y un registro concreto del seed para probarla.
```

### Prompt 9 — Construcción de P4: registro y corrección de afirmación

```text
Construye P4: Registrar o corregir afirmación. Conserva P1–P3 y todas las restricciones de la base.

Lee los archivos actuales antes de modificar. No conectes Gemini, MCP ni n8n.

1. Registro
Permite seleccionar un sujeto existente y una fuente registrada del expediente.
Exige atributo, valor, cita de respaldo y estados de evidencia/vigencia según el diseño.
Valida en PHP y conserva las restricciones de MariaDB.
No atribuyas afirmaciones de personas simuladas a fuentes reales.

Genera la raíz de v1 en el servidor con random_bytes(16), mediante parámetro preparado. Si falla, no insertes nada.
No permitas que el navegador elija una raíz arbitraria.

2. Corrección
Añade «Corregir» desde P3.
El formulario debe mostrar la versión que se está editando y enviar version_esperada.
El servidor debe:
- Obtener la raíz del registro existente.
- Iniciar transacción y bloquear la versión actual.
- Comparar version_esperada.
- Marcar la anterior como histórica.
- Insertar la siguiente versión, conservando sujeto, atributo y raíz.
- Confirmar solo si todas las operaciones terminan correctamente.
- Hacer rollback completo ante cualquier fallo.

No ejecutes UPDATE sobre el contenido anterior.
Si cambió la versión desde que se abrió el formulario, muestra un conflicto y pide recargar.

3. Seguridad y experiencia
Usa PDO y sentencias preparadas, escape HTML y CSRF.
Valida los IDs y los códigos de catálogo en el servidor.
Tras guardar, redirige al detalle para evitar duplicados al refrescar.
Muestra errores comprensibles, sin SQL, credenciales ni trazas.
Conserva etiquetas Simulado, sugerencias diferenciadas y diseño móvil.

4. Pruebas reales
Ejecuta y registra:
- Registro válido y persistencia al recargar.
- Rechazo sin fuente desde el formulario.
- Rechazo de fuente inexistente mediante solicitud manipulada.
- Rechazo de persona simulada con fuente real.
- Rechazo sin token CSRF.
- Corrección que conserva v1 y crea v2.
- Conflicto de version_esperada desactualizada.
- Dos solicitudes concurrentes de corrección sobre una misma versión: solo una puede prosperar.
- Fallo del INSERT después de marcar la anterior histórica: rollback restaura la versión actual.
- Fallo controlado del generador de raíz mediante una dependencia de prueba, sin modificar la seguridad del entorno.
- P1–P3 siguen funcionando.

Usa registros de aceptación identificados como pruebas, sin destruir las bases temporales conservadas ni el seed original.

5. Documentación
Actualiza README, tasks y bitacora-dia3 con este prompt completo, resultados reales y líneas relevantes.
Documenta cualquier enmienda al diseño.
En el bloque B de la bitácora, propone tres fragmentos para que yo revise y explique con mis palabras; no los presentes como explicaciones personales ya realizadas.

Al terminar, presenta la URL de P4, el recorrido para V1/V4 y los pendientes del Día 3.
No declares grabadas las pruebas frente a cámara ni terminado el video.
```

### Prompt 10 — Cierre de aceptación del Día 3

```text
Vamos a cerrar la aceptación del Día 3, sin integrar funciones del Día 4.

1. Entorno reproducible
Confirma qué servidor, puerto y base utiliza cada pantalla.
Deja P1–P4 accesibles desde una misma URL base y documenta el comando de inicio y la configuración, sin publicar credenciales.
No borres bases conservadas ni sobrescribas el seed.

2. Revisa las pruebas pendientes
Comprueba en la bitácora si realmente se ejecutaron:
- Dos correcciones concurrentes sobre una misma versión: una sola prospera.
- Rollback tras fallar el INSERT de la nueva versión.
- Fallo controlado del generador random_bytes.
No repitas pruebas ya acreditadas sin necesidad. Ejecuta las faltantes y registra resultados reales. Mantén pendientes las que no puedas comprobar.

3. Prepara V1 en phpMyAdmin
Proporciona un INSERT de prueba que tenga válidos todos los demás campos y deje únicamente id_fuente en NULL.
El resultado debe demostrar el rechazo por fuente obligatoria, no fallar antes por otro campo o trigger.
Indica los IDs de fixture necesarios y una consulta de conteo antes/después.
No desactives restricciones.

4. Recorrido del video
Identifica registros concretos para:
V2: cargo inglés con traducción.
V3: cargo sin titular y persona sin cargo.
V4: corrección con versión anterior conservada.
V5: Confirmado por el cliente frente a Sugerido por PREVERIX, manteniendo Simulado en los fixtures.

Evita depender de registros de aceptación con muchas versiones si dificultan explicar el resultado. Propón una base de demostración separada y reproducible a partir de schema.sql y seed.sql, sin borrar las existentes.

5. Documentación
Comprueba los conteos mínimos del seed y las instrucciones del README.
Revisa que config.php y cualquier archivo de pruebas con credenciales estén ignorados y no versionados.
Actualiza tareas según resultados reales.
Deja pendientes las grabaciones y las explicaciones personales del bloque B.

Presenta:
- URL única y base utilizada.
- Resultados de pruebas pendientes.
- INSERT para V1.
- Registros exactos para V2–V5.
- Tres fragmentos breves de código/SQL para que yo los explique con mis palabras.

No publiques todavía ni declares terminado el Día 3.
```

## B. Tres explicaciones

1. **Nombre comercial opcional (DDL, fixture e interfaz):** `organizacion.nombre_comercial` es `VARCHAR(255) NULL` y el seed inserta `NULL`; no almacena “No confirmado”. P1 muestra la razón social cuando ese campo es NULL y la nota «nombre comercial no documentado».
2. **Separación real/DEMO:** F1–F3 se insertan como fuentes públicas no simuladas; las otras tres fuentes, los diez cargos, las ocho personas y los ocho vínculos llevan marca y código DEMO. Las afirmaciones de cargos, personas y vínculos apuntan solo a fuentes simuladas. El estado de una fixture prueba cobertura del catálogo, no la veracidad de su valor.
3. **Historial del seed:** las 25 raíces iniciales son literales binarios fijos; la raíz `00000000000000000000000000000019` identifica el vínculo sintético v1/v2. El seed marca v1 histórica e inserta v2 con la misma raíz y referencia a v1; esto prueba el esquema, no implementa el servicio PHP. En producción, PHP generará las raíces de nuevas v1 con `random_bytes(16)`.

### Fragmentos P4 propuestos para revisión del integrante

Estos son temas/frases de apoyo para que el integrante los revise y explique con sus propias palabras. No se presentan como explicaciones personales realizadas:

1. **Raíz del historial:** «P4 genera la raíz de v1 en el servidor con `random_bytes(16)` y la envía como parámetro binario; el navegador no puede escogerla. Si falla el generador, el alta termina antes del INSERT.»
2. **Corrección concurrente:** «La corrección bloquea la versión con `FOR UPDATE`, compara `version_esperada` y solo cambia `es_historico` en la fila previa; el INSERT de la siguiente versión y el UPDATE pertenecen a la misma transacción.»
3. **Simulación y fuente:** «El formulario y el trigger comprueban que una persona simulada use fuente simulada; la validación PHP también impide asociar cargos DEMO con fuentes reales. Una etiqueta de estado no transforma una fixture en un hecho.»

### Fragmentos de código/SQL para revisión del integrante

Son tres fragmentos breves para explicar con palabras propias; no son explicaciones personales ya realizadas:

1. **Fuente obligatoria — `database/schema.sql`:**

   ```sql
   id_fuente INT UNSIGNED NOT NULL,
   ```

2. **Raíz aleatoria — `app/src/services/AfirmacionService.php`:**

   ```php
   return random_bytes($length);
   ```

3. **Rechazo de versión desactualizada — `app/src/services/AfirmacionService.php`:**

   ```php
   if ((int) $current['es_historico'] !== 0 || (int) $current['version'] !== $expectedVersion) {
       throw new AfirmacionConflictException('La afirmación cambió desde que abriste el formulario. Recarga la versión actual.');
   }
   ```

## C. Estado de tareas

T-001 y T-002 se completaron al crear y probar la estructura/configuración local. T-003 y T-004 se completaron tras importar el esquema corregido y verificar restricciones en bases temporales. T-005 se completó tras importar y verificar `seed.sql` en bases aisladas, incluida la nueva base de video. T-018 está parcialmente completada: alta/edición P1 y sus controles se probaron; transición de hitos permanece bloqueada hasta el flujo de evidencia/confirmación. T-021 y T-033 están completadas tras las pruebas P2/P3. T-009, T-011, T-012 y T-034 se completaron y probaron en `preverix_aceptacion_dia3_p4`; T-030 se completó con pruebas directas y concurrentes. La base actual para el recorrido P1–P4 es `preverix_video_dia3`. Las explicaciones del bloque B y las grabaciones V1/V4/V2/V3/V5 siguen pendientes. No se importó en una base definitiva ni se marca terminado el Día 3.

| Grupo / tareas existentes | Estado | Nota |
|---|---|---|
| T-001–T-002: estructura y acceso PDO | Completada | Infraestructura PHP mínima creada; `app/config.php` está ignorado antes de crearse y la conexión PDO respondió por HTTP. |
| T-006–T-008, T-010: validadores de fuente, celda, sede y vínculo | Pendiente | No se marcaron como hechas por implementar solo las validaciones de P4. |
| T-009: validador de afirmación | Completada | Sujeto tipado, fuente del expediente, catálogo, cita/valor, simulación y atestación; pruebas HTTP negativas y positivas en aceptación. |
| T-011: alta de afirmación | Completada | `random_bytes(16)` inyectable en prueba; raíz de 16 bytes observada en MariaDB; fallo simulado abortó sin insertar. |
| T-012: corrección versionada | Completada | Transacción y bloqueo; v1 conservada, v2+ insertadas, conflicto obsoleto, carrera de dos procesos y rollback probados. |
| T-003–T-004: catálogos y esquema | Completada | Importación y pruebas directas en `preverix_prueba_dia3_d3_9`; la base parcial inicial se conservó. |
| T-005: datos iniciales, ocho personas simuladas y nueve celdas | Completada | `seed.sql` importado y verificado en `preverix_prueba_dia3_seed_d3_10` y en la nueva `preverix_video_dia3`; no se sobrescribió ni se importó en una base definitiva. |
| T-018: P1 ficha | Parcial | Alta, edición, validación, persistencia, escape HTML y CSRF probados; transición de hitos pendiente. |
| T-021: P2 directorio | Completada | Consultas preparadas, filtros combinables, estados/etiquetas y asociaciones opcionales probados; resultados detallados en la subsección de P2. |
| T-033: P3 detalle e historial | Completada | Pruebas y revisión documentadas en la subsección P3; V2 frente a cámara no se declara grabada. |
| T-034: P4 registrar/corregir | Completada | Formulario, corrección, CSRF, validación, PRG, respuestas de error y pruebas reales en la base de aceptación P4. |
| T-019, T-020, T-022–T-027: fuentes, extractor, conflictos, auditor, estratega e integraciones | Pendiente / posterior | Se conservan para días posteriores; no se conectan Gemini, MCP o n8n. |
| T-028: prueba INV-1 | Parcial / pendiente | P4 rechazó por HTTP la fuente ausente y la fuente inexistente manipulada. El INSERT directo con `id_fuente=NULL` devolvió MariaDB 1048 y dejó el conteo en 26; sigue pendiente comprobar específicamente el log de aplicación. |
| T-030: prueba INV-6 | Completada | Pruebas directas de inmutabilidad, raíz, sujeto/atributo y unicidad registradas en D3-9; P4 comprobó conflicto obsoleto, dos procesos concurrentes (solo uno guardó) y rollback ante fallo del INSERT. |
| T-031: prueba INV-8 | Parcial / pendiente | P4 rechazó en HTTP una persona simulada con fuente real; los demás casos de T-031 siguen pendientes. |
| T-029: prueba INV-7 | Pendiente para Día 4 | El Documento 3 asigna esta prueba al Día 4. |
| T-032: prueba del auditor | Pendiente / posterior | No construir el auditor. |

No se descarta ninguna tarea de `tasks.md`; las menciones «fuera del alcance de hoy» son aplazamientos, no descartes.

## D. Enmiendas al diseño

Se aplicaron las enmiendas aprobadas D3-1 a D3-10 en `design.md`, `requirements.md`, `tasks.md`, ADR-002 y el esquema; D3-11 concreta P2, D3-12 P3 y D3-13 amplía P3 a los cinco tipos de sujeto para dar a P4 un destino válido después de cualquier alta/corrección. Se conservan las diez tablas de dominio, incluida `sede`, los dos catálogos y los IDs de tareas existentes. La fila D3-8 registra el estado previo a las pruebas; T-003, T-004, T-005, T-009, T-011, T-012, T-021, T-033 y T-034 tienen el estado observado en C.

| ID | Qué decía antes | Cómo quedó | Por qué |
|---|---|---|---|
| D3-1 | `expediente` no tenía país ni objetivo; tampoco tenía `notas`, aunque R-09 permitía editarlas. | Añadidos `pais NOT NULL`, `objetivo NOT NULL` y `notas NULL` en el diseño y DDL; P1/R-09 exigen cliente, país, oferta y objetivo. | Cumplir los campos obligatorios del Día 3 y persistir las notas requeridas por R-09. |
| D3-2 | Cargo y fuente carecían de condición/código DEMO; persona tenía flag e identificador sin CHECK DB completo. | Cargo y fuente tienen `es_simulada`, `codigo_demo` y CHECK condicional con `codigo_demo IS NOT NULL`; persona conserva `es_simulada`/`identificador` y CHECK de `DEMO-NNN` y nombre simulado. | Base y PHP deben mantener separación visible entre datos reales y simulados; no hay columnas de correo/teléfono en persona. |
| D3-3 | El vínculo no podía declararse explícitamente simulado. | `vinculo` tiene `es_simulada`, `codigo_demo` y CHECK condicional. Trigger impide marcarlo real si su persona o cargo es simulado. | No confundir una relación hipotética con empleo real. |
| D3-4 | El sujeto era una referencia polimórfica validada principalmente por PHP; faltaba la regla fuente/persona simulada en DB. | FK compuesta obliga a que la fuente pertenezca al expediente; trigger comprueba que tipo+ID identifican una entidad existente y pertinente. Persona simulada exige fuente simulada. Triggers protegen cambios de flag/ID y eliminaciones con referencias; la afirmación es inmutable. | Una etiqueta o una validación PHP no bastan para asegurar referencias y respaldo. |
| D3-5 | Catálogos con `codigo UNIQUE` podían admitir otros códigos mediante SQL directo. | `ENUM` exacto, `UNIQUE`, `NOT NULL`, `CHECK(codigo <> '')`; el esquema carga los siete y tres códigos fijos antes de crear afirmaciones. El dominio ENUM más UNIQUE impide códigos adicionales; triggers bloquean UPDATE/DELETE y la creación de afirmaciones exige conteos 7/3. | Impedir valores extra y estados incompletos también en la base. |
| D3-6 | Pantallas generales ubicaban fuentes/extractor/directorio/conflictos, sin las cuatro pantallas concretas del Día 3. | §5.6 y R-18 delimitan P1 ficha, P2 directorio, P3 detalle con fuente/fechas/título/historial y P4 registrar/corregir. Los componentes posteriores permanecen en el diseño. | Cumplir el alcance del Día 3 sin retirar las integraciones futuras. |
| D3-7 | El trigger no impedía sobrescribir contenido; la inicialización de raíz era UPDATE de un valor provisional. | Trigger permite solo `es_historico` 0→1 con comparaciones NULL-safe `<=>`. `id_afirmacion_raiz` es columna generada: v1 usa su propio ID y versiones futuras `id_afirmacion_raiz_referencia`; no hay raíz provisional ni UPDATE inicial. Se mantienen transacción, bloqueo, versión esperada, UNIQUE raíz/versión y UNIQUE raíz actual. | Conservar contenido e historial, impedir versiones actuales duplicadas y permitir v1 sin que el trigger la bloquee. |
| D3-8 | T-018/T-021 no cubrían los campos ni las pantallas solicitadas. | Actualizados T-018 (P1) y T-021 (P2); añadidos T-033 (P3) y T-034 (P4). IDs existentes se conservaron; tareas de fuentes, extractor, auditor, estratega e integraciones siguen pendientes para después. | Trazabilidad de las cuatro pantallas y las dependencias, sin marcar trabajo como terminado. |
| D3-9 | La columna raíz generada `COALESCE(referencia, id_afirmacion)` no es compatible: MariaDB 10.4.32 devuelve error 1901 al referenciar `AUTO_INCREMENT`. | Aprobado: `id_afirmacion` sigue `AUTO_INCREMENT`; raíz `BINARY(16) NOT NULL` generada por el servidor PHP con `random_bytes(16)` para v1 y reutilizada en versiones posteriores. La raíz actual generada depende solo de raíz binaria y `es_historico`. FK de versión concreta sigue apuntando a `id_afirmacion`; trigger verifica raíz, mismo sujeto/atributo y consecutividad. Correcciones obtienen la raíz del registro bloqueado, no de un valor arbitrario del cliente. | Compatibilidad observada en MariaDB real; conservar historial y raíz no provisional sin usar `MAX(id)+1`. |
| D3-10 | `nombre_comercial` era obligatorio aunque F1–F3 no documentan un nombre comercial formal distinto de la razón social; llenar un marcador habría presentado un aviso como dato. | `organizacion.nombre_comercial` es `VARCHAR(255) NULL`; el seed guarda `NULL`. P1 mostrará la razón social y «nombre comercial no documentado». Los alias ES/EN son normalizaciones internas de búsqueda, no nombres oficiales ni traducciones acreditadas. La condición está en DDL, diseño y R-09. | Evitar inventar un nombre; mostrar un fallback explícito sin convertirlo en dato de la organización. |
| D3-11 | R-11/R-18 no definían el filtro de tipo, «Todos» para cada filtro, el tratamiento de una persona con vínculo sin cargo, la coincidencia del estado y vigencia en la misma afirmación, ni la distinción de DEMO frente a `confirmado_cliente`. | Se amplió R-11 y §5.6: tipo cargos/personas/ambos; filtros combinables; estado y vigencia deben coincidir en la misma afirmación actual; las personas sin cargo siguen en «Todos» y no reciben familia/nivel inventados; «Simulado» permanece aunque el estado sea una fixture confirmada; versión actual y vigencia factual son dimensiones distintas. | Expresar los criterios observables de P2 sin alterar el esquema ni clasificar como real un fixture o una fuente corporativa de MMG. |
| D3-12 | P3 nombraba afirmaciones, enlaces, fechas e historial, pero no especificaba cómo presentar fecha del dato NULL, atestación separada, respuesta ante parámetros inválidos ni la política de enlaces a fuentes simuladas. | Diseño §5.6 y R-18 criterios 7–9 fijan fecha NULL como «Desconocida» (sin copiar fecha consulta); atestación separada; etiquetas de versión técnica independientes de vigencia factual; HTTP 400/404; solo URL HTTP/HTTPS válidas de fuentes no simuladas enlazadas. Incluye afirmaciones de vínculos asociados en detalles cargo/persona. | Evitar fechas inventadas, referencias simuladas presentadas como publicación real y confusión entre versión reemplazada y vigencia. |
| D3-13 | P3 aceptaba cargo/persona, pero el esquema y el sujeto polimórfico de P4 también admiten organización, sede y vínculo; una alta válida de estos tipos no tendría destino de detalle. | Diseño §5.6, R-18 y tareas amplían detalle a los cinco tipos permitidos. Se agregan consultas/preparación por tipo en P3 y redirección P4 al registro. La base no se altera. El seed no tiene filas en `sede`, así que no se afirma una prueba de sede existente. | Mantener P4 abierto a todo sujeto válido del esquema y conservar la semántica y las restricciones del modelo. |
| Compatibilidad | Documentos se referían a PHP 8.1 y MySQL 8 como si fueran el entorno local. | Diseño, requisitos, tareas y esquema documentan PHP 8.0.30/MariaDB 10.4.32 locales, preservan el nombre del stack del curso y excluyen sintaxis PHP 8.1-only. | No confundir MariaDB 10.4.32 con MySQL 8 ni exceder el runtime disponible. |

### Compatibilidad local comprobada y referencias técnicas

- Instalación encontrada: `C:\xampp`, XAMPP 8.0.30 y PHP 8.0.30 CLI.
- Servidor incluido: **MariaDB 10.4.32**, confirmado por `mysqld.exe --version`; no es MySQL 8. No había procesos `httpd`, `mysqld` o `mariadbd` activos, por lo que la comprobación fue de binarios instalados, no de una instancia iniciada.
- No se cambiaron contraseñas, configuraciones ni servicios.
- Documentación oficial de compatibilidad consultada: [Generated Columns](https://mariadb.com/docs/server/reference/sql-statements/data-definition/create/generated-columns), [AUTO_INCREMENT](https://mariadb.com/docs/server/reference/data-types/auto_increment), [CONSTRAINT](https://mariadb.com/docs/server/reference/sql-statements/data-definition/constraint), [Trigger Limitations](https://mariadb.com/docs/server/server-usage/triggers-events/triggers/trigger-limitations).

### Revisión estática y ejecución

| Actividad | Estado |
|---|---|
| Lectura y cotejo de diseño, requisitos, tareas, steering y Documento 3 | Revisión estática realizada. |
| Generación de `database/schema.sql` y revisión del DDL/triggers | Revisión estática y prueba de importación en dos bases temporales; no se importó en base definitiva. |
| Compatibilidad raíz generada desde `AUTO_INCREMENT` | Probada en MariaDB 10.4.32: incompatible; error 1901 registrado abajo. |
| Compatibilidad del esquema D3-9 y pruebas directas INV-1–INV-6 e INV-8 | Ejecutadas en `preverix_prueba_dia3_d3_9`; resultados detallados abajo. No se ejecutó el servicio de aplicación ni una prueba concurrente de T-030. |
| Prueba INV-7 | Pendiente para Día 4. |
| Tres fuentes públicas oficiales del grupo operador | Consultadas y documentadas en E; MMG se clasifica como fuente corporativa del grupo, no como dominio propio de la subsidiaria. |
| `seed.sql` y aplicación | Seed generado/verificado en base temporal; P1–P3 se implementaron durante etapas previas y P4 en la etapa actual, probado solo en la base de aceptación P4. |

### Ejecución en instancia temporal aislada

| Operación | Resultado esperado | Resultado obtenido | Error SQL |
|---|---|---|---|
| Iniciar `mysqld.exe` 10.4.32 con `--no-defaults`, puerto 13307 y datadir independiente en la carpeta de sesión | La instancia temporal responde sin usar el datadir ni la configuración de XAMPP. | Correcto: `VERSION() = 10.4.32-MariaDB`, `@@port = 13307`; `@@datadir` apunta a `preverix-prueba-dia3-data`. Se apagó normalmente después del primer intento. | Ninguno. |
| Crear `preverix_prueba_dia3` en esa instancia | Base nueva, sin sobrescribir una existente. | Correcto; se comprobó previamente que el nombre no existía en la instancia aislada. | Ninguno. |
| Importar `schema.sql` con `--abort-source-on-error` | Importación completa o detención en el primer error. | Detenida con código de salida 1 al crear `afirmacion`, línea 304. Quedaron 10 tablas previas (incluidos los dos catálogos con 7 y 3 filas); no existe `afirmacion` ni `accion_r01`, y hay 0 triggers. La base parcial se conserva y no se reutilizará para reintentar. | `ERROR 1901 (HY000) at line 304 in file: 'C:\\Users\\User\\.copilot\\session-state\\930227ee-1b86-4351-9020-df720668110e\\files\\preverix-schema-dia3.sql': Function or expression 'AUTO_INCREMENT' cannot be used in the GENERATED ALWAYS AS clause of \`id_afirmacion\`` |
| Aprobar D3-9 y actualizar el diseño, ADR, tareas, requisitos y DDL | Reemplazar solo tras el error comprobado; conservar ID numérico por versión y no usar `MAX(id)+1`. | Correcto: raíz `BINARY(16) NOT NULL`, servidor genera con `random_bytes(16)` en v1; versiones reutilizan la raíz bloqueada. | Ninguno. |
| Crear `preverix_prueba_dia3_d3_9` y volver a importar el `schema.sql` corregido con `--abort-source-on-error` | Base distinta de la parcial; import completo o detenerse al primer error. | Correcto: base nueva; importación termina con código 0. Se verifican 12 tablas, 17 triggers y ambos catálogos completos. La base anterior no se reusó ni se borró. | Ninguno. |
| Importación de variante de prueba `preverix_prueba_dia3_cat_guard` | Probar el guard de catálogo incompleto sin desactivar restricciones. | Correcto: variante temporal derivada omitió únicamente la séptima fila inicial; importó sin error y mostró 6 estados de evidencia/3 de vigencia. Se conservan todos los CHECK/FK/triggers. | Ninguno en importación. |
| Verificación final de las bases temporales | Confirmar que el esquema y el historial de fixtures siguen íntegros tras las pruebas. | Correcto: la base D3-9 tiene 12 tablas, 17 triggers y 3 afirmaciones en dos raíces; cada raíz conserva exactamente una versión actual. Las tres bases temporales siguen presentes. | Ninguno. |
| Apagar la instancia temporal tras las comprobaciones | Detener MariaDB sin borrar bases ni datadir. | Correcto: `mysqladmin shutdown`; log de MariaDB registra `Normal shutdown` y `Shutdown complete`. Bases y datadir siguen conservados. | Ninguno. |

**Enmienda D3-9 aprobada:** `id_afirmacion` conserva `AUTO_INCREMENT`; la raíz `BINARY(16) NOT NULL` la genera PHP con `random_bytes(16)` en v1 y se reutiliza en las versiones posteriores. La columna generada de raíz actual y su índice UNIQUE dependen solo de la raíz binaria y `es_historico`. Las FK a versiones concretas siguen usando `id_afirmacion`. El trigger comprueba que la raíz inicia en v1 y que las versiones posteriores conservan sujeto y atributo y son consecutivas. La corrección obtiene la raíz bajo bloqueo; el navegador no la define. Se usan parámetros preparados; transporte hexadecimal debe ser 32 caracteres válidos. Si `random_bytes` falla, no se hace INSERT.

### Resultados de pruebas ejecutadas tras D3-9

Todas las filas usan valores ficticios en las bases temporales. «Error SQL» refleja el error observado; «—» significa que no hubo error. La raíz `00112233445566778899aabbccddeeff` usada en SQL directo fue una fixture binaria fija, no se presenta como generada por PHP.

| Prueba / operación | Resultado esperado | Resultado obtenido | Error SQL |
|---|---|---|---|
| Compatibilidad estructural: `id_afirmacion`, `id_afirmacion_raiz`, `raiz_actual_unica` e índices | AUTO_INCREMENT numérico; raíz `BINARY(16) NOT NULL`; raíz actual persistida y única. | Correcto: `id_afirmacion` se describe como `auto_increment`; raíz es `binary(16) NOT NULL`; `raiz_actual_unica` aparece como `STORED GENERATED` sobre raíz/estado; ambos índices UNIQUE aparecen en `information_schema`. | — |
| INV-1: INSERT con fuente inexistente | Rechazo por FK. | Rechazado. | `ERROR 1452 (23000)`, FK `fk_afirmacion_fuente_expediente`. |
| INV-1: INSERT con `id_fuente = NULL` | Rechazo por NOT NULL. | Rechazado. | `ERROR 1048 (23000): Column 'id_fuente' cannot be null`. |
| INV-1: INSERT con tipo/ID de sujeto inexistente | Rechazo por trigger en DB. | Rechazado. | `ERROR 1644 (45000): tipo_sujeto e id_sujeto no identifican una entidad existente del expediente`. |
| INV-1: afirmación de persona simulada con fuente real | Rechazo por trigger en DB. | Rechazado. | `ERROR 1644 (45000): Una afirmación sobre persona simulada requiere fuente simulada`. |
| INV-2: consultar título original, idioma y traducción | Conservar originales separados; permitir traducción NULL. | Correcto: `Chief Buyer Fixture`/`en`/`Comprador de prueba` y otro cargo `Contract Manager Fixture`/`en`/`NULL`. | — |
| INV-3: cargo sin vínculo, persona sin vínculo, vínculo con cargo NULL | Las asociaciones opcionales deben persistir y consultarse. | Correcto: los dos cargos no tienen vínculos; existe persona sin vínculo; ambos vínculos de fixture tienen `id_cargo NULL`. | — |
| INV-3: vínculo a cargo de otra organización | Rechazo por FK compuesta. | Rechazado. | `ERROR 1452 (23000)`, FK `fk_vinculo_cargo_organizacion`. |
| INV-4: fuente con fecha de consulta NULL | Rechazo por NOT NULL. | Rechazado. | `ERROR 1048 (23000): Column 'fecha_consulta' cannot be null`. |
| INV-4: fuente con fecha del dato NULL | Aceptación y conservación de NULL. | Correcto; la fila conserva `fecha_consulta=2026-12-06`, `fecha_dato=NULL`. | — |
| INV-5: códigos iniciales | Exactamente siete estados de evidencia y tres de vigencia, sin sustituciones. | Correcto; las consultas devolvieron los siete y tres códigos exactos registrados en el diseño. | — |
| INV-5: código ENUM ajeno y código duplicado | Rechazo de valor fuera del dominio y duplicado. | Ambos rechazados. | `ERROR 1265 (01000): Data truncated for column 'codigo'`; `ERROR 1062 (23000): Duplicate entry 'confirmado_cliente' for key 'uq_cat_estado_evidencia_codigo'`. |
| INV-5: UPDATE/DELETE de catálogos | Rechazo por triggers inmutables. | Ambos rechazados. | `ERROR 1644 (45000): El catálogo de evidencia es inmutable`; `ERROR 1644 (45000): El catálogo de vigencia es inmutable`. |
| INV-5: INSERT en esquema temporal con catálogo incompleto | Rechazo antes de validar sujeto/fuente. | Correcto: con 6 estados de evidencia y 3 de vigencia, INSERT rechazado por el trigger de afirmación. No se desactivó ninguna restricción. | `ERROR 1644 (45000): Debe cargarse el catálogo completo de siete estados de evidencia`. |
| INV-6: alta v1 con raíz binaria fija | Asignar ID AUTO_INCREMENT; guardar raíz exactamente y hacerla activa. | Correcto: v1 recibió `id_afirmacion=2`; raíz y raíz activa coincidieron byte por byte con los 16 bytes de fixture. Fallos anteriores consumieron el ID 1. | — |
| INV-6: segunda v1 con la misma raíz | Rechazo porque la v1 debe iniciar un historial nuevo. | Rechazada por trigger. | `ERROR 1644 (45000): La versión 1 debe iniciar un historial nuevo`. |
| INV-6: v2 con raíz distinta, sujeto distinto o atributo distinto | Rechazo por trigger, verificando referencia a la v1 real. | Las tres variantes fueron rechazadas; la referencia correcta era `id_afirmacion=2`. | Raíz: `ERROR 1644 (45000): La versión debe conservar la raíz binaria de la versión 1`. Sujeto/atributo: `ERROR 1644 (45000): Una versión debe conservar sujeto y atributo de la versión 1`. |
| INV-6: UPDATE directo de valor, raíz, fuente o sujeto | Rechazo; contenido y raíz inmutables. | Tras corregir un primer intento que apuntó al ID inexistente 1 (0 filas afectadas, no contado como prueba), se repitió sobre `id_afirmacion=2`; las cuatro operaciones fueron rechazadas. | Cada una: `ERROR 1644 (45000): El contenido de una versión es inmutable; solo se permite marcarla histórica`. |
| INV-6: corrección transaccional v1→v2 | v1 conservada y marcada histórica; v2 actual, misma raíz/sujeto/atributo, siguiente versión. | Correcto: una transacción bloqueó v1, la marcó histórica, insertó v2 y confirmó. `id_afirmacion=2` quedó v1 histórica; `id_afirmacion=3` quedó v2 actual con misma raíz y valor nuevo. Los SELECT del trigger sobre `afirmacion` funcionaron. | — |
| INV-6: versión duplicada | Rechazo aunque se intente v2 de nuevo. | Rechazada por trigger de consecutividad. | `ERROR 1644 (45000): La nueva versión debe ser consecutiva`. |
| INV-6: dos versiones actuales en la misma raíz | Rechazo por índice único de raíz actual. | Insert v3 consecutivo fue rechazado por `uq_afirmacion_raiz_actual`; quedó una sola fila actual. | `ERROR 1062 (23000): Duplicate entry ... for key 'uq_afirmacion_raiz_actual'`. |
| INV-6: `version_esperada=1` cuando la activa es v2 | Rechazo como conflicto, sin mutación. | Correcto en un arnés PHP CLI de prueba con PDO y parámetro binario preparado: `REJECTED_STALE expected=1 actual=2`; la fila actual siguió única. No existe aún `AfirmacionService` de producción. | Sin error SQL; rechazo de versión en el control PHP de prueba. |
| INV-6: fallo del INSERT de v3 después de marcar v2 histórica | ROLLBACK debe restaurar v2 actual y dejar v1 histórica. | Correcto en transacción PDO de prueba: el INSERT falló por estado inexistente y el ROLLBACK restauró v2 como actual; no se persistió v3 ni el UPDATE de historial. | `SQLSTATE 23000`, driver `1452`, FK `fk_afirmacion_estado_evidencia`. |
| INV-6: `random_bytes(16)` y parámetro preparado binario | El servidor PHP genera y persiste exactamente 16 bytes; el ID de versión sigue numérico. | Correcto en PHP CLI 8.0.30 con PDO nativo: INSERT ficticio aceptado, `id_afirmacion` AUTO_INCREMENT, raíz coincide byte por byte y representa 32 caracteres hex. La raíz de esta prueba sí fue generada por PHP; la fixture SQL anterior no. | — |
| INV-8: marcas DEMO sin código/prefijo/formato requerido | Rechazo por CHECK. | Cargo sin código, cargo con prefijo incorrecto, fuente simulada sin código, vínculo simulado sin código y persona con formato/nombre inválido fueron rechazados. | `ERROR 4025 (23000)`, constraints `chk_cargo_demo`, `chk_persona_demo`, `chk_fuente_demo`, `chk_vinculo_demo`. |
| INV-8: vínculo real con persona simulada | Rechazo por trigger. | Rechazado. | `ERROR 1644 (45000): Un vínculo con persona o cargo simulado no puede ser real`. |
| INV-1/INV-8: cambiar marca de simulación de fuente o persona ya referidas | Rechazo posterior a afirmación. | Ambos UPDATE fueron rechazados por triggers. | `ERROR 1644 (45000): No se puede cambiar la simulación de una fuente referenciada`; equivalente para persona referenciada. |
| INV-8: columnas de contacto personal en `persona` | No debe existir `correo` ni `telefono_personal`. | Correcto: consulta a `information_schema.COLUMNS` devolvió 0. | — |

**Límites del corte de esquema previo a P4:** en ese momento todavía no existía el servicio de producción, por lo que la falla controlada de raíz, el rechazo obsoleto y el rollback se ejercitaron con arneses PHP/PDO temporales y T-030 concurrente seguía pendiente. P4 resolvió después esas limitaciones: la falla del generador inyectable, el conflicto/rollback de aplicación y la carrera concurrente constan en la sección P4. No se modificó `random_bytes` ni la seguridad del entorno. No se generaron personas ni datos reales; todas las filas son fixtures ficticias y permanecen solo en bases temporales.

### Restricciones y pruebas directas previstas

La columna de pruebas conserva el plan original; los resultados ejecutados constan en la tabla anterior.

| Invariante | tabla/campo | restricción de base | validación PHP | prueba directa prevista |
|---|---|---|---|---|
| INV-1 | `afirmacion.id_fuente`, `tipo_sujeto`, `id_sujeto` | `id_fuente NOT NULL` con FK compuesta `(id_fuente,id_expediente)`; trigger valida existencia y tipo del sujeto; triggers impiden borrar sujeto referenciado. | Rechazar fuente/sujeto inexistentes y exigir fuente simulada para persona simulada. | INSERT de afirmación con fuente NULL/inexistente o tipo/ID de sujeto inválido debe fallar; afirmación de persona simulada con fuente real debe fallar. |
| INV-2 | `cargo.titulo_original`, `idioma_titulo`, `titulo_es` | `titulo_original` e `idioma_titulo` `NOT NULL`; traducción nullable. Los campos se almacenan separados. | Exigir título e idioma; no reemplazar ni traducir el título original al guardar. | Insertar título original en inglés, idioma `en` y traducción; consultar las tres columnas y verificar valores separados, incluido `NULL` de traducción en otro cargo. |
| INV-3 | `cargo`, `persona`, `vinculo.id_persona`, `id_organizacion`, `id_cargo` | Tablas separadas; FK y `NOT NULL` para persona/organización; `id_cargo NULL` opcional con FK; FK compuestas evitan sede/cargo de otra organización; no hay cargo en `persona`. | Validar IDs; permitir cargo sin titular y persona sin cargo; mostrar la marca DEMO del vínculo. | Insertar cargo sin vínculo, persona sin cargo y vínculo con cargo NULL; probar asociación de cargo/sede de otra organización (debe fallar); revisar columnas de persona. |
| INV-4 | `fuente.fecha_consulta`, `fecha_dato` | `fecha_consulta DATE NOT NULL`; `fecha_dato DATE NULL`. | Exigir fecha de consulta válida; aceptar fecha del dato ausente sin sustituirla por la fecha de consulta. | INSERT sin `fecha_consulta` debe fallar; INSERT con `fecha_dato = NULL` debe aceptarse. |
| INV-5 | `cat_estado_evidencia.codigo`, `cat_estado_vigencia.codigo`; FK de `afirmacion` | ENUM de siete/tres códigos exactos, `UNIQUE`, `NOT NULL`, `CHECK(codigo <> '')`; bootstrap completo en schema antes de afirmaciones; triggers bloquean inserción extra, UPDATE y DELETE. | Cargar opciones de catálogos; rechazar código ajeno y mostrar «Sugerido por PREVERIX» diferenciado. | Insert inválido, octavo/cuarto código, UPDATE o DELETE de catálogo deben fallar; intentar INSERT de afirmación si falta un código debe fallar. |
| INV-6 | `afirmacion.id_afirmacion`, `id_afirmacion_raiz BINARY(16)`, referencia v1, `version`, `es_historico` y contenido | Raíz binaria suministrada al insertar; FK de referencia a `id_afirmacion` de v1; UNIQUE raíz/versión y raíz activa generada; triggers validan raíz, sujeto/atributo, consecutividad e inmutabilidad salvo es_historico 0→1. | `random_bytes(16)` en el servidor; parámetro preparado binario; en corrección cargar raíz de la fila bloqueada, comparar `version_esperada`, cambiar solo la fila anterior e insertar siguiente; rollback explícito. | Alta v1 con raíz de fixture; verificar AUTO_INCREMENT y raíz; UPDATE de valor/raíz rechazado; v2 conserva raíz/sujeto/atributo; probar duplicados, dos actuales, version_esperada obsoleta y rollback completo si falla el INSERT. |
| INV-8 | Marca y código en cargo/persona/vínculo/fuente; columnas personales | CHECKs exigen explícitamente `codigo_demo IS NOT NULL` en filas simuladas y prefijo `DEMO-`; persona exige `DEMO-NNN` y nombre patrón; trigger vincula simulación de extremos y protege flags referenciados. No hay correo/teléfono personal en persona. | Validar flags/códigos/nombre, marcar «Simulado» y limitar personas del futuro seed a simuladas. | Insert simulada sin código o con prefijo/formato incorrecto debe fallar; vínculo con extremos simulados no real; cambio de flag referido debe fallar; verificar ausencia de columnas de contacto. |

**INV-7:** no se prueba en esta etapa de base; su prueba de instrucciones en texto de fuentes sigue pendiente para el Día 4.

**Datos semilla:** las ocho personas son exclusivamente simuladas. Los datos no respaldados sobre cargos y vínculos también son DEMO. Las tres afirmaciones no simuladas se limitan a valores concretos respaldados por F1–F3; no se registran personas reales ni se atribuyen cargos, canales o procedimientos a la organización.

### Pruebas de `seed.sql` y D3-10 en base temporal aislada

La instancia fue MariaDB `10.4.32-MariaDB`, puerto `13307`, con `--no-defaults` y datadir de sesión independiente. Se comprobó que la base nueva no existía antes de crearla. La base temporal y las tres bases anteriores se conservan; no se cambió una base definitiva ni se borró ninguna base.

| Operación | Resultado esperado | Resultado obtenido | Error SQL |
|---|---|---|---|
| Crear `preverix_prueba_dia3_seed_d3_10` | Crear una base temporal nueva sin reemplazar ninguna existente. | Correcto; el nombre no aparecía en `SHOW DATABASES`. Se conservaron `preverix_prueba_dia3`, `preverix_prueba_dia3_d3_9` y `preverix_prueba_dia3_cat_guard`. | Ninguno. |
| Importar `database/schema.sql` deteniéndose ante el primer error | Esquema completo, catálogos cerrados y triggers presentes. | Correcto, código de salida 0: 12 tablas, 17 triggers, 7 códigos de evidencia y 3 de vigencia. | Ninguno. |
| Importar `database/seed.sql` deteniéndose ante el primer error | Seed completo sin desactivar restricciones. | Correcto, código de salida 0. Un expediente, 6 fuentes, 10 cargos, 8 personas, 8 vínculos, 26 filas de afirmación/25 raíces, 9 celdas y 6 acciones. | Ninguno. |
| Verificar organización y expediente | 1 organización real, `nombre_comercial=NULL`, 1 expediente con país y objetivo. | Correcto: `Minera Las Bambas S.A.`, nombre comercial NULL, alias `minera las bambas`/`las bambas`, dominio `www.lasbambas.com`; país Perú. D3-10 conserva el fallback para P1 en diseño y R-09. | Ninguno. |
| Verificar fuentes | Tres fuentes públicas no simuladas y tres fuentes DEMO internas; metadatos de F1–F3 conservados. | Correcto: `publica`/no simulada = 3; `interna_preverix`/simulada = 3, cada una con código DEMO. F1 conserva `fecha_dato=NULL`; F2 `2025-12-31`; F3 `2025-10-24`. | Ninguno. |
| Verificar cargos y asociaciones opcionales | 10 cargos simulados que cubren las 9 combinaciones familia/nivel; dos títulos originales ingleses con traducción; al menos dos sin titular. | Correcto: 10 DEMO; nueve combinaciones cubiertas y el cargo profesional adicional de contratos; 2 originales en inglés con `titulo_es`; 4 cargos sin vínculo titular. Los bytes UTF-8 de país y títulos se consultaron mediante `HEX()`. | Ninguno. |
| Verificar personas y vínculos | 8 personas exclusivamente DEMO; 8 vínculos DEMO, seis con cargo y dos con cargo NULL; personas sin cargo identificables. | Correcto: 8/8 personas simuladas y con identificador DEMO-NNN; vínculos con cargo = 6, sin cargo = 2. DEMO-007 y DEMO-008 son las dos personas con cargo desconocido. | Ninguno. |
| Verificar separación de fuentes | Afirmaciones ficticias de persona, cargo o vínculo no deben usar fuentes reales; afirmaciones de personas simuladas requieren fuente simulada. | Correcto: 0 afirmaciones ficticias con fuente real; 8 afirmaciones sobre personas usan fuente DEMO; 0 afirmaciones reales de organización usan fuente simulada. | Ninguno. |
| Verificar estados de fixtures | Los siete estados de evidencia y los tres de vigencia aparecen, sin tratar fixtures DEMO como hechos. | Correcto: consultas a los catálogos y afirmaciones DEMO confirmaron cobertura de los 7 estados de evidencia y 3 de vigencia. | Ninguno. |
| Verificar matriz y acciones | Nueve celdas sin duplicados y seis acciones pendientes, etiquetadas DEMO y sin asignaciones reales. | Correcto: 9 celdas (3 P1 y 6 P2); 6 acciones `pendiente`, las 6 con prefijo DEMO y sin cargo, canal ni responsable. | Ninguno. |
| Verificar historial | 25 afirmaciones lógicas en 26 filas; una afirmación tiene v1 histórica y v2 actual, misma raíz fija. | Correcto: 25 raíces, 1 versión histórica, 25 actuales; raíces de 16 bytes. La raíz `...19` conserva v1/v2 consecutivas y un solo registro actual. Consultas de duplicados devolvieron 0. | Ninguno. |
| Apagar la instancia temporal | Detener MariaDB sin eliminar la base ni su datadir. | Correcto: `mysqladmin shutdown` terminó con código 0; el proceso ya no estaba activo y los archivos de `preverix_prueba_dia3_seed_d3_10` permanecen. | Ninguno. |

Las tres afirmaciones reales almacenadas son: razón social `Minera Las Bambas S.A.` según F2; MMG Limited como operador según F1; y uso de `Las Bambas` en el título del reporte de sostenibilidad según F3. Sus valores, citas, URL, autor, sección, fecha de consulta y fecha del dato se consultaron en la base. La limitación de acceso previamente documentada se mantiene: el dominio enlazado por F1 respondió HTTP 418; no se le atribuye contenido no consultado.

### Aplicación Día 3 — revisión estática y pruebas P1

Las siguientes verificaciones corresponden a la implementación PHP, no a una suite automatizada. Se separan las operaciones efectivamente ejecutadas de la revisión estática; no se afirma cobertura de P2–P4.

| Operación / prueba | Resultado esperado | Resultado obtenido | Error |
|---|---|---|---|
| Añadir `/app/config.php` a `.gitignore` antes de crear la configuración local | Git ignora el archivo real y el ejemplo no contiene credenciales reales. | Correcto: `git check-ignore -v app/config.php` devolvió la regla `/app/config.php`; `app/config.example.php` contiene marcadores `CHANGE_ME`. | Ninguno. |
| Comprobar runtime/extensiones y sintaxis PHP | PHP 8.0.30, `pdo_mysql` disponible y todos los archivos PHP parsean. | Correcto: `php -l` se ejecutó en todos los PHP, incluido el `config.php` local ignorado; sin errores de sintaxis. PDO conectó mediante la petición HTTP de P1. | Ninguno. |
| Preparar base demo nueva | Solo crearla si no existía; detener importación en el primer error. | Correcto: se comprobó que `preverix_demo_dia3` no existía; se creó y se importaron `schema.sql` y `seed.sql` con éxito. Consulta posterior: 12 tablas y exactamente 1 expediente. Las bases temporales anteriores no se reutilizaron ni modificaron. | Ninguno. |
| GET a `http://127.0.0.1:8000/ficha.php` en la base demo | Respuesta P1, PDO conectado, fallback visible y formulario de edición sin duplicar expediente. | HTTP 200; se mostró razón social como alternativa y «nombre comercial no documentado», además del expediente seed existente. | Ninguno. |
| POST con cada obligatorio ausente o compuesto por espacios | Rechazo de cliente, país, oferta y objetivo; ninguna fila creada. | Correcto en la base separada `preverix_aceptacion_dia3`: 8 casos (4 campos × ausente/espacios) rechazados; respuestas de validación HTTP 422. | Ninguno. |
| Alta inicial válida en base de aceptación vacía | Crear el único expediente y pasar a edición. | Correcto: un expediente creado; la redirección y recarga mostraron sus valores persistidos. | Ninguno. |
| POST de edición válida seguido de recarga | Actualizar campos permitidos y persistirlos. | Correcto: la edición se guardó y se verificó tras una nueva carga HTTP. La consulta de aceptación confirmó una fila y `ultima_modificacion > created_at`. | Ninguno. |
| Intentar duplicar el expediente de aceptación y el expediente seed demo | Rechazar con conflicto y conservar conteo 1 por organización. | Correcto: ambos intentos devolvieron HTTP 409; consulta confirmó exactamente una fila en cada base. | Ninguno. |
| Mostrar `<script>alert(1)</script>` como nota | Mostrar texto escapado, sin elemento script ejecutable ni escritura interpretada como marcado. | Correcto: la respuesta HTML contenía `&lt;script&gt;...`; el contenido se verificó en el navegador como texto. Las notas de aceptación se restauraron después a contenido seguro. | Ninguno. |
| POST de escritura sin token CSRF | Rechazar y no modificar la fila. | Correcto: HTTP 403; consulta posterior confirmó que los datos persistidos no cambiaron. | Ninguno. |
| Revisión responsive/navegación en 360 px | Sin desbordamiento horizontal; las pantallas no construidas se declaran pendientes. | Correcto: `clientWidth=360`, `scrollWidth=360`, cuatro elementos de navegación y tres etiquetados como pendientes. | Ninguno. |
| Revisión de configuración/conexión documentada | Documentar host, puerto y base sin publicar credenciales. | Se utilizó `127.0.0.1:3306`, MariaDB local XAMPP, base `preverix_demo_dia3`; el secreto permanece en `app/config.php`, ignorado por Git. | Ninguno. |
| Estado al cierre de esta etapa | P1 disponible para prueba local; procesos de aceptación temporales detenidos. | El servidor PHP de demo permanece en `127.0.0.1:8000` para uso local; se detuvo el servidor auxiliar de aceptación. MariaDB XAMPP permanece activo; no se alteraron contraseñas ni configuración. | Ninguno. |

**Límites de la etapa P1:** las pruebas de campos, alta, edición, recarga, duplicación, XSS y CSRF fueron pruebas HTTP manuales, no una suite automatizada. En ese momento no se probaron P2, P3 o P4; P2 se implementó y verificó después, con resultados en la subsección siguiente. Siguen sin probarse la concurrencia de altas, P3, P4, las integraciones y las transiciones de hitos. La transición de hitos se mantiene de solo lectura y se informa al usuario; T-018 queda parcial por ese límite. No se requirió enmienda a `design.md` ni `requirements.md` para P1. La base de aceptación `preverix_aceptacion_dia3` conserva una organización y un expediente de prueba con notas restauradas a contenido seguro; no es una base temporal histórica del DDL.

**Archivos y líneas de validación (código P1):**

- `app/src/validators/ExpedienteValidator.php:6-11, 25-45`: campos obligatorios, normalización, rechazo de espacios y mensajes.
- `app/public/ficha.php:43-46, 53-61, 69-87`: protección CSRF, rechazo de duplicación, validación y despacho de creación/edición.
- `app/src/bootstrap.php:73-75, 78-92`: escape HTML, generación del token y comparación segura CSRF.
- `app/src/Database.php:27-40`: DSN `utf8mb4`, excepciones PDO y prepares nativos.
- `app/src/services/ExpedienteService.php:47-90, 113-170`: consultas preparadas, transacciones, bloqueo contra duplicación y persistencia de `ultima_modificacion`.
- `app/public/ficha.php:124-128` y `app/templates/ficha.php:59-61`: fallback de nombre comercial.
- `app/templates/ficha.php:18-22, 89-125, 142-144`: pantallas pendientes, campos del formulario, parámetros conservados y fecha de modificación.
- `.gitignore:5` excluye `app/config.php`; la regla se comprobó antes de crear el archivo.

### P2 — pruebas ejecutadas contra el seed de demostración

Se usó la base existente de aplicación `preverix_demo_dia3` sin cambiar sus datos. Verificación PDO de solo lectura: MariaDB `10.4.32-MariaDB`, 10 cargos, 8 personas, 8 vínculos y 26 filas de afirmación. Las comprobaciones HTTP se realizaron en `http://127.0.0.1:8000/directorio.php`.

| Operación / prueba | Resultado esperado | Resultado obtenido | Error |
|---|---|---|---|
| Carga inicial y tipo «Cargos y personas» | Mostrar cada entidad una vez; vista solo de versiones actuales. | HTTP 200; 10 cargos + 8 personas = 18 tarjetas; 18 afirmaciones de cargo/persona y 4 afirmaciones actuales de vínculo se muestran agrupadas; 22 indicadores «Versión n · actual». | Ninguno. |
| Tipo «Solo cargos» | Mostrar cargos y ocultar personas. | Correcto: 10 cargos, 0 personas. | Ninguno. |
| Tipo «Solo personas» | Mostrar personas y ocultar cargos. | Correcto: 0 cargos, 8 personas. | Ninguno. |
| Familia `contratos` | Filtrar cargos y personas vinculadas a cargos de esa familia. | Correcto: 4 cargos y 3 personas. | Ninguno. |
| Nivel `gerencia` | Filtrar cargos y personas vinculadas a cargos de ese nivel. | Correcto: 3 cargos y 2 personas. | Ninguno. |
| Estado `confirmado_cliente` | Filtrar registros por la afirmación con ese estado y mostrar su vigencia. | Correcto: 2 cargos y 1 persona; las fixtures continúan etiquetadas «Simulado» y no se presentan como hechos. | Ninguno. |
| Vigencia factual `historico` | Mostrar las versiones actuales cuyo dato está marcado histórico, sin confundirlo con reemplazo técnico. | Correcto: 3 cargos y 3 personas. Los registros conservan la etiqueta de versión actual y una etiqueta separada «Vigencia: Histórico». | Ninguno. |
| Combinación familia `contratos` + nivel `gerencia` | Ambos filtros aplicados al mismo cargo vinculado de la persona. | Correcto: 1 cargo y 1 persona. | Ninguno. |
| Combinación estado `confirmado_cliente` + vigencia `historico` | Ambos valores deben pertenecer a la misma afirmación. | Correcto para el seed: 0 cargos y 1 persona. El SQL emplea una sola subconsulta `EXISTS` de afirmación para ambos criterios. | Ninguno. |
| Combinación sin coincidencias (familia `contratos`, nivel `gerencia`, estado `confirmado_cliente`) | Respuesta vacía con mensaje que no implique inexistencia. | Correcto: HTTP 200, 0 cargos, 0 personas y mensaje «No hay registros para estos filtros». | Ninguno. |
| Cargos sin titular | Mostrar indicación explícita. | Correcto: 4 textos «Titular no documentado», correspondientes a C07–C10. | Ninguno. |
| Personas con vínculo y `id_cargo=NULL` | Incluir persona en «Todos» y mostrar «Cargo no documentado», sin inferir familia/nivel. | Correcto: 2 indicaciones, correspondientes a las personas DEMO-007 y DEMO-008. | Ninguno. |
| Etiquetas y sugerencia | Mantener «Simulado» aunque la fixture indique «Confirmado por el cliente»; diferenciar sugerencia con texto e indicador, no solo color. | Correcto en el navegador: 54 etiquetas «Simulado», 3 insignias «Sugerido por PREVERIX» con marca visual y texto, y aviso explícito para estado `confirmado_cliente` con fuente DEMO. | Ninguno. |
| Reemplazo v1/v2 del seed | La vista por defecto no debe tratar v1 como actual; la vigencia histórica debe permanecer diferenciada. | Consulta de solo lectura a la raíz `...19`: 2 filas, 1 reemplazada, 1 actual (v2). En P2 la persona asociada muestra el atributo de vínculo de v2 con «Versión 2 · actual» y no contiene el valor v1. Vigencia factual se presenta separada. | Ninguno. |
| Registros repetidos por relaciones/afirmaciones | Las afirmaciones no deben multiplicar la tarjeta del sujeto y relaciones repetidas deben deduplicarse al agrupar titulares/cargos. | Correcto: 18 tarjetas para 18 sujetos únicos, sin multiplicación por las 22 afirmaciones visibles. El seed tiene cero personas con más de un vínculo; además se invocó la función de deduplicación con dos filas sintéticas del mismo par persona/cargo y devolvió una asociación. | Ninguno. |
| Filtro inválido | Rechazo claro sin mostrar trazas. | Correcto: `evidencia=invalid` recibió HTTP 400, mensaje de filtro no válido y sin SQLSTATE, excepción ni stack trace. | Ninguno. |
| P1 y navegación | P1 sigue respondiendo; navegación P1→P2 funciona y P3/P4 continúan pendientes. | Correcto: P1 y P2 respondieron HTTP 200; la navegación P1→P2 está enlazada. P3 y P4 permanecen no construidas. | Ninguno. |
| Vista móvil | Diseño adaptable sin overflow horizontal. | Navegador integrado a 375 px: `clientWidth=375`, `scrollWidth=375`; las 18 tarjetas y los filtros se presentan en una columna adaptable. | Ninguno. |
| V3/V5 frente a cámara | No declarar evidencias grabadas; se grabarán al final. | Pendientes; no se grabó ni se declara evidencia frente a cámara. | No aplica. |

**Revisión estática P2:** PDO utiliza prepares nativos de la conexión existente; los valores de filtros se validan con listas cerradas y solo pasan como parámetros. Los fragmentos dinámicos SQL son alias/columnas constantes internas, nunca valores de usuario. Se usan consultas separadas para entidades, relaciones y afirmaciones actuales, `LEFT JOIN` para cargo opcional y agrupación por sujeto; el resultado evita obligar JOINs que omitan registros. En el arranque de MariaDB desde la configuración XAMPP existente, el motor quedó «ready for connections» y las consultas completaron; la consola también mostró errores 1593 de hilos de replicación por nombre de usuario vacío en metadatos `master_info`. No se modificó ni investigó la configuración de replicación por estar fuera de alcance.

**Archivos y líneas P2:**

- `app/src/services/DirectoryService.php:6-56`: listas permitidas y parsing; `:60-137`: carga y agrupación por sujeto; `:140-218`: filtros SQL preparados de cargos/personas; `:231-271`: estado y vigencia en el mismo `EXISTS`; `:273-310`: afirmaciones con `es_historico=0`; `:313-353`: vínculos con cargo opcional y deduplicación.
- `app/public/directorio.php:22-65`: validación de filtros, errores seguros y carga.
- `app/templates/directorio.php:59-107`: selectores/ayuda; `:111-115`: estado vacío; `:118-240`: cargos, personas y asociaciones opcionales.
- `app/templates/partials/afirmaciones.php:1-33` y `app/templates/partials/vinculo-afirmaciones.php:1-23`: atributo/valor, estado, vigencia, versión actual, DEMO y sugerencia.
- `app/public/css/app.css:401-704, 711-760`: estilos y adaptación responsive de P2.
- `app/templates/ficha.php:18-22`: navegación P1→P2 con P3/P4 pendientes.

### P3 — pruebas ejecutadas contra `preverix_demo_dia3`

La consulta HTTP a P3 requiere la base demo existente y no escribe datos. La primera apertura encontró detenidos tanto el servidor PHP como MariaDB; el puerto 3306 no estaba escuchando. Se iniciaron los procesos locales existentes con la configuración XAMPP sin modificarla; tras ello P1, P2 y P3 respondieron correctamente. La base demo y las bases temporales se conservaron.

| Operación / prueba | Resultado esperado | Resultado obtenido | Error |
|---|---|---|---|
| Lint PHP P3 | Todos los archivos nuevos y las plantillas tocadas parsean en PHP 8.0.30. | Correcto: `RecordDetailService.php`, `detalle.php`, `templates/detalle.php`, `templates/directorio.php` y `templates/ficha.php` pasaron `php -l`. | Ninguno. |
| Abrir cargo desde P2 | Cada tarjeta de cargo ofrece enlace a P3 con tipo/ID; retorno vuelve al directorio. | Correcto: el navegador encontró 18 enlaces «Ver detalle» (10 cargos y 8 personas). P3 se abrió desde un registro y el enlace «Volver al Directorio» regresó a P2. | Ninguno. |
| Cargo con título inglés | Separar título, idioma, traducción, familia, nivel y código DEMO. | Correcto: `DEMO-CARGO-004`, HTTP 200; título «Simulated Contracts Manager», idioma `en`, traducción «Gerencia Simulada de Contratos», familia Contratos, nivel Gerencia y etiqueta «Simulado». | Ninguno. |
| Cargo sin titular | Mostrar «Titular no documentado». | Correcto: `DEMO-CARGO-007`, HTTP 200, texto visible; sin advertencias PHP. | Ninguno. |
| Persona sin cargo conocido | Mostrar «Cargo no documentado» y conservar vínculo/código DEMO. | Correcto: `DEMO-007`, HTTP 200; el vínculo con `id_cargo=NULL` aparece con etiqueta «Cargo no documentado», «Simulado» y `DEMO-VINCULO-007`. | Ninguno. |
| Evidencia actual y fechas desconocidas | Mostrar atributo/valor, estado, vigencia, fuente/cita, autor/sección, versión y dos campos de fecha separados; NULL no toma la fecha de consulta. | Correcto: en `DEMO-CARGO-004` se mostraron el estado y la vigencia, cita y metadatos de fuente; `Fecha del dato: Desconocida` y `Fecha de consulta: 2026-12-06` aparecen por separado. La atestación del usuario tiene bloque independiente. | Ninguno. |
| Historial v1/v2 | Agrupar por raíz; conservar contenido v1 y mostrar corrección v2; separar versión técnica de vigencia factual. | Correcto en `DEMO-004`: raíz fija `...19`; la interfaz desplegable mostró el texto original de v1, «Versión reemplazada · 1», el texto corregido de v2 y «Versión actual · 2». Cada versión conserva su estado y vigencia factual por separado. | Ninguno. |
| Sugerencia y fixture | Mostrar «Sugerido por PREVERIX» con indicador textual/visual y mantener «Simulado». | Correcto en `DEMO-CARGO-005`, HTTP 200; aparecieron la insignia «Sugerido por PREVERIX» y «Simulado». El estado no se interpretó como hecho real. | Ninguno. |
| Enlaces de fuente | Permitir solo HTTP/HTTPS válidas para fuentes reales; no enlazar referencias simuladas ni protocolos no permitidos. | Correcto: pruebas PHP de URL aceptaron HTTP y HTTPS válidos de fuente no simulada; rechazaron fuente simulada, `javascript:`, FTP y URL con credenciales. En páginas DEMO, la URL `example.invalid` se muestra como texto, sin `href`. | Ninguno. |
| Tipo/ID inválidos | HTTP 400 para tipo desconocido, ID no numérico, cero o ID ausente, sin trazas. | Correcto: los cuatro casos respondieron HTTP 400 con mensaje genérico y sin Warning, SQLSTATE ni stack trace. | Ninguno. |
| Registro inexistente | HTTP 404 sin filtrar detalles internos. | Correcto: `tipo=cargo&id=99999` respondió HTTP 404 con aviso genérico; sin diagnósticos internos. | Ninguno. |
| Revisión responsive | A 375 px no debe existir overflow horizontal. | Correcto en navegador integrado: `window.innerWidth=375`, `documentElement.scrollWidth=360`; el documento no desborda el viewport. | Ninguno. |
| Navegación móvil e historial desplegable | Poder desplegar v1 y volver a P2 desde P3. | Correcto en navegador: v1 quedó visible al desplegar el historial; el enlace regresó a `directorio.php`, que mostró las 18 tarjetas/enlaces. | Ninguno. |
| Continuidad P1/P2 | Las pantallas anteriores deben seguir disponibles después de P3. | Correcto: `ficha.php` y `directorio.php` respondieron HTTP 200 tras reiniciar los servicios locales. | Ninguno. |
| Escape y datos internos | Ningún valor dinámico debe renderizarse sin `h()`; errores no deben mostrar paths/SQL. | Revisión estática de la plantilla y de los manejadores; respuestas inválidas revisadas por HTTP. En una primera pasada visual se detectó una clave `id_persona` no incluida en el SELECT de titulares; se añadió y se repitieron cargo/persona: ambos HTTP 200, sin Warning/Notice ni ruta local. | Corregido; no quedó error. |
| V2 frente a cámara / P4 | No presentar V2 como grabada ni implementar P4 durante la etapa P3. | En el corte P3, la grabación no se realizó y P4 estaba pendiente; la implementación posterior de P4 y sus pruebas están documentadas a continuación. | No aplica. |

**Revisión estática P3 (estado actual):** el tipo usa el allowlist de cinco entidades —organización, sede, cargo, persona y vínculo— e ID positivo decimal acotado a entero PHP; consultas PDO preparadas y sujetos restringidos al expediente. Para detalle persona/cargo se agregan afirmaciones de vínculos asociados sin JOIN obligatorio; una lista de placeholders con valores enlazados resuelve esos vínculos. La condición de fuente simulada suprime el enlace aun cuando el valor de referencia contenga `https://`; salida dinámica HTML escapa texto y atributos.

**Archivos y líneas P3:**

- `app/public/detalle.php:20-80`: método GET, lista permitida de tipos, validación de ID, respuestas HTTP 400/404 y errores de carga sin detalle interno.
- `app/src/services/RecordDetailService.php:6-80`: despacho por tipo, carga del registro y validación de URL HTTP/HTTPS, excluyendo fuentes simuladas.
- `app/src/services/RecordDetailService.php:82-212`: consultas PDO preparadas de organización, sede, cargo, persona, vínculos y titulares.
- `app/src/services/RecordDetailService.php:213-280`: afirmaciones actuales e históricas, fuentes y agrupación por raíz.
- `app/templates/detalle.php:25-99`: escape/render de valores de evidencia, fuente, fechas, cita y atestación separada; `:100-289` registro, atributos y vínculos; `:290-348` versiones actuales/reemplazadas y acceso a corrección.
- `app/templates/directorio.php:145, 200`: enlaces «Ver detalle» para cada cargo y persona.
- `app/public/css/app.css:636-805, 937-965`: presentación de P3, grupos e historial; grillas responsive.
- `.kiro/specs/preverix-pmv/design.md:786, 795`, `requirements.md:382, 399-401` y `tasks.md:318-323`: alcance P3 y enmienda D3-12. En el corte P3, T-033 estaba completada y T-034 pendiente; P4 se completó después.
- `README.md:125-135` y esta bitácora `:733-768`: URL, ejemplos seed, resultados ejecutados y límites de grabación documentados.

### P4 — pruebas ejecutadas en `preverix_aceptacion_dia3_p4`

La base temporal P4 no existía al comprobarla. Se creó con InnoDB/utf8mb4, se importó `database/schema.sql` y luego `database/seed.sql` con `--abort-source-on-error`; ambos finalizaron con código 0. No se conectó la aplicación de prueba a `preverix_demo_dia3`, ni se cambió/eliminó ninguna base previa. La instancia informó `10.4.32-MariaDB`; PHP CLI y el servidor local informaron 8.0.30. Los fixtures añadidos usan el cargo DEMO 1 y fuente DEMO 4, todos identificados `P4-PRUEBA-*`.

| Operación / prueba | Resultado esperado | Resultado obtenido | Error / observación |
|---|---|---|---|
| Lint PHP 8.0.30 | Controladores, servicios, validadores, plantillas y prueba auxiliar parsean sin errores. | Correcto: la revisión final ejecutó `php -l` en los 22 archivos PHP de `app/` y `tests/`; todos pasaron. Antes de las pruebas se corrigieron parámetros PDO extra en alta v1 y un placeholder repetido. | Sin errores PHP restantes. |
| Importación de aceptación | Importar esquema y seed en la base nueva, detenerse al primer error. | Correcto: ambos imports con `--abort-source-on-error` terminaron con código 0. Se verificaron 7 estados de evidencia, 3 de vigencia y los triggers originales presentes. | Ningún error SQL. `sede` tiene 0 filas en el seed. |
| GET de P4 | Formulario 200 con sujetos, fuentes y catálogos; todos los registros sintéticos deben indicar DEMO/Simulado. | Correcto: HTTP 200; el formulario mostró los cinco tipos admitidos disponibles en la base (no había sedes), las 3 fuentes públicas y 3 simuladas, los 7 estados y 3 vigencias exactos, y etiquetas DEMO en personas/cargos/vínculos/fuentes simulados. | Ninguno. |
| Alta válida y persistencia | Crear v1; PRG al detalle; recarga conserva registro y raíz de 16 bytes. | Correcto: POST HTTP 303; el detalle cargo 1 respondió 200. Afirmación 27 quedó v1 actual, fuente DEMO 4, raíz hexadecimal `001B49B0C2FC46CC715C40703024643E` de 16 bytes. Tras la corrección se consultó nuevamente P3 y la base; valor/cita originales permanecen en v1. | Ninguno. |
| Validación de contenido y catálogos | Rechazar campos obligatorios en blanco, códigos de estado ajenos al catálogo y estado `validado_usuario` sin atestación explícita. | Correcto: cada POST manipulado respondió HTTP 422; no se escribió una afirmación. | Ninguno. |
| Redirección PRG | Tras un alta válida, redirigir a P3 para el sujeto y mostrar el registro al seguir el enlace. | Correcto: `P4-PRUEBA-REDIRECT` respondió HTTP 303 con `Location: detalle.php?tipo=cargo&id=1#afirmacion-34`; el destino respondió HTTP 200 y mostró el valor guardado. | Ninguno. |
| Escape de HTML en la evidencia | Texto HTML se presenta como texto, sin ejecución. | Correcto: valor `<img src=x onerror=alert(1)>` aparece codificado como `&lt;img ...&gt;` en P3; no aparece la etiqueta sin escapar. | Ninguno. |
| Fuente ausente en POST | Rechazo de fuente obligatoria. | Correcto: HTTP 422 al omitir `id_fuente`; no se insertó afirmación. | Ninguno. |
| Fuente inexistente manipulada | Rechazo de una fuente no registrada en el expediente. | Correcto: fuente `999999` dio HTTP 422; no se insertó afirmación. | Ninguno. |
| Persona simulada con fuente real | Rechazo en PHP de una combinación DEMO/fuente real. | Correcto: `persona:1` con F1 (fuente real 1) dio HTTP 422; no se insertó afirmación. | Ninguno. |
| Cargo simulado con fuente real | Los cargos ficticios tampoco se atribuyen a fuentes reales. | Correcto: `cargo:1` con F1 dio HTTP 422; no se insertó afirmación. | Ninguno. |
| Token CSRF ausente | Rechazar cualquier escritura sin token. | Correcto: HTTP 403. | Ninguno. |
| IDs de corrección inválidos/inexistentes | HTTP 400 para formato inválido; HTTP 404 para ID inexistente. | Correcto: `id_afirmacion=x` respondió 400; `id_afirmacion=999999` respondió 404. | Ninguno; mensajes genéricos. |
| Corrección v1→v2 e historial | Mantener v1 intacta, crear v2 actual y redirigir 303; versión obsoleta devuelve 409. | Correcto: afirmación 27/v1 conserva valor y cita originales y queda `es_historico=1`; afirmación 28/v2 conserva sujeto, atributo y raíz con referencia a 27 y queda actual. Un POST con `version_esperada=1` después de abrir v2 devolvió HTTP 409. El detalle muestra las versiones juntas. | Ninguno. |
| Dos correcciones concurrentes | Solo una solicitud para la misma versión gana; la otra informa conflicto. | Correcto: dos procesos PHP CLI sincronizados intentaron corregir la versión actual; sus salidas fueron `SAVED:29` y `CONFLICT`. La base mostró una sola v3 nueva y una sola versión actual. | Un primer colector PowerShell falló al llamar `.Trim()` sobre stderr vacío después de terminar los workers; se leyeron sus salidas exactas y se corroboró el resultado en SQL. No fue un error de la aplicación. |
| Rollback si falla el INSERT nuevo | Tras error del INSERT, v1 debe seguir actual y debe quedar una sola fila. | Correcto: trigger temporal `trg_p4_test_abort` generó `SQLSTATE '45000'`, `MESSAGE_TEXT='P4 controlled INSERT failure'`; POST devolvió HTTP 500 con «La versión anterior se conserva», sin `SQLSTATE` ni detalle interno. SQL confirmó para `P4-PRUEBA-ROLLBACK`: 1 fila, 1 actual, versión máxima 1. Se retiró únicamente el trigger de prueba; los triggers del esquema permanecen. | El comparador PowerShell de la primera verificación esperaba un campo tabulado y terminó con código 1; se volvió a consultar y se observó exactamente `1 / 1 / 1`. |
| Fallo inyectado del generador | Excepción de dependencia de prueba debe abortar antes de insertar, sin alterar seguridad del entorno. | Correcto: `AfirmacionService` recibió un callable de test que lanzó excepción; salida `ROOT_FAILURE_ABORTED_WITHOUT_INSERT`, conteo antes/después idéntico. No se reemplazó `random_bytes` ni se tocó configuración de seguridad. | Ninguno. |
| Continuidad P1–P3 | Las pantallas anteriores continúan disponibles en la misma base de aceptación. | Correcto: HTTP 200 para P1, P2, detalle de cargo, persona, organización y vínculo. El detalle de `sede&id=1` respondió 404 porque la semilla tiene 0 sedes; no se afirma haber probado un registro de sede existente. El alta/corrección redirigió a P3. | Limitación de cobertura de seed, no fallo de la consulta. |
| Vista móvil | P4 legible sin desbordamiento horizontal. | Correcto en navegador integrado: viewport configurado a 375 px; ancho de documento 360 px y no hubo desbordamiento horizontal; el formulario pasó a una columna. | Ninguno. |

### Cierre final de aceptación — 2026-12-06

**Servidor único de video:** PHP integrado 8.0.30 en `127.0.0.1:8001`; MariaDB `10.4.32-MariaDB` en `127.0.0.1:3306`; el proceso recibe `PREVERIX_DB_NAME=preverix_video_dia3` y usa las credenciales locales de `app/config.php`. P1 (`/ficha.php`), P2 (`/directorio.php`), P3 (`/detalle.php?...`) y P4 (`/afirmacion.php`) usan `app_database()` y respondieron HTTP 200 en este mismo origen y base. El antiguo servidor dividido de `:8000` se detuvo; no se borró ninguna base. `preverix_demo_dia3` y `preverix_aceptacion_dia3_p4` se conservaron. La nueva base `preverix_video_dia3` se creó solo tras verificar que no existía; se importaron `schema.sql` y `seed.sql`, ambos con salida final código 0. Un primer comando cliente no llegó a conectar por agrupar argumentos nativos de PowerShell (`ERROR 2005`, host interpretado como una cadena con varios argumentos); se corrigió pasando cada argumento separado, antes de ejecutar el import. No hubo cambios SQL por el intento fallido ni se sobrescribió una base.

**Conteos reales del seed en `preverix_video_dia3`:** 1 organización, 1 expediente, 6 fuentes (3 no simuladas y 3 DEMO), 10 cargos simulados, 8 personas simuladas, 8 vínculos simulados (6 con cargo y 2 con `id_cargo=NULL`), 26 filas de afirmación en 25 raíces, 7 estados de evidencia, 3 de vigencia, 9 celdas, 6 acciones y 3 afirmaciones reales de organización. Las 25 raíces tienen exactamente una versión actual; 0 afirmaciones DEMO usan fuente real. Hay 4 cargos sin vínculo, 2 títulos ingleses con traducción, 6 acciones con prefijo DEMO y `sede` tiene 0 filas. Cada conteo se consultó después de importar; no se modificó ni se reimportó el seed tras las pruebas.

| Operación / prueba | Resultado esperado | Resultado obtenido | Error / observación |
|---|---|---|---|
| Una URL para P1–P4 | Cuatro pantallas disponibles desde el mismo servidor y la misma base. | Correcto: `127.0.0.1:8001`, base `preverix_video_dia3`; ficha, directorio, cargo 4, vínculo 4, formulario P4 y los fixtures C07/DEMO-007 respondieron HTTP 200. El proceso de `:8000` ya no escucha. | Ninguno. |
| Seed mínimo | Confirmar cada mínimo y relaciones opcionales sin cambiar el seed. | Correcto: conteos indicados arriba; 25 raíces/26 versiones, incluyendo v1/v2 del vínculo DEMO-VINCULO-004. Los estados de evidencia cubren 7/7 y las vigencias 3/3. | Ninguno. |
| INSERT V1 con solo `id_fuente=NULL` | Rechazo explícito por fuente obligatoria; ninguna fila añadida. | Correcto: PDO contra `preverix_video_dia3`, organización 1, expediente 1, `reportado_tercero` 4, `vigencia_pendiente` 2 y raíz nueva `F1000000000000000000000000000001`. Error `SQLSTATE 23000`, driver `1048`, `Column 'id_fuente' cannot be null`; conteo 26 antes y 26 después. El INSERT está en README para phpMyAdmin. La corrida registrada fue PDO, no la interfaz gráfica. | Ningún otro campo falló; el sujeto organización evita la condición del trigger para personas simuladas. |
| V2 — cargo inglés | Idioma y traducción separados. | Correcto: cargo `id=4`, `DEMO-CARGO-004`, «Simulated Contracts Manager», `en`, traducción «Gerencia Simulada de Contratos». P3 HTTP 200. | Fixture simulada. |
| V3 — asociaciones opcionales | Cargo sin titular y persona sin cargo. | Correcto: cargo `id=7`, `DEMO-CARGO-007`, cero vínculos; persona `id=7`, `DEMO-007`, vínculo `id=7` con `id_cargo=NULL`. Directorio y detalles mostraron los rótulos esperados. | Fixture simulada. |
| V4 — historial corregible | Conservar versiones previas y dejar disponible «Corregir» en la actual. | Correcto: vínculo `id=4`, `DEMO-VINCULO-004`; raíz fija `...19`, afirmación 25/v1 histórica y 26/v2 actual; P3 muestra ambos valores y ofrece «Corregir». No se creó v3 durante esta verificación. | Para grabar, corregir v2 desde `detalle.php?tipo=vinculo&id=4`; la nueva versión se añadirá, no sobrescribirá v1/v2. |
| V5 — estados en fixtures | Contrastar confirmado y sugerido manteniendo «Simulado». | Correcto: afirmación 4/cargo 1 (`DEMO-CARGO-001`) usa `confirmado_cliente`; afirmación 8/cargo 5 (`DEMO-CARGO-005`) usa `sugerido_preverix`. Ambas fichas muestran estado, código DEMO y «Simulado»; las fuentes son `DEMO-FUENTE-001/002`. | Los estados de prueba no acreditan hechos reales. |
| Configuración y archivos de prueba | `app/config.php` no versionado; ningún archivo de prueba que contenga credenciales versionado. | Correcto: `git check-ignore -v` confirmó `.gitignore:5:/app/config.php`; `git ls-files -- app/config.php tests` no devolvió archivos. La búsqueda de contraseña/secretos/DSN en `tests/` no encontró coincidencias; el helper `p4_acceptance_worker.php` no contiene credenciales. | `tests/` está sin seguimiento y no se añadió al `.gitignore` porque no contiene secretos. |

Las tres pruebas que ya estaban registradas —carrera concurrente, rollback tras un INSERT fallido y fallo controlado del generador de raíz— se verificaron en las filas de P4 anteriores y **no se repitieron**. El resultado previo fue: `SAVED`/`CONFLICT` en dos procesos, rollback con v1 aún actual y `ROOT_FAILURE_ABORTED_WITHOUT_INSERT` sin cambio en el conteo. No queda ninguna de esas tres pendiente. La prueba gráfica en phpMyAdmin no se declara ejecutada.

No fue necesaria una enmienda de diseño. En este cierre no se modificaron `design.md`, `requirements.md`, `schema.sql` ni `seed.sql`; solo se cambió la base de conexión del servidor local y se actualizaron instrucciones/registro de aceptación.

**Revisión estática P4:** todos los valores dinámicos se enlazan mediante PDO preparado; el SQL dinámico se limita a consultas fijas. El allowlist de tipos es `organizacion`, `sede`, `cargo`, `persona` y `vinculo`; los IDs y códigos se vuelven a validar en el servidor. La raíz binaria se genera exclusivamente con `random_bytes(16)`, no se recibe del formulario. La corrección obtiene la raíz bajo `FOR UPDATE`, compara versión esperada, actualiza solamente `es_historico`, inserta v+1 y confirma al final; `Throwable` activa rollback. El trigger de MariaDB conserva la defensa de inmutabilidad y de fuente simulada para personas. P4 además rechaza en PHP fuentes reales para cualquier sujeto DEMO. CSRF se valida antes de escribir; errores PDO se registran con SQLSTATE solo en log y se muestran como mensajes genéricos.

**Archivos y líneas P4:**

- `app/public/afirmacion.php:24-219`: allowlist de modo y método, lectura de versión, CSRF, respuestas 400/403/409/422/500, llamadas de alta/corrección y redirección PRG.
- `app/src/validators/AfirmacionValidator.php:38-162, 164-341`: opciones de sujetos/fuentes/catálogos y validación de contenido, IDs, estados, atestación y compatibilidad real/DEMO.
- `app/src/services/AfirmacionService.php:25-60, 62-106`: alta de v1 con raíz binaria creada por el servicio y carga de la versión para corregir.
- `app/src/services/AfirmacionService.php:108-238`: transacción, bloqueo `FOR UPDATE`, comparación de versión esperada, actualización exclusiva de `es_historico`, INSERT de la siguiente versión, commit/rollback y generador inyectable de raíz.
- `app/templates/afirmacion.php:47-228`: formulario escapado, token CSRF, sujeto/fuente, contenido, estados y atestación separada.
- `app/templates/detalle.php:290-348`: botón «Corregir» desde una afirmación actual e historial de versiones.
- `app/src/services/RecordDetailService.php:6-280` y `app/public/detalle.php:20-80`: detalle y destino P3 para los cinco tipos admitidos.
- `tests/p4_acceptance_worker.php:1-91`: dependencias de prueba para falla controlada de raíz y solicitudes concurrentes; no está publicado bajo `app/public`.
- `.kiro/specs/preverix-pmv/tasks.md:327-332`: alcance y estado de T-034; `.kiro/specs/preverix-pmv/design.md:797` y `requirements.md:382, 399-402`: enmienda D3-13 y criterios P3/P4.
- `README.md:137-169`: servidor, base única, V1 en phpMyAdmin y recorridos reproducibles V1–V5.

El servidor local de video permanece disponible solo en `http://127.0.0.1:8001`; usa `preverix_video_dia3` y no se publica en la red. La base de pruebas `preverix_aceptacion_dia3_p4` sigue conservada pero ya no está conectada al servidor. Se conserva `tests/p4_acceptance_worker.php` para reproducir los fallos inyectados y la carrera concurrente.

**Estado de evidencia audiovisual:** los recorridos V1 (alta) y V4 (corrección) se proponen en README y en la respuesta final; no se grabaron. V2/V3/V5 y el video final siguen pendientes. Las tres propuestas nuevas de B esperan revisión y explicación personal del integrante.

## E. Fuentes oficiales

Fecha de consulta de las fuentes siguientes: **2026-12-06**. Las tres son páginas/documentos públicos del sitio corporativo de MMG, operador y accionista de Las Bambas según F1. No se consultaron redes sociales, agregadores ni páginas de terceros.

### F1 — Página oficial de operaciones: Las Bambas

- **URL exacta:** <https://www.mmg.com/operations/las-bambas/>
- **Autor:** MMG Limited, autor corporativo; no se indica autor individual.
- **Sección:** Operations > Las Bambas > Overview; enlace “Las Bambas website”.
- **Fecha de consulta:** 2026-12-06.
- **Fecha del documento:** no se indica fecha de publicación ni de actualización en la página.
- **Fecha del dato:** no indicada para la afirmación sobre operador; `fuente.fecha_dato = NULL`.
- **Fragmento literal:** “Minera Las Bambas belongs to a consortium led by MMG Limited (MMG) (62.5%) together with Guoxin International Investment Co. Ltd (22.5%) and CITIC Metal Co. Ltd (15%), with MMG as the operator.”
- **Fragmento literal adicional:** “Visit the Las Bambas website for further information on the operation.”
- **Dato respaldado:** MMG se identifica como operador y con 62.5% del consorcio; la denominación pública en inglés es “Las Bambas”. El enlace de la propia página apunta exactamente a `http://www.lasbambas.com/home/`, por lo que respalda el dominio `www.lasbambas.com`.
- **Motivo de oficialidad:** página corporativa de MMG en “Operations”; la propia página identifica a MMG como operador. Es una fuente corporativa del grupo operador, no un dominio propio de la subsidiaria ni una fuente `oficial_cliente`.
- **Límite:** el dominio enlazado respondió HTTP 418 a las herramientas de consulta directa. El dominio se registra por el enlace oficial de F1; no se atribuye contenido adicional a la página inaccesible.

### F2 — MMG 2025 Annual Report

- **URL exacta del documento:** <https://www.mmg.com/content/uploads/2026/04/e_2026-04-21_2025-Annual-Report-1.pdf>
- **Página de publicación:** <https://www.mmg.com/investors/reports-and-presentations/mmg-2025-annual-report/>
- **Autor:** MMG Limited, autor corporativo.
- **Sección:** Glossary, p. 241 impresa; lista de subsidiarias, p. 197 impresa.
- **Fecha de consulta:** 2026-12-06.
- **Fecha del documento:** ejercicio 2025; publicado en el sitio el 21 de abril de 2026.
- **Fecha del dato:** 2025-12-31, cierre del ejercicio cubierto por el informe anual.
- **Fragmento literal:** “MLB Minera Las Bambas S.A., a non wholly-owned subsidiary of MMG and the owner of the Las Bambas mine” (glosario, p. 241 impresa).
- **Dato respaldado:** razón social exacta `Minera Las Bambas S.A.` y relación con MMG. El informe también lista `Minera Las Bambas S.A. | Peru | Mineral exploration and production` (p. 197 impresa).
- **Motivo de oficialidad:** informe anual corporativo publicado en la sección de reportes para inversionistas de MMG; identifica a Minera Las Bambas S.A. como subsidiaria y propietaria de la mina. Se clasifica `publica`, no `oficial_cliente`.

### F3 — Las Bambas Sustainability Report 2024

- **URL exacta del documento:** <https://www.mmg.com/content/uploads/2025/10/LAS-BAMBAS-SUSTAINABILITY-REPORT-2024.pdf>
- **Página de publicación:** <https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/>
- **Autor:** MMG Limited, autor corporativo; no se atribuye autoría individual.
- **Sección:** Message from MMG Limited's CEO, p. 4; el PDF es el reporte de sostenibilidad de Las Bambas.
- **Fecha de consulta:** 2026-12-06.
- **Fecha del documento:** reporte del año 2024; publicado en el sitio el 24 de octubre de 2025.
- **Fecha del dato:** 2025-10-24 para la publicación del título citado; el periodo del reporte es 2024.
- **Fragmento literal:** “On behalf of MMG, I am pleased to present the Las Bambas Sustainability Report 2024.” (p. 4).
- **Dato respaldado:** el reporte corporativo usa la denominación pública en inglés `Las Bambas`; no establece que esa sea la razón social ni un nombre comercial registral.
- **Motivo de oficialidad:** documento PDF y página de publicación en el sitio corporativo de MMG, presentado como reporte corporativo de sostenibilidad de Las Bambas. Se clasifica `publica`, no `oficial_cliente`.

### Resultado para los campos de organización y las afirmaciones reales

| Dato | Valor propuesto | Fuente | Fragmento de respaldo |
|---|---|---|---|
| Razón social | `Minera Las Bambas S.A.` | F2 | “MLB Minera Las Bambas S.A., a non wholly-owned subsidiary of MMG and the owner of the Las Bambas mine”. |
| Nombre comercial | **No confirmado como nombre comercial formal.** `Las Bambas` solo puede proponerse como etiqueta/denominación pública de la operación, sin afirmar registro comercial. | F1, F3 | F1: “Visit the Las Bambas website for further information on the operation.” F3: “the Las Bambas Sustainability Report 2024.” |
| Dominio oficial | `www.lasbambas.com` (host observado en el enlace; no se infiere protocolo seguro). | F1 | El enlace “Las Bambas website” apunta a `http://www.lasbambas.com/home/`. |
| Forma legal en español | `Minera Las Bambas S.A.` (el informe anual consultado está en inglés, pero conserva esta razón social en español); no se encontró otra denominación española publicada como alias. | F2 | “Minera Las Bambas S.A.” |
| Denominación publicada en inglés | `Las Bambas` como denominación de la operación; **no** es traducción de la razón social. | F1, F3 | “Las Bambas website”; “Las Bambas Sustainability Report 2024.” |
| Alias normalizado para búsqueda (ES) | `minera las bambas` — normalización interna derivada del nombre legal; no se presenta como alias publicado oficialmente. | F2 | “Minera Las Bambas S.A.” |
| Alias normalizado para búsqueda (EN) | `las bambas` — normalización interna de la denominación pública en inglés; no se presenta como traducción del nombre legal. | F1, F3 | “Las Bambas website”; “Las Bambas Sustainability Report 2024.” |
| Operación y operador (afirmación real respaldada) | MMG Limited es el operador y participa con 62.5% en el consorcio indicado por la página. | F1 | “MMG Limited (MMG) (62.5%) … with MMG as the operator.” |
| Propiedad de la mina (afirmación real respaldada) | El informe anual identifica a Minera Las Bambas S.A. como propietaria de la mina Las Bambas. | F2 | “the owner of the Las Bambas mine”. |
| Sitio oficial (afirmación real respaldada) | La página corporativa de operaciones enlaza `www.lasbambas.com` como el sitio de Las Bambas. | F1 | “Visit the Las Bambas website” y el enlace `http://www.lasbambas.com/home/`. |

**Tres afirmaciones reales respaldadas e insertadas en `seed.sql`:**

1. La razón social que registra el informe anual 2025 es `Minera Las Bambas S.A.` (F2).
2. MMG Limited es el operador de Las Bambas (F1); el fragmento además indica 62.5% de participación del grupo en el consorcio descrito.
3. La denominación pública usada en el título del reporte corporativo de sostenibilidad es `Las Bambas` (F3); no se interpreta como razón social ni como nombre comercial formal.

**Resultado D3-10:** F1–F3 no prueban un nombre comercial formal distinto de la razón social. Por eso `nombre_comercial` queda `NULL` en el seed y P1 muestra la razón social junto con «nombre comercial no documentado». Los alias `minera las bambas` y `las bambas` son claves normalizadas de búsqueda, no nombres oficiales ni traducciones acreditadas. No se investigaron cargos ni personas oficiales; los cargos, las personas y los vínculos del seed son DEMO. No se atribuyen cargos, canales ni procedimientos a la organización. INV-7 del Día 4 sigue pendiente; la prueba concurrente de T-030 se ejecutó posteriormente durante P4, aunque el resto de T-030 sigue pendiente. No se declara terminado el Día 3.
