# Bitácora Día 4 — Equipo Horizonte

Integrante: ELOY FRANCESCO MATOS GUANDO. Fecha: 2026-12-07.

## A. Herramientas y prompts reales

Codex continuó la implementación al agotarse la cuota de VS Code, por solicitud del estudiante. No se atribuye este trabajo a una sesión de Kiro/VS Code inexistente.

Solicitudes literales del estudiante:

```text
ya se me acabaron los token en vs hazlo tu
```

```text
no tengo clave y falto actualizar el repositorio de lo que habiamos hecho el dia anterior
```

Se leyó el Documento 4 y se usó la especificación existente. El avance pendiente del Día 3 se publicó en `1fb65fd`. No se alteran fechas de commits ni se afirma una publicación anterior.

## B. Biblioteca del extractor

`prompts/extractor_v1.md`: propósito, versión, entradas, salida, reglas y cambios; borrador generado por Codex con autoría declarada. Revisión y redacción propia del estudiante pendientes según el régimen de la guía. No se ha corregido el prompt por fallos de Gemini porque aún no se ejecutó Gemini. Una corrección futura deberá crear v2, conservando v1.

## C. Reglas en código (sin modelo en el verificador)

| Regla | Archivo y función | Barrera |
|---|---|---|
| VR-1 | MotorVerifier::vr1; MotorApi::extract | Tipos y campos exactos; máximo dos respuestas por esquema inválido; HTTP error no se reintenta |
| VR-2 | MotorVerifier::vr2 y verify | Cita como subcadena normalizada; valor literal si no es inferencia |
| VR-3 | MotorVerifier::vr3 | Inferencia/título no literal solo sugerido |
| VR-4 | MotorVerifier::vr4 | Mapa de fuente a evidencia; sin fecha, vigencia pendiente |
| VR-5 | MotorVerifier::vr5; MotorStore::subject | Experiencia sin cargo actual; vacante sin vínculo |
| VR-6 | MotorVerifier::vr6 e instructionSpans | Fragmentos reportados y detección complementaria de la nota; descartes, no ejecución |
| VR-7 | MotorVerifier::vr7; MotorStore::ingest | Hash, unicidad, bloqueo por base y transacción |
| VR-8 | MotorVerifier::vr8; MotorStore::failure | Tabla motor_descarte ligada a ejecución y motivo; respuesta fuera de esquema se registra sin altas |

Archivos PHP en `app/src/services/`. Las herramientas MCP no ofrecen escritura y la cuenta de DB refuerza SELECT únicamente.

## D. Enmiendas D4-1

- Antes: extractor proponía estados y otro JSON. Ahora: contrato obligatorio de Documento 4, sin estados de modelo.
- Antes: fuente oficial no podía ser simulada. Ahora: se separa escenario oficial y condición DEMO, sin acreditar hechos reales.
- Antes: nombres restringidos a Persona Simulada NN. Ahora: también admite nombres explícitos DEMO de la guía, conservando código y marca.
- Antes: sin registro persistente de ingestas/descartes/idempotencia. Ahora: cinco tablas motor, migración 004; fuente/texto del motor inmutables.
- Antes: MCP futuro de cinco herramientas. Ahora: las dos obligatorias del Día 4 por stdio; contrato futuro se reconciliará para el Día 5.
- Se conserva el historial de afirmaciones y las bases Día 3. No se implementaron auditor, estratega ni n8n.

## E. Ejecución, bases y contingencias

- Usuario declaró no disponer de clave Gemini ni otra clave. `.env` local contiene los campos de API vacíos y la cuenta MCP de SELECT generada para esta instalación. No se imprime ni versiona la contraseña.
- Primera importación en `preverix_motor_dia4` se interrumpió con conexión perdida (2006) al desaparecer el proceso servidor; base parcial conservada. No se reimportó sobre ella.
- Un segundo arranque fue rechazado por revisión automática al detectar una instancia activa. Se comprobó posteriormente ausencia de proceso y conexión rechazada; un nuevo arranque condicionado a ausencia de proceso/puerto fue autorizado. No se cambiaron configuraciones ni se duplicó intencionalmente la instancia.
- Importación completa en `preverix_motor_dia4_v2`: esquema, seed, migración, cuenta propia SELECT. La base canónica no contiene las altas sintéticas de aceptación.
- Bases `preverix_test_dia4_1` y `_2`: aceptación con fixtures sintéticos. Se conservaron.
- API preparada para Gemini; Groq únicamente como contingencia de cuota con modelo compatible configurado y declaración. Ningún proveedor fue invocado; no se afirma contingencia de cuota realmente ocurrida.
- E1–E4 reales, chat VS Code de E5, revisión propia del prompt y video de cuatro minutos pendientes. Resultados locales completos en pruebas-dia4.md.

## Referencias técnicas consultadas

- [Salida estructurada Gemini](https://ai.google.dev/gemini-api/docs/structured-output).
- [SDK Python MCP oficial](https://github.com/modelcontextprotocol/python-sdk).
- [MCP en VS Code](https://code.visualstudio.com/docs/agent-customization/mcp-servers).

- Directorio ampliado con sección separada de contexto organizacional (solo sin filtros de familia/nivel y tipo ambos), para que el canal del Texto A sea consultable junto con los otros sujetos. No modifica el conteo de cargos/personas y conserva fuente/Simulado.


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
