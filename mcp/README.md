# MCP PREVERIX de solo lectura

Servidor Python stdio, SDK oficial MCP 1.30.0. Cuatro herramientas: `buscar_cargos(familia, nivel, solo_sin_titular)`, `ver_afirmaciones(codigo)`, `ver_vacios()` y `ver_expediente()`. Máximo 100 resultados; `hay_mas` indica truncamiento. No acepta SQL libre.

## Preparación

```powershell
python -m venv mcp/.venv
.\mcp\.venv\Scripts\python.exe -m pip install -r mcp/requirements.txt
```

Configura los valores `MCP_DB_*` en `.env` local, ignorado. El servidor rechaza `root`. La instalación local tiene la cuenta `preverix_mcp_d4@127.0.0.1` con SELECT únicamente sobre `preverix_motor_dia4_v2`. La clave aleatoria está en `.env`, nunca en este repositorio.

Para reproducir en otra instalación, un administrador crea una cuenta propia y concede SELECT solo sobre la base del motor. No conceder INSERT, UPDATE, DELETE, CREATE ni GRANT OPTION. No reutilizar la contraseña del administrador.

## Visual Studio Code

Copia el contenido de `mcp/mcp.example.json` a `.vscode/mcp.json` en tu instalación (carpeta ignorada). No incluye secretos: el servidor carga `.env` directamente. Abre la carpeta raíz del repositorio en VS Code, ejecuta **MCP: List Servers**, selecciona PREVERIX e inicia el servidor. Acepta la confianza solo después de revisar el archivo.

Pregunta en el chat de agente: «Usa buscar_cargos para mostrar cargos de contratos sin titular». Comprueba que aparezca la llamada a `buscar_cargos` y su respuesta. Luego usa `ver_afirmaciones` con DEMO-CARGO-001. Esta parte de E5 está pendiente: se probó el protocolo con el SDK, no el chat de VS Code. Si no hay cuota de chat, no simules esa llamada como ejecutada.

## Prueba reproducible

```powershell
.\mcp\.venv\Scripts\python.exe tests/mcp_acceptance.py
```

Inicializa el protocolo, enumera herramientas, las invoca y comprueba un INSERT rechazado con error 1142 usando la misma cuenta restringida. Ese intento no inserta datos. Una operación SQL escrita en un chat no demuestra por sí sola los permisos: la comprobación usa la conexión de esa cuenta.

Referencia: [SDK oficial MCP](https://github.com/modelcontextprotocol/python-sdk) y [configuración de VS Code](https://code.visualstudio.com/docs/agent-customization/mcp-servers).


## Actualización Día 5

Ahora hay cuatro herramientas: buscar_cargos, ver_afirmaciones, ver_vacios y ver_expediente. Reinicia el servidor para recargarlas. La cuenta y las cuatro herramientas siguen siendo exclusivamente SELECT. Las llamadas desde chat del Día 4 ya fueron aportadas en capturas; las del Día 5 deben mostrar también las herramientas nuevas. AF-ID identifica las afirmaciones citables en el plan.
