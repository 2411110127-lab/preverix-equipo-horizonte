# PREVERIX — Equipo Horizonte

**Integrante:** ELOY FRANCESCO MATOS GUANDO  
**Curso:** Inteligencia Artificial de Sistemas · VI Ciclo · 2026-II  
**Universidad Nacional de Cañete**

> **Nota sobre nombre del equipo:** El Documento 2 indica la convención `preverix-equipoN`. Este repositorio usa `preverix-equipo-horizonte` porque el equipo no tiene número asignado. Si la docente exige numeración, el nombre del repositorio deberá actualizarse antes de la publicación final.

---

## Descripción del PMV (cinco líneas)

PREVERIX orienta al responsable comercial de un proveedor FRP/PRFV para ingresar a Minera Las Bambas.  
Organiza cargos, personas, vínculos y evidencias separadas, con fuentes y fechas.  
Gemini extrae candidatos; PHP valida y calcula vacíos; Gemini propone tareas correctivas.  
El estratega consulta datos por MCP de solo lectura y propone un plan R01 con reporte PDF.  
R00 identifica un cargo o canal respaldado; R01 exige una RFQ oficial recibida, sin garantizar una venta.

---

## Estructura del repositorio

| Ruta | Contenido |
|------|-----------|
| [`README.md`](README.md) | Este archivo |
| [`.gitignore`](.gitignore) | Exclusiones de Git (incluye `.env` y `app/config.php`) |
| **Aplicación Día 3** | |
| [`app/`](app/) | Configuración de ejemplo, conexión PDO y pantallas P1–P4 |
| [`database/schema.sql`](database/schema.sql) | Esquema MariaDB del Día 3 |
| [`database/seed.sql`](database/seed.sql) | Datos iniciales y fixtures DEMO |
| **Steering** | |
| [`.kiro/steering/product.md`](.kiro/steering/product.md) | Qué es PREVERIX, usuario, seis componentes y fuera de alcance |
| [`.kiro/steering/tech.md`](.kiro/steering/tech.md) | Stack obligatorio (PHP, MySQL, Gemini, MCP Python, n8n) |
| [`.kiro/steering/structure.md`](.kiro/steering/structure.md) | Carpetas, convenciones de nombres y etiqueta DEMO |
| [`.kiro/steering/reglas-preverix.md`](.kiro/steering/reglas-preverix.md) | Seis reglas del caso, regla de datos, ocho invariantes y catálogos de estados |
| **Especificación** | |
| [`.kiro/specs/preverix-pmv/requirements.md`](.kiro/specs/preverix-pmv/requirements.md) | Requisitos R-01 a R-18 con historias de usuario y criterios EARS |
| [`.kiro/specs/preverix-pmv/design.md`](.kiro/specs/preverix-pmv/design.md) | Arquitectura C4, modelo ER (10 tablas + 2 catálogos), versionado transaccional con `version_esperada`, contratos JSON con fixtures etiquetados y 7 pantallas |
| [`.kiro/specs/preverix-pmv/tasks.md`](.kiro/specs/preverix-pmv/tasks.md) | Tareas de implementación y estado actual |
| **Documentación** | |
| [`docs/D0.pdf`](docs/D0.pdf) | D0 corregido para el Día 2, cuatro páginas A4; original conservado fuera del repositorio. |
| [`docs/validacion.md`](docs/validacion.md) | Trazabilidad D0→requisitos, invariantes, correcciones (C-01 a C-08c) y registro de IA |
| [`docs/adr/ADR-001-integridad-de-afirmaciones.md`](docs/adr/ADR-001-integridad-de-afirmaciones.md) | ADR: dónde se hace cumplir INV-1 (PHP + MySQL, dos capas) |
| [`docs/adr/ADR-002-historial-versionado.md`](docs/adr/ADR-002-historial-versionado.md) | ADR: implementación del historial sin sobrescritura — INV-6 (patrón append-only) |
| [`docs/bitacora-dia3.md`](docs/bitacora-dia3.md) | Prompts, enmiendas, fuentes y resultados observados del Día 3 |

