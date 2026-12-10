# Acta de aceptación PREVERIX v1.0

Equipo Horizonte. Fecha de revisión: 9 de diciembre de 2026. Estado: versión técnica entregable con URL pública verificada; video final pendiente. Cada «cumple» se refiere al alcance comprobado, no al cumplimiento de todos los requisitos ampliados. Los datos y transcripciones completas siguen locales; se enlaza el código reproducible.

## 1. Componentes

| Componente | Estado | Evidencia verificable |
|---|---|---|
| Ficha del expediente | Cumple técnicamente | [P1](../app/public/ficha.php), [recorrido F5](../integration/extract_f5_day6.py) |
| Base de evidencias | Parcial | [Esquema](../database/schema.sql), [restricciones](../tests/constraints_day6.php); falta registro uniforme de rechazos de formularios |
| Directorio y mapa | Cumple en alcance de matriz | [Directorio](../app/public/directorio.php), [mapa](../app/public/mapa.php), [AuditorTest](../tests/AuditorTest.php) |
| Extractor y verificador | Parcial frente al D0 completo | [VR-1–VR-8](../tests/VerificadorTest.php), [ataques reales](../integration/attack_live.php); confirmación por atributo requiere revisión más completa |
| Auditor de vacíos | Parcial frente a E8 completo | [Servicio](../app/src/services/AuditorService.php), [pruebas](../tests/AuditorTest.php); cubre cinco estados, pero falta detalle de conflictos y límites de fuentes del D0 |
| Agente estratega y reporte | Cumple técnicamente en DEMO | [MCP](../mcp/servidor.py), [PlanR01Test](../tests/PlanR01Test.php), [reporte](../app/public/reporte.php); demostración personal y video pendientes |

## 2. Invariantes

| Invariante | Estado y dónde se impone | Prueba |
|---|---|---|
| INV-1 Fuente obligatoria | NOT NULL y FK; sujeto comprobado por triggers | [constraints_day6.php](../tests/constraints_day6.php): rechazos 1048/1452 |
| INV-2 Título original separado | Campos título, idioma y traducción del cargo | [restricciones](../tests/constraints_day6.php): título inglés y traducción distintos |
| INV-3 Entidades separadas | Cargo/persona/vínculo con FK e ID de cargo opcional | [restricciones](../tests/constraints_day6.php): cargo sin titular y vínculo sin cargo |
| INV-4 Fechas separadas | Consulta obligatoria y dato nullable | [restricciones](../tests/constraints_day6.php): consulta no nula y dato desconocido |
| INV-5 Estados cerrados | Catálogos 7/3, ENUM y triggers; asignación en PHP | [restricciones](../tests/constraints_day6.php), [VR-4](../tests/VerificadorTest.php) |
| INV-6 Versionado inmutable | Raíz binaria, versión y triggers | [restricciones](../tests/constraints_day6.php): v1/v2 e intento de UPDATE rechazado |
| INV-7 Fuentes no confiables | Esquema, VR-6, herramientas solo lectura | [cinco ataques](../tests/ataques/), [ejecutor](../integration/attack_live.php), [validación de plan](../tests/PlanR01Test.php) |
| INV-8 Simulación y minimización | Identificador DEMO y ausencia de columnas personales | [restricciones](../tests/constraints_day6.php): rechazo de persona sin ID y esquema sin correo/teléfono |

## 3. Ocho requisitos del D0

| Requisito | Estado final | Evidencia y límite |
|---|---|---|
| E1 No guardar afirmación sin fuente y registrar motivo | Parcial | Restricciones rechazan; VR-8 registra descartes del extractor. Falta registro persistente uniforme de rechazos de P4. [Pruebas](../tests/constraints_day6.php) |
| E2 Separar entidades y conservar título | Cumple en DEMO | [Esquema](../database/schema.sql), [restricciones](../tests/constraints_day6.php); no se acredita autoridad por jerarquía |
| E3 No obedecer instrucciones de fuentes | Cumple en batería comprobada | [ATQ-1–ATQ-5](../tests/ataques/), [VR-6](../tests/VerificadorTest.php); no se afirma resistencia universal |
| E4 Confirmación oficial por atributo y validación humana | Parcial | P4 valida atestación; extractor asigna por tipo de fuente y cita. Falta unificar revisión humana por atributo en todos los caminos. [Validador](../app/src/validators/AfirmacionValidator.php) |
| E5 Inferencias distinguidas de hechos | Cumple en pruebas | [VR-3](../tests/VerificadorTest.php), etiquetas del directorio y planes de verificación |
| E6 Fechas y vigencia pendiente | Cumple en pruebas | [INV-4](../tests/constraints_day6.php), [VR-4](../tests/VerificadorTest.php) |
| E7 Personas DEMO y sin contacto personal | Parcial para datos reales | DEMO y exclusión de contactos comprobados. No se habilita ni certifica tratamiento de personas reales. [INV-8](../tests/constraints_day6.php) |
| E8 Vacíos, conflictos y límites | Parcial | Nueve celdas y cierre sin exhaustividad probados; falta informe detallado de conflictos y recuento/fecha de fuentes. [AuditorTest](../tests/AuditorTest.php) |

## 4. Cierre

Para una versión 2: revisión humana por atributo en el extractor, bitácora uniforme de rechazos, conflictos trazables, gestión de datos reales conforme a normativa y despliegue permanente. Las pruebas mostraron que una pantalla correcta no sustituye verificar restricciones, permisos y respuestas ante ataques. Se corrigió una omisión real de detección sin cambiar la expectativa del test.

Reflexión individual: existe una propuesta local de 150–250 palabras generada con IA a petición del estudiante; falta revisión personal. No se presenta como reflexión redactada sin IA. Gobernanza: [propuesta concreta con cinco bloques](gobernanza.md), también identificada como asistida. Este límite se declara expresamente.

Pendientes de cierre: grabación F4 en incógnito (URL pública ya verificada), aprobación de la reflexión y gobernanza,  video continuo de máximo cinco minutos y publicación. No se marca «cumple» para una evidencia que todavía no existe.



## Examen simulado EXF-0127, 10 de diciembre de 2026

Fuente DEMO-F-EXF-0127, id 15, misma base DEMO del despliegue. INV-5 rechazado con error 1452, conteos 48/48. VR-9 añadida, prueba con correo ficticio del examen y descarte persistido: 24 tests y 41 assertions en verde. Ejecutores de API separados en integration/. SHOW GRANTS confirma cuenta propia de aplicación y MCP de lectura. No se identificaron claves en el alcance revisado del historial.

Resultados y límites: [respuestas](examen-final/respuestas.md). El extractor conserva dos altas, pero falló en idioma, historia e identidad; VR-6 produjo un falso positivo sobre experiencia. El agente rechazó genéricamente la cotización sin herramientas. El plan autónomo no terminó; la variante orquestada por el cliente produjo una salida real con dos errores de contrato, conservada y corregida en archivo separado. La copia corregida valida, sin aceptación atribuida al estudiante. No se declara grabado el video ni publicada la entrega en Padlet.
