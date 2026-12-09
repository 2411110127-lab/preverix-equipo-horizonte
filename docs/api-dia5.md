# Contrato HTTP Día 5

Base local: http://127.0.0.1:8004. Todos los endpoints requieren Authorization: Bearer <N8N_APP_TOKEN local>. No hay token en el repositorio. No se habilita CORS ni se exponen endpoints por túnel.

GET /api/auditoria.php: JSON del auditor, nueve celdas, resumen, vacíos y límite declarado. Se omiten lista_cargos y nombres; la IA no decide estados. 200 correcto, 401 sin token, 405 método inválido, 503 base no disponible.

POST /api/resumen.php: Content-Type application/json, máximo 65536 bytes; recibe el JSON del auditor. Reconstruye un objeto permitido que solo contiene familias, niveles, estados, conteos y advertencia; elimina cualquier otro texto antes de llamar a Groq. Devuelve {resumen: texto de exactamente cinco líneas y hasta 1000 caracteres}. 422 contrato o salida inválida; 502 fallo proveedor, sin guardar nada. Sin reintento de acceso o cuota en el endpoint. El resumen de IA es un dato no verificado, no cambia estados ni genera acciones.

POST /api/informe.php: Content-Type application/json; única clave resumen, texto no vacío de hasta 1000 caracteres. 201 {guardado:true,id_informe:N}; 422 texto inválido o campos adicionales; 415 tipo incorrecto; 400 JSON inválido; 413 solicitud excesiva. El texto se almacena parametrizado y se escapa al mostrarlo; no se ejecuta.

Ruta B: la propuesta del agente no se guarda mediante API. Se pega en /plan.php, se valida en PHP y solo se escribe tras POST con CSRF y confirmación explícita. La cuenta MCP no se utiliza para escribir. El validador comprueba 5–8 pasos, seis hitos, referencias AF-ID vigentes del expediente, coincidencia de confianza, marca DEMO, destino respaldado y canal de entrada documentado.
