# EXF-0127 — Examen simulado

- [Respuestas y diagnóstico](respuestas.md).
- [Guion de práctica, máximo 12 minutos](guion-video.md).
- [Fuente](fuente.txt), salida_extractor.json y su hash en contexto.json: conservar originales.
- plan_r01.json es original del modelo; plan_r01_validado.json es corrección editorial explícita y no está aceptado por el estudiante.
- [INSERT INV-5](insert_inv5.sql), resultados en forense.json.
- Suite: `& 'C:\xampp\php\php.exe' .tools/phpunit/phpunit.phar tests`.
- Integraciones reales: integration/examen_extractor.php, examen_agent.py y examen_plan.py. No son pruebas unitarias.

Ejecutado técnicamente con datos DEMO el 10/12/2026. Falta grabación continua, revisión y explicación personal del estudiante. Una repetición del modelo puede producir otra salida: guardarla con un nombre distinto y actualizar la comparación, sin sobrescribir los archivos originales. No se afirma cumplimiento completo de todos los literales en video.
