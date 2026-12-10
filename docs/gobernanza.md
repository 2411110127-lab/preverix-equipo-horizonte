# Ficha de gobernanza de PREVERIX

Texto elaborado y revisado con apoyo de IA a solicitud del estudiante. Describe los controles comprobados y los límites del proyecto; no constituye una redacción inicial sin IA. Versión del 9 de diciembre de 2026.

## A. Finalidad y usuarios

Uso PREVERIX para ordenar evidencias sobre una organización, identificar vacíos de investigación y preparar un plan para intentar recibir una primera solicitud de cotización. Lo utiliza el responsable comercial. El sistema apoya la investigación; no acredita autoridad por jerarquía, no garantiza ventas, no recibe una RFQ por el solo hecho de generar un plan y no contacta a personas.

## B. Datos personales

Las personas investigadas en esta demostración son ficticias y se identifican como DEMO. La tabla persona no guarda correo ni teléfono. El nombre del operador que acepta un plan es un metadato distinto: si se utiliza un nombre real, no debe confundirse con una persona comercial simulada ni publicarse innecesariamente.

Antes de utilizar personas reales tendría que definir finalidad y base legítima, informar al titular, obtener consentimiento cuando corresponda, limitar datos y destinatarios, proteger accesos y atender sus derechos. También revisaría los requisitos aplicables a transferencias y al banco de datos. Tomo como referencia los principios y derechos de la [Ley 29733, texto oficial consultado](https://www.sat.gob.pe/transparenciav2/Normas/descargar/LEY%20N%2029733.pdf). La prueba académica no demuestra cumplimiento integral para tratar datos reales.

## C. Uso responsable de IA

La IA propone afirmaciones, recomendaciones y resúmenes. PHP decide el esquema admitido, las citas, los estados, los duplicados, el auditor y la aceptación del JSON. La persona revisa el plan y autoriza su registro. MCP solo consulta; n8n no contacta a nadie. La separación permite revisar errores sin atribuir al modelo decisiones que corresponden al código o al usuario. Este criterio se relaciona con el enfoque seguro, ético y responsable de la [Ley 31814, artículo 1 y título preliminar consultados](https://leyes.congreso.gob.pe/Documentos/2021_2026/ADLP/Texto_Consolidado/31814-TXM.pdf); no constituye una certificación de cumplimiento.

## D. Riesgos y controles

| Riesgo | Probabilidad | Impacto | Control concreto |
|---|---|---|---|
| Alucinación | Alta | Alto | JSON cerrado, citas literales y estados asignados por código |
| Dato desactualizado | Media | Alto | Fecha del dato separada de consulta; vigencia pendiente cuando falta revisión |
| Inyección de instrucciones | Alta | Alto | Fuentes no confiables, VR-6, permisos de lectura y batería de cinco ataques |
| Sesgo hacia cargos con más presencia pública | Media | Alto | Matriz de nueve celdas y vacíos explícitos; no interpretar ausencia como inexistencia |
| Dependencia del proveedor de IA | Media | Alto | Tiempos límite, errores visibles y reglas deterministas que funcionan sin API; sin inventar una respuesta cuando falla |

## E. Límites conocidos

No hay búsqueda exhaustiva, verificación automática de actualidad ni garantía de contactos, RFQ o ventas. El modelo puede fallar y el detector no cubre toda inyección. La demostración depende de la computadora y del túnel. No existe un procedimiento completo de derechos del titular ni una evaluación integral para datos reales. Algunos requisitos del D0 permanecen parciales y se detallan en el acta. El responsable debe conocer y explicar estos límites durante la demostración.


## Control verificado en EXF-0127

VR-9 impide que un correo o celular presente en el valor o cita llegue a una afirmación del extractor. VR-8 registra el descarte. La fuente original y los descartes pueden conservar el texto de entrada: solo se admiten datos ficticios en esta demostración. No se afirma eliminación del texto bruto ni cumplimiento integral para datos reales. Las pruebas unitarias están separadas de los ejecutores con API.
