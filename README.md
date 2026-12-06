# PREVERIX — Equipo Horizonte

**Integrante:** ELOY FRANCESCO MATOS GUANDO  
**Curso:** Inteligencia Artificial de Sistemas · VI Ciclo · 2026-II  
**Universidad Nacional de Cañete**

> **Nota sobre nombre del equipo:** El Documento 2 indica la convención `preverix-equipoN`. Este repositorio usa `preverix-equipo-horizonte` porque el equipo no tiene número asignado. Si la docente exige numeración, el nombre del repositorio deberá actualizarse antes de la publicación final.

---

## Descripción del PMV (cinco líneas)

PREVERIX orienta al responsable comercial de un proveedor FRP/PRFV para ingresar a Minera Las Bambas.  
Organiza cargos, personas, vínculos y evidencias separadas, con fuentes y fechas.  
Gemini extrae candidatos; PHP valida y calcula vacíos; Gemini propone tareas correctivas.  
El estratega consulta datos por MCP de solo lectura y propone un plan R01 con reporte PDF.  
R00 identifica un cargo o canal respaldado; R01 exige una RFQ oficial recibida, sin garantizar una venta.

---

## Estructura del repositorio

| Ruta | Contenido |
|------|-----------|
| [`README.md`](README.md) | Este archivo |
| [`.gitignore`](.gitignore) | Exclusiones de Git (incluye `.env`) |
| **Steering** | |
| [`.kiro/steering/product.md`](.kiro/steering/product.md) | Qué es PREVERIX, usuario, seis componentes y fuera de alcance |
| [`.kiro/steering/tech.md`](.kiro/steering/tech.md) | Stack obligatorio (PHP, MySQL, Gemini, MCP Python, n8n) |
| [`.kiro/steering/structure.md`](.kiro/steering/structure.md) | Carpetas, convenciones de nombres y etiqueta DEMO |
| [`.kiro/steering/reglas-preverix.md`](.kiro/steering/reglas-preverix.md) | Seis reglas del caso, regla de datos, ocho invariantes y catálogos de estados |
| **Especificación** | |
| [`.kiro/specs/preverix-pmv/requirements.md`](.kiro/specs/preverix-pmv/requirements.md) | 17 requisitos (R-01 a R-17) con historias de usuario y criterios EARS |
| [`.kiro/specs/preverix-pmv/design.md`](.kiro/specs/preverix-pmv/design.md) | Arquitectura C4, modelo ER (10 tablas + 2 catálogos), versionado transaccional con `version_esperada`, contratos JSON con fixtures etiquetados y 7 pantallas |
| [`.kiro/specs/preverix-pmv/tasks.md`](.kiro/specs/preverix-pmv/tasks.md) | 32 tareas de implementación en 5 bloques (insumo Día 3, todas pendientes) |
| **Documentación** | |
| [`docs/D0.pdf`](docs/D0.pdf) | D0 corregido para el Día 2, cuatro páginas A4; original conservado fuera del repositorio. |
| [`docs/validacion.md`](docs/validacion.md) | Trazabilidad D0→requisitos, invariantes, correcciones (C-01 a C-08c) y registro de IA |
| [`docs/adr/ADR-001-integridad-de-afirmaciones.md`](docs/adr/ADR-001-integridad-de-afirmaciones.md) | ADR: dónde se hace cumplir INV-1 (PHP + MySQL, dos capas) |
| [`docs/adr/ADR-002-historial-versionado.md`](docs/adr/ADR-002-historial-versionado.md) | ADR: implementación del historial sin sobrescritura — INV-6 (patrón append-only) |

---

## Estado del Día 2

| Entregable | Estado |
|-----------|--------|
| Repositorio público en GitHub | [2411110127-lab/preverix-equipo-horizonte](https://github.com/2411110127-lab/preverix-equipo-horizonte); la subida se verifica por coincidencia de commit local y remoto. |
| Cuatro archivos de steering | ✅ Completos |
| `requirements.md` v1.1 (R-01 a R-17) | ✅ Aprobado |
| `design.md` v1.3 (fixtures etiquetados, versionado, cardinalidades) | ✅ Contenido verificado — publicación pendiente |
| `tasks.md` (32 tareas, todas pendientes) | ✅ Contenido verificado — publicación pendiente |
| `docs/D0.pdf` | Presente, corregido y revisado visualmente: cuatro páginas A4, 11 puntos. |
| `docs/validacion.md` | ✅ Contenido verificado (bloques A–D, C-01 a C-08c, Prompt 1 íntegro confirmado por el estudiante) |
| `docs/adr/ADR-001-integridad-de-afirmaciones.md` | ✅ Contenido verificado |
| `docs/adr/ADR-002-historial-versionado.md` | ✅ Contenido verificado (actualizado con `version_esperada` e índice UNIQUE) |
| Sin claves de API en el repositorio | ✅ `.env` en `.gitignore` |
| Prompt 1 (apertura de sesión) en validacion.md bloque D | Texto completo incorporado, confirmado por el estudiante. |

## Entrega

Repositorio: https://github.com/2411110127-lab/preverix-equipo-horizonte

La carpeta contiene solo la especificación del Día 2. No hay aplicación implementada ni se han ejecutado las 32 tareas. Las comprobaciones realizadas son documentales: estructura, referencias locales, sintaxis y coherencia de JSON, trazabilidad y revisión visual del D0. No equivalen a pruebas de software ejecutadas ni garantizan una nota.

Publicación en Padlet pendiente del estudiante. Título sugerido: **D2 · Equipo Horizonte · Especificación PREVERIX**. Descripción: **ELOY FRANCESCO MATOS GUANDO — integrante único, responsable de todos los archivos.** La hora límite aplicable es la comunicada por la docente; no se alteran fechas de commits.
