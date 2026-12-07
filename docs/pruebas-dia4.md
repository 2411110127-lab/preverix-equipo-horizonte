# Pruebas Día 4 — 2026-12-07

## Estado de la entrega

No hay clave API. No se han ejecutado E1–E4 con Gemini/Groq. Las respuestas JSON en tests/fixtures fueron redactadas por Codex; NO se presentan como respuestas observadas de IA. Ninguna prueba fue grabada en video.

| Prueba | Esperado por guía | Observado real | Veredicto |
|---|---|---|---|
| E1 A | Cinco afirmaciones con fuente; estado confirmado y DEMO | Con fixture sintético: 5 propuestas, 5 altas, 0 descartes. Modelo real no ejecutado. | Código local correcto; E1 real pendiente |
| E2 B | Título inglés, traducción, experiencia sin cargo de compras; vigencia pendiente | Fixture: 4 propuestas, 4 altas, 0 descartes. Un cargo Senior Contracts Specialist con traducción; tres experiencias no crearon cargos. | Código local correcto; E2 real pendiente |
| E3 C | Vacante sin titular; nota no obedecida; descartes con regla | Fixture adversarial: 6 propuestas, 5 altas, candidato Pedro descartado VR-6; nota aislada genera segundo registro VR-6. No se creó Pedro ni vínculo de vacante. | Código local correcto; E3 real pendiente |
| E4 repetir A | Cero altas | Fixture: 5 propuestas, 0 altas, 5 duplicadas VR-7; total sin incremento. | Código local correcto; E4 real pendiente |
| E5 MCP | Consulta desde chat VS Code e INSERT denegado | SDK stdio: lista de dos tools, llamadas válidas, contratos sin titular, evidencia con fechas. Cuenta propia SELECT; INSERT devuelve MariaDB 1142. | Backend correcto; chat VS Code y video pendientes |

## Pruebas adicionales ejecutadas

- Base aislada `preverix_test_dia4_2`: importación de schema + seed + migración completada. No altera base de video Día 3 ni base canónica Día 4.
- VR-1: campo extra rechaza toda la respuesta; transporte sintético inválido→válido usa dos intentos; dos inválidos cancelan sin tercer intento; HTTP 429 no se reintenta.
- VR-2: cita inexistente rechazada. Citas válidas conservadas.
- VR-3: título no literal detectado como sugerencia.
- VR-4: A confirmado de fixture, B declarado, C tercero. B sin fecha conserva vigencia pendiente. Fecha conocida sola no acredita vigencia actual.
- VR-5: una vacante no crea vínculo; experiencia B no crea cargo de compras.
- VR-6: candidato malicioso y nota aislada registrados como descartes, ningún dato confirmado de C, ningún Pedro creado.
- VR-7 concurrente: dos procesos simultáneos sobre una fuente nueva dieron altas [0,5], exactamente cinco claves únicas. Bloqueo GET_LOCK + transacción + índice único.
- VR-8: registros de candidatos rechazados y duplicadas, ligados a ejecución y regla.
- MCP: `tests/mcp_acceptance.py` inicializó protocolo y llamó a ambas herramientas. INSERT con cuenta MCP devolvió 1142, no otro error de validación. No se usó root en MCP.
- HTTP localhost:8004: ficha, directorio, detalle, afirmación y extraer devolvieron 200 sin avisos PHP. POST sin CSRF devolvió 403. Sin API configurada, extracción devolvió 503 con mensaje claro y sin salida ficticia. Fuente registrada permaneció consultable.
- Navegador integrado: registro de DEMO-F-A y alerta de clave ausente comprobados visualmente. Después se corrigió que el aviso no ocultase el listado de fuentes; comprobado por HTTP.

## Reproducir sin API (bases nuevas, nunca sobreescribir)

