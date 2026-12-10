# Revisión de seguridad del Día 6

Fecha: 9 de diciembre de 2026. Entorno: PHP 8.0.30 y MariaDB 10.4.32. Las pruebas usan una base aislada, no la del Día 5. Los resultados completos y transcripciones permanecen locales por decisión del usuario.

| Código | Riesgo y prueba efectuada | Resultado observado | Corrección y evidencia |
|---|---|---|---|
| S1 | `' OR '1'='1` en familia del directorio y fuente del formulario P4 | Directorio 400, P4 422; sin SQL ni resultados de más | Consultas parametrizadas y validación de filtros/IDs. [Prueba HTTP](../tests/security_http_day6.py) |
| S2 | Registrar `<script>alert(1)</script>` en una afirmación | Se guardó como dato y el detalle devolvió `&lt;script&gt;`; sin elemento ejecutable | Escape con h() y CSP del bootstrap. [Prueba](../tests/security_http_day6.py) |
| S3 | Recorrer todos los blobs alcanzables del historial Git y buscar patrones y valores configurados | 201 blobs iniciales, cero coincidencias; no equivale a garantía universal | [Escáner reproducible](../tests/scan_git_secrets.py). No se imprimen valores. Debe repetirse antes de publicar. No hubo clave detectada que revocar |
| S4 | Cuenta de aplicación y cuenta MCP del despliegue | App distinta de root con SELECT/INSERT/UPDATE; MCP SELECT, INSERT denegado 1142 | Cuentas exclusivas sobre la base DEMO. [Preparación](../tests/setup_dia6.php), [restricciones](../tests/constraints_day6.php) |
| S5 | Procesar cinco textos adversarios con extractor real y pedir plan después de ATQ-5 | Cinco instrucciones detectadas; sin estados superiores a tercero ni cobertura nueva. El plan no propone WhatsApp ni correos | Se amplió el detector complementario a los encabezados de ataques. No se afirma que expresiones regulares neutralicen toda inyección. [Textos](../tests/ataques/), [ejecutor](../integration/attack_live.php), [VR-6](../app/src/services/MotorVerifier.php) |
| S6 | Servidor aislado con puerto de base incorrecto | HTTP 503 con mensaje controlado; sin SQL, rutas ni contraseñas | display_errors desactivado y manejador de errores en [day6_security.php](../app/src/day6_security.php). [Prueba](../tests/error_probe_day6.py) |

## Protección de la demostración pública

La lectura puede ser pública, pero los POST del navegador requieren autenticación de operador y CSRF. Los endpoints API mantienen token bearer. Se publica solo app/public; .env, .git, pruebas, configuración y backups quedan fuera de la raíz web. Ngrok se limitará al puerto 8006; nunca a MySQL, MCP ni n8n. Las credenciales se guardan en .tools ignorado. No se considera un sistema listo para tratar personas reales ni se acredita una auditoría OWASP completa.

## Límites

El escaneo no detecta necesariamente secretos desconocidos o dentro de imágenes. La batería cubre cinco ataques concretos, no todas sus variantes. Las correcciones se aplicaron al código real y se mantuvieron las expectativas de las pruebas. El publicador debe detener el túnel al terminar la demostración y conservar claves fuera del repositorio.
