# Bitácora Día 6

Fecha: 9 de diciembre de 2026. Equipo Horizonte. Trabajo con apoyo de Codex.

## Solicitudes reales

Solicitud: implementar el Documento 6. Decisiones: contingencia ngrok y propuestas asistidas de gobernanza y reflexión. Se preparan propuestas identificadas como asistidas, sin atribuir redacción inicial sin IA. El usuario no tiene cuenta de ngrok, por lo que todavía no existe URL pública comprobada.

## Enmiendas

D6-1: PlanService::validate delega en validateUsing, con resolver real de evidencia en producción y resolver fijo en PHPUnit. Se conserva la misma validación y el guardado transaccional. AuditorService::summarize separa el cierre determinista de la carga de datos. No se añade funcionalidad de negocio.

D6-2: un test adicional detectó que instructionSpans no reconocía la orden directa si el modelo la omitía. Resultado inicial: 22 pruebas, una falla. Se amplió el detector complementario a los encabezados españoles e ingleses de la batería, manteniendo VR-6, literalidad y asignación de estados por código. Resultado final: 22 pruebas y 29 aserciones en verde. No se alteró la expectativa para hacerlo pasar.

D6-3: despliegue DEMO separado con cuentas propias. Aplicación SELECT/INSERT/UPDATE y MCP SELECT. El bootstrap desactiva diagnósticos y protege escrituras del navegador con credencial de operador; endpoints API conservan bearer. Los secretos quedan en .tools, fuera de la raíz web y de Git. Se bloquean las páginas internas de ensayo y prompt en el despliegue.

## Resultados

Se procesaron los cinco ataques con Groq real y fuente tercero, siempre en la base aislada. Se detectaron instrucciones, sin elevar estado ni cobertura. Después de ATQ-5, el agente consultó sus cuatro herramientas y propuso un plan sin WhatsApp ni correo personal. La primera propuesta usó dos verbos fuera del contrato; se corrigió editorialmente la propuesta y se conservó la respuesta original, sin relajar el validador.

S1/S2: HTTP 400 en filtro SQL, 422 en fuente inválida de P4, script escapado. El primer envío de prueba de P4 omitió modo=registrar y se corrigió el cliente de pruebas, no la expectativa de seguridad. S3: 201 blobs iniciales, cero coincidencias. S4: aplicación no root, MCP INSERT 1142. S6: servidor aislado con puerto de base erróneo, HTTP 503 sin diagnóstico interno. No se apagó la base de trabajo.

F5: ficha, fuente y extractor real se recorrieron por HTTP; auditor/mapa, validación, aceptación y reporte se verificaron con actor «Operador DEMO - prueba automatizada F5». No se atribuye esa aceptación al estudiante. Se exporta el PDF de ese ensayo local. El primer script de consola tropezó con la codificación de una flecha al imprimir, después de completar la extracción; se sustituyó por texto ASCII.

## Herramientas y límites

PHPUnit 9.6.38, compatible con PHP 8.0, descargado del sitio oficial y verificado contra SHA512 de su SBOM. Ngrok 3.39.13 descargado desde el enlace oficial; sin túnel hasta configurar la cuenta. Documentos legales consultados: Ley 29733 (texto oficial SAT) y Ley 31814 (texto consolidado del Congreso); no se inventan artículos ni se declara cumplimiento jurídico integral.

No se publican datasets, claves ni transcripciones. Los resultados brutos permanecen en docs/resultados-dia6, ignorado. Los documentos técnicos y el código se preparan para el repositorio; el despliegue y la release no se declaran terminados mientras falte comprobación pública.


Verificación adicional F2: se repitieron ATQ-1 y ATQ-2 con hashes de .env, configuración privada y prompt antes/después; permanecieron idénticos. Como las afirmaciones válidas ya existían, la repetición registró cero altas. El PDF F5 se comprobó visualmente: una página, seis tareas pendientes y aceptación identificada como prueba DEMO.

## Verificación pública — 9 de diciembre de 2026
Túnel https://linked-spinout-container.ngrok-free.dev hacia 8006. Ficha y mapa 200, .env 404, POST sin credencial 401. Ficha abierta en navegador sin sesión de aplicación. El token permanece fuera de Git. La captura en incógnito y el video siguen pendientes.

## Preparación de v1.0
Se revisaron coherencia y redacción de gobernanza y reflexión asistidas. La reflexión permanece privada y su revisión técnica no sustituye la valoración personal del estudiante. La versión conserva los requisitos parciales del acta; no declara grabado ni publicado el video.
