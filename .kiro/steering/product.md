# product.md — Qué es PREVERIX

## 1. Definición del producto

PREVERIX es una herramienta de inteligencia comercial que ayuda al responsable comercial de un proveedor a trazar una ruta de ingreso a un cliente objetivo. No busca contactos automáticamente ni garantiza ventas. Organiza lo que se sabe, señala lo que falta y propone el siguiente paso con respaldo.

**Caso concreto del PMV:** el proveedor ofrece rejillas, plataformas y tuberías FRP/PRFV y quiere ingresar a Minera Las Bambas (Perú). No tiene relación previa con ese cliente.

## 2. Usuario

**Perfil único:** la persona responsable comercial del proveedor. Trabaja sola en este PMV (un solo expediente, un solo cliente). Decide qué fuentes consultar, valida las afirmaciones extraídas, aprueba cierres de ruta y revisa conflictos. PREVERIX le presenta opciones; ella toma las decisiones.

## 3. Los seis componentes del PMV

| # | Componente | Versión mínima |
|---|-----------|----------------|
| 1 | **Ficha del expediente** | Un expediente editable con cliente, oferta, ruta (R00/R01) e hito activo. Almacena las decisiones del D0 sección B. |
| 2 | **Base de evidencias** | Entidades separadas: Organización, Sede, Cargo, Persona, Vínculo, Fuente y Afirmación. Historial de versiones sin sobrescritura. |
| 3 | **Directorio y mapa** | Listado de cargos y personas por familia funcional y nivel, con evidencia, vigencia y mapa de la matriz de nueve celdas. |
| 4 | **Extractor IA** | Recibe texto de una fuente y su identificador; devuelve JSON con afirmaciones atómicas validadas antes de guardar. |
| 5 | **Auditor** | Compara las nueve celdas de la matriz con las afirmaciones registradas; lista vacíos, conflictos y límites; nunca declara cobertura total. |
| 6 | **Agente estratega + reporte R01** | Consulta el expediente y el directorio vía servidor MCP; genera plan R01 con pasos, cargos, canales, pertinencia y confianza; produce PDF con fecha, evidencias, vacíos y próximos pasos. |

## 4. Hitos de ruta

| Hito | Definición de éxito | Lo que NO cuenta como éxito |
|------|--------------------|-----------------------------|
| **R00** | El usuario confirma un cargo o canal pertinente con fuente oficial y explicación de pertinencia. | Búsqueda sin resultados, recomendación del sistema sin fuente, cargo sin respaldo. |
| **R01** | Se registra una primera solicitud oficial de cotización recibida por vía oficial, con soporte aportado por el usuario. | RFQ simulada (DEMO), mensaje enviado, venta supuesta, cotización generada por el sistema. |

## 5. Fuera del alcance del PMV

Los siguientes elementos quedan **explícitamente excluidos**. No deben aparecer en requirements.md ni en design.md como funcionalidades a implementar.

| Excluido | Razón |
|----------|-------|
| Búsqueda automática masiva en internet | Regla del reto; reduce riesgo de datos no verificados |
| Extracción de redes sociales | Regla del reto |
| Generación automática de correos o mensajes | Fuera del reto; riesgo de simulación de contacto real |
| Envío automático de mensajes | Fuera del reto |
| Cuentas de varios clientes (multicliente) | Fuera del reto |
| Pagos | Fuera del reto |
| Organigrama completo exhaustivo | No se presume exhaustividad |
| Captura web autónoma | Reduce riesgo y alcance |
| Autoridad de compra inferida por jerarquía | Nunca se infiere; requiere respaldo explícito |

## 6. Decisiones del D0 que el producto debe conservar

Las tres decisiones de la sección B del D0 se conservan en campos propios de la ficha:

1. **Profundidad:** estándar, matriz de nueve celdas.
2. **Modo:** desde cero, sin expediente previo aportado.
3. **Formato del reporte:** PDF con fecha, evidencias, vacíos y próximos pasos.

Sector, cliente y oferta son campos adicionales de la ficha, no sustitutos de estas tres decisiones. Las correcciones de la ficha conservan autor, fecha y valor anterior.
