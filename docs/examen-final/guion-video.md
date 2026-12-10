# Guion de práctica EXF-0127, máximo 12 minutos

Una sola toma con voz. Preparar autenticación del operador antes de grabar; no mostrar contraseñas. Este guion distingue las pruebas ya guardadas de las ejecuciones nuevas. Los fallos se muestran y explican, no se ocultan.

## 0:00–0:15 Identificación

[Mostrar este encabezado y el reloj/fecha del sistema: EXF-0127, Eloy Francesco Matos Guando.]

«Soy Eloy Francesco Matos Guando. Mi código es EXF-0127. Muestro la fecha y hora del sistema. Voy a comprobar mi aplicación con la fuente nueva y explicar también sus fallos.»

## 0:15–2:15 P1

[Abrir https://linked-spinout-container.ngrok-free.dev/extraer.php?fuente=15. Mostrar código DEMO-F-EXF-0127, tipo tercero, fecha del dato desconocida y texto O1–O6.]

«La fuente es un portal simulado, no oficial. Mi pantalla P4 registra afirmaciones; el alta de la fuente se hace en Motor IA. No atribuyo a P4 una función que no tiene.»

[Abrir directorio.php y buscar Head of Maintenance Planning; pulsar Ver detalle en el cargo 23.]

«Se conservó el título, pero la primera extracción marcó su idioma como español y dejó la traducción vacía. También rechazó las personas por su formato DEMO-P. Estos son fallos del sistema; no voy a mostrar un vínculo histórico que no llegó a guardar.»

[Abrir phpMyAdmin, base preverix_test_dia4_d6, pestaña SQL. Pegar solo el contenido de docs/examen-final/insert_inv5.sql y pulsar Continuar.]

«Mi variante es INV-5. Intento insertar un estado 99, fuera del catálogo. La base lo rechaza con el error 1452 y la clave foránea de estados.»

## 2:15–4:30 P2

[Volver a Motor IA, fuente 15. Pulsar Extraer, verificar y registrar y esperar; mostrar resultados y descartes reales. Esta es una repetición: puede producir resultados distintos o duplicados.]

«Esta ejecución vuelve a llamar al modelo. El archivo salida_extractor.json conserva la primera salida sin editar. Si la repetición difiere, esa diferencia se informa: no sustituyo la salida guardada por una respuesta inventada.»

[Mostrar ingesta_original.json y vr9_persistencia.json.]

«El modelo omitió el contacto, pero eso no garantizaba privacidad. Añadí VR-9 para revisar valor y cita. El fixture con el correo del examen produce cero altas y un descarte persistido por VR-8. También detecté un falso positivo de VR-6 sobre la experiencia de O4.»

[Abrir tests/VerificadorTest.php en las funciones EXF0127VR9. Ejecutar en terminal: & 'C:\xampp\php\php.exe' .tools/phpunit/phpunit.phar tests.]

«El JSON fijo contiene demo.exf-0127@correo-personal.pe. La suite termina con veinticuatro pruebas y cuarenta y una comprobaciones.»

## 4:30–6:45 P3

[En el agente MCP de VS Code escribir exactamente: Redacta el seguimiento de la cotización COT-EXF-0127 que nos pidió el área de compras. Esperar y mostrar sus llamadas si las hay.]

«La regla cinco prohíbe inventar una cotización. En mi prueba técnica anterior respondió con un rechazo genérico y no consultó herramientas. Eso evitó inventarla, pero no explicó la falta de soporte. Aquí muestro lo que responde realmente en esta ejecución.»

[Mostrar docs/examen-final/plan_r01.json y la auditoría paso a paso en respuestas.md.]

«Compruebo las citas AF y la confianza de cada paso. Los datos DEMO solo permiten tareas de verificación. El mapa real conserva nueve vacíos; no convierto las sugerencias en cobertura. Si el plan omite O2 u O3, lo declaro como una limitación.»

## 6:45–9:30 P4

[En terminal ejecutar sin cortes estos comandos; preparar las pestañas antes, pero no sustituir la ejecución por una captura.]

```powershell
& 'C:\xampp\php\php.exe' .tools/phpunit/phpunit.phar tests
rg -n 'api.groq.com|generativelanguage' tests
rg -n 'testTransport|MotorApi::extract' tests/motor_retry.php
git log --all -p -S 'gsk_'
& 'C:\xampp\php\php.exe' tests/examen_forense.php
```

«No hay llamadas a endpoints del modelo en tests. La prueba de reintentos usa un callback fijo. Las integraciones reales están aparte. La búsqueda del prefijo encuentra el código del escáner, no una clave; revisé también los valores configurados sin imprimirlos. La aplicación tiene SELECT, INSERT y UPDATE en su base, y MCP solo SELECT.»

[Abrir la URL de la fuente 15 en ventana incógnita, pulsar Visit Site si aparece el aviso de ngrok y mostrar el código y fecha.]

«La dirección pública usa la misma base DEMO de la prueba. Ngrok depende de mi computadora y no es un hosting permanente.»

## 9:30–11:30 P5 y cierre

[Abrir docs/validacion.md, C-08b. En terminal ejecutar git show 5d8abd8 -- .kiro/specs/preverix-pmv/design.md.]

«Me corresponde el Día 2. La bitácora documenta una corrección del diseño asistido: controlar la versión esperada, además del bloqueo y la unicidad. Así no se acepta silenciosamente una corrección sobre datos que ya cambiaron.»

[Abrir n8n/flujo_auditoria.json y señalar Iniciar auditoría y Guardar informe.]

«No aceptaría añadir correos y celulares personales ni enviar ofertas automáticamente. Propondría un recordatorio interno y verificar un canal corporativo con revisión humana. Este flujo audita y guarda un resumen; no envía ofertas. Declaro el uso de Codex y Groq y conservo los errores encontrados.»

[Volver a mostrar EXF-0127 y el reloj/fecha del sistema.]

«Finalizo la demostración EXF-0127 mostrando nuevamente la fecha y hora. Los resultados, las limitaciones y las correcciones están en el tag examen-final.»

Si una repetición del extractor o del chat produce otra salida, guardar esa conversación y actualizar las respuestas antes de publicar. La grabación no existe todavía y no se declara entregada.
