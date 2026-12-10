# Despliegue de demostración

Opción elegida por el estudiante: ngrok como contingencia, sin hosting. La rúbrica asigna puntaje parcial a esta opción. Estado actual: túnel activo y acceso público comprobado el 9 de diciembre de 2026. URL: https://linked-spinout-container.ngrok-free.dev/ficha.php.

- Aplicación DEMO: http://127.0.0.1:8006, raíz app/public.
- Base independiente importada de schema.sql, seed.sql y migraciones 004/005; no se copiaron datos personales de aceptación del Día 5.
- Cuenta de aplicación distinta de root, con SELECT/INSERT/UPDATE únicamente en su base; cuenta MCP propia con SELECT.
- Escritura web protegida por credencial de operador y CSRF; lectura pública. API protegida por bearer. Claves fuera de Git y de la raíz web.
- MCP y n8n pueden seguir locales. No se exponen 3306, 5678, stdio ni el archivo de configuración.

## Pasos

1. Descargar PHPUnit y ngrok solo desde sus sitios oficiales. PHPUnit 9.6.38 se verificó con SHA512 del SBOM oficial.
2. Preparar base y usuarios mediante tests/setup_dia6.php; iniciar python iniciar-dia6.py.
3. El usuario debe crear su cuenta de ngrok y guardar NGROK_AUTHTOKEN en .env, sin compartirlo en el chat.
4. Abrir únicamente el puerto 8006 usando el lanzador de ngrok; comprobar la URL pública desde una ventana privada.
5. Registrar aquí la URL, la comprobación y su límite temporal. Detener el túnel al terminar.

## Problemas y límites

La cuenta y el token quedaron configurados de forma privada. Se verificó acceso en navegador sin sesión de la aplicación tras el aviso informativo de ngrok: ficha y mapa HTTP 200, .env HTTP 404 y POST anónimo HTTP 401. La grabación en ventana incógnita sigue a cargo del estudiante. El túnel no equivale a hosting permanente y depende de la conexión y del proceso local. No se oculta esta limitación ni se declara despliegue completo antes de comprobarlo.

