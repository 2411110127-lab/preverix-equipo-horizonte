# structure.md — Estructura del proyecto y convenciones

## 1. Árbol de carpetas del repositorio

```
preverix-equipo-horizonte/
├─ README.md
├─ .gitignore
├─ .kiro/
│  ├─ steering/
│  │  ├─ product.md
│  │  ├─ tech.md
│  │  ├─ structure.md
│  │  └─ reglas-preverix.md
│  └─ specs/preverix-pmv/
│     ├─ requirements.md
│     ├─ design.md
│     └─ tasks.md
└─ docs/
   ├─ D0.pdf
   ├─ validacion.md
   └─ adr/
      ├─ ADR-001-integridad-de-afirmaciones.md
      └─ ADR-002-historial-versionado.md
```

La carpeta de la aplicación web (`/app/` o `/src/`) se creará en el Día 3 a partir de tasks.md. No se crea en el Día 2.

## 2. Convenciones de nombres de archivos

| Tipo | Convención | Ejemplo |
|------|-----------|---------|
| Archivos Markdown de especificación | minúsculas, sin espacios, guiones como separadores | `requirements.md`, `design.md` |
| ADR | `ADR-NNN-tema-en-kebab-case.md` | `ADR-001-integridad-de-afirmaciones.md` |
| Archivos PHP | `snake_case.php` | `guardar_afirmacion.php` |
| Archivos JavaScript | `camelCase.js` | `validarFuente.js` |
| Archivos CSS | `kebab-case.css` | `directorio-mapa.css` |

## 3. Convenciones de nombres de tablas MySQL

| Elemento | Convención | Ejemplo |
|---------|-----------|---------|
| Nombre de tabla | `snake_case`, singular | `afirmacion`, `cargo`, `vinculo` |
| Clave primaria | `id_{tabla}` | `id_afirmacion`, `id_cargo` |
| Clave foránea | `id_{tabla_referenciada}` | `id_fuente`, `id_persona` |
| Campo de fecha de consulta | `fecha_consulta` | — |
| Campo de fecha del dato | `fecha_dato` | — |
| Campo de versión | `version` | — |
| Indicador de histórico | `es_historico` (TINYINT 0/1) | — |
| Identificador DEMO | `identificador` con prefijo `DEMO-` | `DEMO-001` |

## 4. Convenciones de campos de la base de datos

- Los campos de texto libre usan `VARCHAR` o `TEXT` según longitud esperada.
- Fechas con `DATE`; timestamps con `DATETIME`.
- Estados de evidencia y vigencia se almacenan exclusivamente como claves foráneas a catálogos cerrados.
- El título original de un cargo se almacena en `titulo_original`; el idioma en `idioma_titulo`; la traducción al español en `titulo_es`.
- Los alias de organización en español e inglés van en campos separados: `alias_es` y `alias_en`.
- Ninguna tabla de personas tiene campos `correo` ni `telefono_personal`.

## 5. Convenciones de identificadores de requisitos y tareas

| Tipo | Formato | Ejemplo |
|------|---------|---------|
| Requisito | `R-NN` (dos dígitos, cero a la izquierda) | `R-01`, `R-12` |
| Tarea de implementación | `T-NNN` | `T-001`, `T-012` |
| Invariante | `INV-N` | `INV-1`, `INV-8` |
| ADR | `ADR-NNN` | `ADR-001` |

## 6. Convenciones de diagramas

- Todos los diagramas van como bloques Mermaid dentro de los archivos `.md`.
- Diagramas C4: usar `C4Context` y `C4Container` del módulo Mermaid C4.
- Diagrama ER: usar `erDiagram`.
- Se identifica cada diagrama con un encabezado de nivel 3 (`###`) antes del bloque de código.

## 7. Convención de etiqueta DEMO

- Toda persona simulada lleva `identificador` con prefijo `DEMO-` seguido de tres dígitos: `DEMO-001`.
- El nombre de una persona simulada debe cumplir el patrón exacto `^Persona Simulada [0-9]{2}$` (por ejemplo «Persona Simulada 01»).
- La etiqueta DEMO se muestra visualmente en pantalla, en reportes y en indicadores. Nunca se omite.
- Una RFQ con origen `DEMO` nunca cierra el hito R01 real.

## 8. Decisiones D1–D5 validadas

- D1: `sede` es una entidad con FK obligatoria a `organizacion`, nombre y fuente de respaldo. No se crean dos sedes a partir de la frase «corporativo y operaciones». `cargo.id_sede` y `vinculo.id_sede` pueden quedar nulos cuando no hay evidencia; si existen, deben pertenecer a la misma organización.
- D2: catálogos cerrados `cat_estado_evidencia` y `cat_estado_vigencia`, con siete y tres filas respectivamente. Sin edición de catálogos desde la interfaz del PMV.
- D3: pantalla dedicada «Conflictos y revisión»; conserva afirmaciones contrapuestas y la justificación de resolución.
- D4: generación PDF en PHP con TCPDF y fuente Unicode incrustada; n8n solo orquesta. La dependencia y versión concreta se comprobarán al implementar.
- D5: validación de esquema y negocio en PHP, reforzada por NOT NULL, FK y CHECK en la base; n8n no sustituye estas barreras.
- `vinculo.id_persona` e `id_organizacion` obligatorios; `id_cargo`, `id_sede` y fechas opcionales. Una persona o cargo puede existir sin vínculos.
- Persona simulada: `es_simulada=1`, `identificador` no nulo y único con patrón `^DEMO-[0-9]{3}$`, y nombre `^Persona Simulada [0-9]{2}$`. Persona real: respaldo oficial obligatorio; no usar identificador DEMO.
