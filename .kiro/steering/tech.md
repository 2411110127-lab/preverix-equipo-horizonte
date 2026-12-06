# tech.md — Stack obligatorio

Este stack es fijo para todos los equipos del Reto PREVERIX. No se proponen ni aceptan tecnologías alternativas. Cualquier sugerencia de Kiro que se aparte de este stack debe corregirse antes de continuar.

## Stack por capa

| Capa | Tecnología obligatoria | Prohibido sustituir por |
|------|----------------------|------------------------|
| Aplicación web — backend | PHP (sobre XAMPP) | Node.js, Python-web, Ruby, Java |
| Aplicación web — base de datos | MySQL (sobre XAMPP) | PostgreSQL, SQLite, MongoDB |
| Aplicación web — frontend | HTML, CSS y JavaScript sin frameworks | React, Vue, Angular, Svelte, TypeScript |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON | OpenAI API, Anthropic API, modelos locales |
| Acceso del agente a los datos | Servidor MCP en Python, **de solo lectura** | MCP en otro lenguaje; MCP con escritura |
| Orquestación | n8n | Zapier, Make, Airflow, scripts propios |
| Control de versiones | GitHub | GitLab, Bitbucket |
| Diagramas | Mermaid dentro de archivos `.md` | Imágenes externas, draw.io, Lucidchart |

## Notas de implementación

- **XAMPP:** PHP y MySQL corren en el entorno local del desarrollador durante el PMV. No se configura un servidor en la nube en el Día 2.
- **Gemini:** la clave de API va en el archivo `.env`, que está en `.gitignore`. No se sube al repositorio.
- **MCP Python:** el servidor expone herramientas de consulta de solo lectura sobre la base de datos MySQL. No ejecuta INSERT, UPDATE ni DELETE, ni acepta SQL libre de entrada del agente.
- **n8n:** orquesta el flujo entre la aplicación web, el extractor, el auditor y el estratega. Se instala localmente.
- **Mermaid:** todos los diagramas se escriben como bloques de código Mermaid dentro de archivos `.md`. No se aceptan imágenes adjuntas como sustituto.

## Versiones mínimas recomendadas (referencia)

| Componente | Versión mínima |
|-----------|---------------|
| PHP | 8.1 |
| MySQL | 8.0 |
| Python | 3.11 |
| n8n | 1.x |

## Decisiones técnicas validadas

La integridad se valida en PHP y se refuerza en la base con NOT NULL, FK y CHECK. Usar InnoDB. Antes de implementar se comprobará la versión real del servidor incluido en XAMPP: si es MariaDB, no se declarará como MySQL 8; se verificará su compatibilidad y la aceptación del entorno del curso. No depender de CHECK ignorados por el motor.

PHP generará los PDF con TCPDF y fuente Unicode incrustada. n8n orquestará las llamadas y no actuará como única barrera de validación. No se instalan dependencias ni se ejecuta implementación durante esta etapa.