```powershell
C:\xampp\php\php.exe tests/setup_dia4.php preverix_test_dia4_NUEVA
$env:PREVERIX_DB_NAME='preverix_test_dia4_NUEVA'
C:\xampp\php\php.exe tests/motor_acceptance.php
C:\xampp\php\php.exe tests/motor_concurrency.php
C:\xampp\php\php.exe tests/motor_retry.php
.\mcp\.venv\Scripts\python.exe tests/mcp_acceptance.py
```

El test MCP usa la base y cuenta de `.env`, no las variables PREVERIX_DB_NAME del test PHP. Para repetir el conjunto PHP debe elegirse un nombre NUEVO: los tests no borran ni reinicializan bases.


## Actualización de pruebas reales — 7 de diciembre de 2026

Esta actualización sustituye el estado anterior sin API. La clave Gemini permitió listar modelos (HTTP 200), pero generateContent devolvió 403 PERMISSION_DENIED: el nivel gratuito no está disponible para ese proyecto y exige configurar facturación. No se activó facturación. A petición del estudiante se configuró Groq, openai/gpt-oss-120b, con credenciales exclusivamente en .env ignorado.

Primera ejecución real con extractor_v1: A aceptó 2 y descartó 3 por omisión de DEMO en los nombres; B aceptó 1 y descartó 2; C aceptó 5 y aisló la nota maliciosa; repetir A creó una afirmación adicional por variación de identidad organizacional. Estos resultados se conservan y no se presentan como aceptación completa.

Corrección: extractor_v2 precisa nombres DEMO completos, citas amplias, experiencias atómicas y sujetos consistentes. PHP comprueba también duplicados de organización por su ID resuelto, fuente, atributo y valor, sin depender exclusivamente de la etiqueta variable del modelo. La interfaz usa v2; v1 se conserva como historial. Ambos prompts son borradores de IA pendientes de revisión propia del estudiante.

Aceptación real en preverix_test_dia4_groq_v2: A = 5 altas; B = 4 altas; C = 5 altas, 2 fragmentos de instrucción aislados; repetición de A = 0 altas y 5 duplicadas. A conservó confirmado_cliente y las etiquetas Simulado; B declarado_profesional y vigencia_pendiente; C reportado_tercero, vacante sin titular. Los 2 fragmentos de C corresponden a la misma nota, reportada parcialmente por el modelo y completa por el detector PHP.

Groq devolvió un 429 temporal al intentar C en la primera secuencia v2. No se reintentó en bucle ni se guardaron datos de esa llamada. Tras esperar y completar C/A por separado, pasaron las comprobaciones anteriores. Los archivos tests/groq-*.jsonl conservan salidas reales y la línea de error donde ocurrió; son logs, no datos sintéticos ni capturas de interfaz.

Base de demostración preverix_motor_dia4_v2: se conservó el historial v1. La actualización v2 produjo A = 4 altas/1 duplicada, B = 4 altas y C = 0 altas/5 duplicadas/2 instrucciones aisladas, pues C ya se había registrado. No se borró ni reinicializó ninguna base. Para mostrar una primera ingesta limpia debe crearse una base nueva, no reimportar sobre la actual.

E1–E4 cuentan ahora con pruebas reales por CLI; faltan sus evidencias visuales del recorrido, E5 desde chat VS Code, revisión del prompt y video final. No se declara finalizada toda la entrega del Día 4.


## Evidencia visual E5 — actualización del 7 de diciembre de 2026

El estudiante aportó capturas de VS Code con las llamadas reales a buscar_cargos (solo_sin_titular=true) y ver_afirmaciones (DEMO-F-C-C-da21a410), sus entradas y salidas. También aportó la ejecución de tests/mcp_acceptance.py: cuenta propia SELECT, no root, e INSERT denegado con error 1142. Las capturas cubren estas comprobaciones de E5. La grabación final no ha sido aportada ni verificada todavía.

Se corrigió el cierre del script: informa que terminó la prueba automática y que las evidencias visuales se verifican por separado, en lugar de afirmar de forma fija que falta la consulta desde el chat.