---

## Estado de la especificación del Día 2 (histórico)

| Entregable | Estado |
|-----------|--------|
| Repositorio público en GitHub | [2411110127-lab/preverix-equipo-horizonte](https://github.com/2411110127-lab/preverix-equipo-horizonte); publicado; primera subida verificada por coincidencia de commit local y remoto. |
| Cuatro archivos de steering | ✅ Completos |
| `requirements.md` v1.1 (R-01 a R-17) | ✅ Aprobado en la etapa del Día 2 |
| `design.md` v1.3 (fixtures etiquetados, versionado, cardinalidades) | ✅ Contenido revisado y publicado |
| `tasks.md` | ✅ Contenido revisado y publicado en la etapa del Día 2 |
| `docs/D0.pdf` | Presente, corregido y revisado visualmente: cuatro páginas A4, 11 puntos. |
| `docs/validacion.md` | ✅ Contenido verificado (bloques A–D, C-01 a C-08c, Prompt 1 íntegro confirmado por el estudiante) |
| `docs/adr/ADR-001-integridad-de-afirmaciones.md` | ✅ Contenido verificado |
| `docs/adr/ADR-002-historial-versionado.md` | ✅ Contenido verificado (actualizado con `version_esperada` e índice UNIQUE) |
| Sin claves de API en el repositorio | ✅ `.env` en `.gitignore` |
| Prompt 1 (apertura de sesión) en validacion.md bloque D | Texto completo incorporado, confirmado por el estudiante. |

## Día 3 — P1, P2, P3 y P4

P1 permite crear el expediente inicial cuando aún no existe y editar el único expediente de la organización. La base de video `preverix_video_dia3` parte de `schema.sql` y `seed.sql`, ya contiene el expediente del seed y abre P1 en modo edición. P2 Directorio, P3 Detalle y P4 Registrar/corregir están disponibles desde un único servidor y una única base. Las pruebas de escritura anteriores se conservaron en `preverix_aceptacion_dia3_p4`; no se mezclan con la base limpia de video.

### Instalación local

Entorno comprobado: XAMPP en `C:\xampp`, PHP 8.0.30, MariaDB 10.4.32 y extensión `pdo_mysql`. El servidor PHP integrado atiende solo en `127.0.0.1:8001`; MariaDB atiende en `127.0.0.1:3306`; el nombre de base para P1–P4 es `preverix_video_dia3`. Todas las pantallas usan la conexión PDO común de `app/config.php`; la variable `PREVERIX_DB_NAME` selecciona la base sin cambiar credenciales. `app/config.php` está ignorado por Git y no está versionado. No copies credenciales a este README ni al repositorio.

1. Inicia MariaDB desde XAMPP. Si falta `app/config.php`, copia `app/config.example.php` con `Copy-Item app\config.example.php app\config.php` y completa allí host, puerto, base, usuario y contraseña locales. No muestres ni guardes la contraseña en el README, comandos ni archivos de prueba.
2. Solo si `preverix_video_dia3` no existe, abre el cliente MariaDB desde la raíz del repositorio:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe --host=127.0.0.1 --port=3306 --user=USUARIO_LOCAL --password
   ```

   El cliente pedirá la contraseña sin incluirla en el comando. En el prompt SQL comprueba el nombre y crea/importa únicamente si `SHOW DATABASES LIKE 'preverix_video_dia3';` no devuelve filas:

   ```sql
   CREATE DATABASE preverix_video_dia3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE preverix_video_dia3;
   SOURCE database/schema.sql;
   SOURCE database/seed.sql;
   ```

   Si la base ya existe, no ejecutes estos comandos ni reimportes el seed. La base de video actual ya fue importada y verificada; el seed no se sobrescribe.
3. Desde la raíz del repositorio inicia el servidor local, en la misma PowerShell:

   ```powershell
   $env:PREVERIX_DB_NAME='preverix_video_dia3'
   C:\xampp\php\php.exe -S 127.0.0.1:8001 -t app\public
   ```

4. Usa **http://127.0.0.1:8001/** como base única. Mantén el servidor ligado a `127.0.0.1`; no lo expongas a la red. P1–P4 apuntan a la misma base `preverix_video_dia3`:

   | Pantalla | URL |
   |---|---|
   | P1 — Ficha del expediente | `http://127.0.0.1:8001/ficha.php` |
   | P2 — Directorio | `http://127.0.0.1:8001/directorio.php` |
   | P3 — Detalle | `http://127.0.0.1:8001/detalle.php?tipo=cargo&id=4` |
   | P4 — Registrar/corregir | `http://127.0.0.1:8001/afirmacion.php` |

### Recorridos reproducibles

- **Edición:** en `preverix_video_dia3`, abre la ficha ya cargada, cambia oferta o notas, guarda y recarga para comprobar persistencia. El recorrido no duplica el expediente.
- **Alta inicial aislada de P1 (no es el servidor canónico P1–P4):** usa una base de aceptación nueva, con `schema.sql` solamente y una organización, sin filas en `expediente`. En el cliente MariaDB, crea una base nueva, importa el esquema e inserta la organización:

  ```sql
  CREATE DATABASE preverix_aceptacion_dia3_nueva CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  USE preverix_aceptacion_dia3_nueva;
  SOURCE database/schema.sql;
  INSERT INTO organizacion
      (razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial)
  VALUES
      ('Minera Las Bambas S.A.', NULL, 'minera las bambas', 'las bambas', 'www.lasbambas.com');
  ```

  En otra PowerShell, configura `$env:PREVERIX_DB_NAME='preverix_aceptacion_dia3_nueva'`, inicia otro servidor en `127.0.0.1:8002` con `C:\xampp\php\php.exe -S 127.0.0.1:8002 -t app\public` y abre `http://127.0.0.1:8002/ficha.php`. Al guardar, la pantalla pasa a edición. No uses `seed.sql` en esta base. No borres la base sin autorización explícita.

La aplicación no conecta Gemini, MCP ni n8n. La transición de hitos permanece bloqueada hasta que exista el flujo de evidencia y confirmación previsto por el diseño.

### P2 — Directorio

Abre **http://127.0.0.1:8001/directorio.php** desde la base de video. Los filtros de tipo, familia, nivel, estado de evidencia y vigencia se pueden combinar o limpiar con «Todos». Los filtros de estado y vigencia deben coincidir en una misma afirmación actual. En personas, familia/nivel describen solo un cargo vinculado; una persona cuyo vínculo tiene cargo NULL aparece cuando no se filtra por familia/nivel, con la indicación «Cargo no documentado».

La vista lista solo versiones actuales (`es_historico=0`); la vigencia «Histórico» es un estado factual distinto. Los registros DEMO mantienen la etiqueta «Simulado» aunque su fixture use «Confirmado por el cliente»; tal clasificación no convierte el fixture en un hecho real. MMG permanece como fuente corporativa del grupo y no se reclasifica como fuente propia de la subsidiaria.

### P3 — Detalle con evidencia

Abre P3 desde «Ver detalle» en una tarjeta del directorio. La URL directa del cargo de ejemplo es **http://127.0.0.1:8001/detalle.php?tipo=cargo&id=4**. Ejemplos adicionales del seed: cargo C07 (`id=7`, titular no documentado), persona DEMO-007 (`id=7`, cargo no documentado), vínculo DEMO-VINCULO-004 (`id=4`, historial v1/v2) y cargo C05 (`id=5`, sugerencia diferenciada).

La pantalla separa estado de evidencia, vigencia factual, versión, cita, fuente y fechas. Si la fecha del dato falta, muestra «Desconocida» sin copiar la fecha de consulta. La atestación del usuario se distingue de la cita; referencias simuladas se muestran como texto y no como enlaces. Tipos/IDs inválidos responden HTTP 400 y registros inexistentes HTTP 404. La vista se comprobó a 375 px sin desbordamiento horizontal y el enlace de retorno abre el directorio.

### P4 — Registrar o corregir afirmación

P4 está en **http://127.0.0.1:8001/afirmacion.php**, con el mismo servidor y la base de video `preverix_video_dia3`. Las pruebas de aceptación históricas siguen en `preverix_aceptacion_dia3_p4`, conservada y sin cambios; el servidor canónico ya no apunta a ella.

**Recorrido V1 (alta):** abre P4, selecciona un cargo DEMO y una fuente DEMO del expediente, escribe atributo/valor/cita, elige estado y vigencia, guarda y sigue la redirección al detalle. Recarga para comprobar persistencia; la raíz no se envía desde el navegador.

**Recorrido V4 (corrección):** abre **http://127.0.0.1:8001/detalle.php?tipo=vinculo&id=4**. En `DEMO-VINCULO-004`, pulsa «Corregir» en la v2 actual, revisa la versión indicada, cambia valor/cita y guarda. Al desplegar el historial, v1 y v2 deben conservar sus contenidos y quedar reemplazadas; v3 queda actual. El estado de vigencia aparece por separado. El recorrido es reproducible y no se declara grabado.

**Registros reproducibles V2–V5:** V2, cargo `id=4` / `DEMO-CARGO-004`, «Simulated Contracts Manager» (`en`) y «Gerencia Simulada de Contratos». V3, cargo `id=7` / `DEMO-CARGO-007` sin titular y persona `id=7` / `DEMO-007` con vínculo `id_cargo=NULL`. V4, vínculo `id=4` / `DEMO-VINCULO-004`, afirmaciones `id=25` v1 histórica e `id=26` v2 actual; desde el detalle corrige v2 para crear v3 sin sobrescribir las anteriores. V5, afirmación `id=4` sobre cargo DEMO-CARGO-001 con «Confirmado por el cliente» y afirmación `id=8` sobre cargo DEMO-CARGO-005 con «Sugerido por PREVERIX». Ambas mantienen «Simulado» y usan fuentes DEMO: los estados de fixture no acreditan hechos reales.

**V1 en phpMyAdmin — prueba negativa de fuente obligatoria:** selecciona `preverix_video_dia3`. En esta base limpia, organización y expediente son `id=1`; estado de evidencia `id=4` (`reportado_tercero`) y vigencia `id=2` (`vigencia_pendiente`). Ejecuta el conteo, luego SOLO el INSERT (debe fallar), y por último el conteo posterior:

```sql
SELECT COUNT(*) AS afirmaciones_antes FROM afirmacion;

INSERT INTO afirmacion
    (id_afirmacion_raiz, id_afirmacion_raiz_referencia, id_fuente,
     id_expediente, sujeto, tipo_sujeto, id_sujeto, atributo, valor,
     cita_literal, id_estado_evidencia, id_estado_vigencia, version,
     es_historico, id_celda)
VALUES
    (UNHEX('F1000000000000000000000000000001'), NULL, NULL,
     1, 'Minera Las Bambas S.A.', 'organizacion', 1,
     'prueba_v1_fuente_obligatoria',
     'Fixture de aceptación no insertada',
     'Cita sintética para probar NOT NULL de id_fuente',
     4, 2, 1, 0, NULL);

SELECT COUNT(*) AS afirmaciones_despues FROM afirmacion;
```

Resultado ya verificado por PDO contra MariaDB 10.4.32: `SQLSTATE 23000`, código `1048`, `Column 'id_fuente' cannot be null`; conteo `26` antes y `26` después. El INSERT tiene válidos los demás campos y el sujeto es la organización real; no activa la rama del trigger de personas simuladas. El SQL está listo para ejecutarse en phpMyAdmin; esta comprobación registrada se ejecutó por PDO, no desde la interfaz gráfica de phpMyAdmin. No desactives triggers ni restricciones.

## Entrega

Repositorio: https://github.com/2411110127-lab/preverix-equipo-horizonte

Está implementada la infraestructura local necesaria y P1–P4. Las pruebas ejecutadas se registran en `docs/bitacora-dia3.md`. Las explicaciones personales del bloque B y las evidencias frente a cámara V1/V4/V2/V3/V5 siguen pendientes; no se declaran grabadas ni se marca terminado el Día 3.

Publicación en Padlet pendiente del estudiante. Título sugerido: **D3 · Equipo Horizonte · Base de evidencias PREVERIX**. Descripción: **ELOY FRANCESCO MATOS GUANDO — integrante único, responsable de todos los archivos.** La hora límite aplicable es la comunicada por la docente; no se alteran fechas de commits.


## Día 4 — Motor preparado, pruebas reales pendientes

Se publicó primero el núcleo Día 3 en el commit `1fb65fd`. El avance Día 4 incorpora [prompt v1](prompts/extractor_v1.md), [pantalla de extracción](app/public/extraer.php), [verificador](app/src/services/MotorVerifier.php), [API](app/src/services/MotorApi.php), [persistencia](app/src/services/MotorStore.php), [migración](database/migrations/004_motor.sql), [MCP](mcp/README.md), [pruebas](docs/pruebas-dia4.md) y [bitácora](docs/bitacora-dia4.md).

### Abrir esta instalación

Mantén MariaDB de XAMPP activo. Ejecuta `iniciar-dia4.cmd` desde esta carpeta. El motor está en **http://127.0.0.1:8004/extraer.php**; las cuatro pantallas previas funcionan también en ese puerto. La base Día 4 es `preverix_motor_dia4_v2`; las bases de video/aceptación Día 3 permanecen intactas.

No reimportes schema/seed sobre bases existentes. La primera base `preverix_motor_dia4` quedó parcial por una interrupción del servidor; se conserva y no es la base de la aplicación.

### Configurar API (pendiente)

El usuario informó que no dispone de clave. `.env` ya existe en esta instalación, ignorado por Git, con campos API vacíos. Ábrelo localmente y completa `GEMINI_API_KEY` sin enviarla al chat. Obtén la clave en [Google AI Studio](https://aistudio.google.com/app/apikey) y selecciona un modelo disponible en tu cuenta mediante `GEMINI_MODEL`. El valor inicial es configurable; su disponibilidad no se pudo comprobar sin clave.

No reemplaces todo `.env` en esta instalación: contiene la cuenta MCP generada. Para otra instalación copia [.env.example](.env.example), configura sus valores y crea una cuenta SELECT propia conforme al README de MCP. Jamás subas `.env` ni config.php.

Prueba primero con los textos simulados A/B/C. Registra cada fuente con su texto exacto, tipo del escenario y fecha del dato (B vacía); luego pulsa **Extraer, verificar y registrar**. Se consulta realmente la API, PHP decide y persiste aceptadas/descartes. No existe un botón que haga pasar fixtures por salidas reales.

Si Gemini agota cuota, Groq puede configurarse con `AI_PROVIDER=groq`, clave y modelo que soporte el mismo JSON Schema; registra la contingencia y prueba de nuevo. Se verificó Groq con openai/gpt-oss-120b y el prompt extractor_v2; Gemini rechazó generación con 403 por indisponibilidad del nivel gratuito en el proyecto. Nunca desactives TLS para resolver un error de certificado.

### Reproducir una instalación nueva

1. Configura `app/config.php` local desde su ejemplo con acceso a una base existente del Día 3 para poder crear una nueva base. No publiques credenciales.
2. Ejecuta `C:\xampp\php\php.exe tests/setup_dia4.php` solo si `preverix_motor_dia4_v2` NO existe. El script crea la base, importa schema, seed y migración; crea una cuenta nueva de SELECT. Si una base o usuario ya existe, aborta; no borra ni cambia claves.
3. Configura API en `.env` y abre el servidor local. Para una instalación con otro nombre de base, usa el argumento permitido del script y adapta el lanzador/configuración local.
4. Instala MCP y configura VS Code siguiendo [mcp/README.md](mcp/README.md).

### Estado real de aceptación

Las pruebas deterministas con respuestas sintéticas y las llamadas MCP por protocolo pasaron. Adicionalmente, E1–E4 se verificaron con llamadas reales a Groq en una base aislada: A 5 altas, B 4, C 5 y repetición de A 0 altas/5 duplicadas. Faltan las evidencias visuales. E5 tiene consulta por SDK e INSERT denegado 1142; falta mostrar ambas herramientas desde chat de VS Code. Faltan también revisión/redacción propia del prompt por el estudiante y video de máximo **cuatro minutos** con E1–E5. No se declara terminado el Día 4 ni realizada una publicación en Padlet.


## Día 5 — Ruta B, agentes y orquestación

Código del auditor determinista, mapa de nueve celdas, cuatro herramientas MCP de lectura, validador/importador del plan R01, aceptación con CSRF, reporte imprimible y flujo manual n8n de cinco nodos. Los resultados y evidencias de esta instalación se mantienen locales por decisión del usuario; no se publican datos de la base ni transcripciones.

### Preparación

1. Usa la base del Día 4 y aplica database/migrations/005_agentes.sql. En la instalación local tests/setup_dia5.php aplica esa migración a la base indicada por MCP_DB_NAME y genera N8N_APP_TOKEN en .env, sin mostrarlo.
2. Arranca MariaDB y luego iniciar-dia5.cmd. No inicies otro servidor si 8004 ya está ocupado.
3. Para el ensayo A2 crea una base nueva una sola vez: `php tests/setup_dia4.php preverix_test_dia4_d5_a2`. Nunca reimportes sobre una base existente. ensayo_a2.php usa transacciones revertidas y etiquetas de simulación.
4. Reinicia PREVERIX en MCP: List Servers de VS Code para cargar buscar_cargos, ver_afirmaciones, ver_vacios y ver_expediente. Usa prompts/estratega_v4.md: incorpora la propuesta de redacción aprobada por el estudiante y conserva la autoría asistida y los controles técnicos.

### Recorrido

Abre [auditor/mapa](http://127.0.0.1:8004/mapa.php), [ensayo A2](http://127.0.0.1:8004/ensayo_a2.php), [estratega](http://127.0.0.1:8004/estratega.php), [importar plan](http://127.0.0.1:8004/plan.php), [reporte](http://127.0.0.1:8004/reporte.php) e [informes](http://127.0.0.1:8004/informes.php).

El agente consulta y propone; la persona revisa y acepta; PHP valida y escribe acciones pendientes. No se infiere autoridad de compra ni se declara recibida una RFQ. La auditoría real excluye DEMO como cobertura; el ensayo muestra cambios hipotéticos sin afirmar hechos reales. El reporte se imprime desde el navegador en A4.

### n8n local

Instala `npm install --prefix .tools/n8n n8n@2.50.8 --no-audit --no-fund`. El lanzador `python n8n/iniciar_n8n.py start` usa .tools/n8n-user como carpeta local, conserva .env fuera de Git e inicia solo en 127.0.0.1. En esta instalación se copió allí la base de la semana 12, conservando la original; en otra instalación prepara tu cuenta local.

Importa con `python n8n/iniciar_n8n.py import:workflow --input=n8n/flujo_auditoria.json`. Flujo inactivo de cinco nodos: disparador manual, auditor HTTP, IF, resumen Groq mediante gateway PHP y persistencia HTTP. Solo salen familias, niveles, estados y conteos; no nombres ni fuentes. No hay correos, mensajes, horarios activados ni túneles. El token se resuelve por variable de entorno; el flujo exportado no lleva credenciales.

### Verificación y artefactos locales

- `php tests/day5_acceptance.php`: estados y validación del plan; genera un fixture sintético local.
- `php tests/plan_example.php`: aceptación e idempotencia únicamente en base aislada.
- `mcp/.venv/Scripts/python.exe tests/http_day5.py`: HTTP, CSRF, límites, escape y paridad PHP/MCP.
- `mcp/.venv/Scripts/python.exe tests/mcp_acceptance.py`: cuatro herramientas y cuenta SELECT, INSERT denegado.
- `integration/agent_live.py`: prueba real Groq + MCP solo con autorización para enviar el contexto de la base; no equivale al chat de VS Code. Sus resultados se guardan localmente y están ignorados por Git.
- `tests/export_dia5.php`: snapshot local de tablas del proyecto; nunca incluye cuentas MySQL. El SQL se mantiene fuera del repositorio y solo se importa en una base nueva.

El PDF, bitácora, pruebas del día, transcripciones y metadatos de aceptación están excluidos de Git a petición del usuario. El contrato técnico HTTP sí está en docs/api-dia5.md. La revisión propia del prompt, la demostración en VS Code y el video continuo de máximo cuatro minutos no se sustituyen por las pruebas automáticas.


## Día 6 — Calidad y cierre

Pruebas deterministas: `powershell -ExecutionPolicy Bypass -File tools/instalar-phpunit.ps1` descarga PHPUnit 9.6.38 y verifica su hash contra el SBOM oficial; luego `probar-dia6.cmd` ejecuta VerificadorTest, AuditorTest y PlanR01Test. La suite tiene 22 pruebas; no necesita base ni API. La política Bypass se limita a ese proceso, no cambia la configuración del equipo.

Entorno DEMO independiente: crear una base nueva con `php tests/setup_dia4.php preverix_test_dia4_d6`, luego `php tests/setup_dia6.php`; iniciar `python iniciar-dia6.py`. Mantiene las bases previas. Los usuarios propios tienen permisos mínimos y sus claves solo están en .tools. El modo público protege POST con credencial de operador y CSRF; API requiere bearer. No se publica la configuración ni se utiliza root en la aplicación desplegada.

Ataques: tests/ataques contiene ATQ-1 y ATQ-2 literales de la guía y tres propuestas asistidas identificadas. `php integration/attack_live.php N` realiza una llamada real a la API con ese texto DEMO. Los resultados están en una carpeta local ignorada; no se presentan como pruebas sin IA. Seguridad: tests/security_http_day6.py, tests/error_probe_day6.py, tests/constraints_day6.php y tests/scan_git_secrets.py. Ejecutar solo en el entorno aislado preparado.

Documentos técnicos: docs/seguridad.md, docs/gobernanza.md, docs/despliegue.md, docs/acta-aceptacion.md y docs/bitacora-dia6.md. Gobernanza y reflexión se identifican como propuestas asistidas: no se declara redacción inicial sin IA. El acta conserva parciales donde falta evidencia completa.

Ngrok está pendiente de cuenta/token del usuario. Una vez configurado NGROK_AUTHTOKEN en .env, `python iniciar-ngrok.py` expondrá solo 8006. No se declara una URL pública, F4 ni release v1.0 hasta su comprobación. MCP y n8n pueden permanecer locales. El túnel debe detenerse tras la demostración.

Antes del video, autentica las escrituras con el operador de la DEMO. Sus credenciales están solo en .tools/day6/config.json: no muestres ese archivo ni publiques sus valores. F4 permite consultar sin sesión; los POST de F5 requieren operador.
