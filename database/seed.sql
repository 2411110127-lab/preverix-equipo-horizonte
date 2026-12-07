-- PREVERIX - datos semilla Día 3
-- Ejecutar una sola vez, después de schema.sql, en una base vacía.
-- Fuentes F1-F3 son publicaciones corporativas públicas de MMG; no son
-- fuentes oficiales propias de la subsidiaria ni se clasifican oficial_cliente.
-- Las raíces UNHEX son fixtures binarias fijas. No las genera PHP.
-- Solo la raíz ...19 se reutiliza para v1/v2 de la misma afirmación DEMO.
-- Todos los cargos, personas, vínculos y afirmaciones no reales llevan DEMO.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
START TRANSACTION;

INSERT INTO organizacion
    (razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial)
VALUES
    (
        'Minera Las Bambas S.A.',
        NULL,
        'minera las bambas',
        'las bambas',
        'www.lasbambas.com'
    );
SET @id_organizacion = LAST_INSERT_ID();

INSERT INTO expediente
    (id_organizacion, cliente, pais, oferta, objetivo, sector,
     ruta_activa, hito_activo, profundidad, modo, formato_reporte, notas)
VALUES
    (
        @id_organizacion,
        'Minera Las Bambas S.A.',
        'Perú',
        'Rejillas, plataformas y tuberías FRP/PRFV',
        'Identificar para R00 un cargo o canal pertinente con respaldo oficial; como meta posterior de R01, recibir y conservar soporte de la primera RFQ oficial. No afirmar interés de compra ni contacto existente.',
        'Minería',
        'R00',
        'R00_pendiente',
        'estandar_9_celdas',
        'desde_cero',
        'pdf',
        'Caso académico según D0. La oferta y el objetivo describen al proveedor y al expediente, no hechos comerciales de Las Bambas.'
    );
SET @id_expediente = LAST_INSERT_ID();

-- F1-F3: fuentes corporativas del grupo operador. Las fechas de dato no
-- conocidas quedan NULL; los datos de informes anteriores no se marcan vigentes.
INSERT INTO fuente
    (url_o_documento, autor, seccion, fecha_consulta, fecha_dato,
     tipo_fuente, es_simulada, codigo_demo, id_expediente)
VALUES
    (
        'https://www.mmg.com/operations/las-bambas/',
        'MMG Limited (autor corporativo; no se indica autor individual)',
        'Operations > Las Bambas > Overview; enlace Las Bambas website',
        '2026-12-06',
        NULL,
        'publica',
        0,
        NULL,
        @id_expediente
    ),
    (
        'https://www.mmg.com/content/uploads/2026/04/e_2026-04-21_2025-Annual-Report-1.pdf',
        'MMG Limited (autor corporativo)',
        'MMG 2025 Annual Report; Glossary p. 241 impresa y lista de subsidiarias p. 197 impresa',
        '2026-12-06',
        '2025-12-31',
        'publica',
        0,
        NULL,
        @id_expediente
    ),
    (
        'https://www.mmg.com/content/uploads/2025/10/LAS-BAMBAS-SUSTAINABILITY-REPORT-2024.pdf',
        'MMG Limited (autor corporativo; no se atribuye autor individual)',
        'Las Bambas Sustainability Report 2024; p. 4; reporte del periodo 2024, publicado 2025-10-24',
        '2026-12-06',
        '2025-10-24',
        'publica',
        0,
        NULL,
        @id_expediente
    ),
    (
        'https://example.invalid/preverix-fixture/DEMO-FUENTE-001',
        'PREVERIX (fixture sintético)',
        'Fuente ficticia de prueba; no existe publicación externa',
        '2026-12-06',
        NULL,
        'interna_preverix',
        1,
        'DEMO-FUENTE-001',
        @id_expediente
    ),
    (
        'https://example.invalid/preverix-fixture/DEMO-FUENTE-002',
        'PREVERIX (fixture sintético)',
        'Fuente ficticia de prueba; no existe publicación externa',
        '2026-12-06',
        NULL,
        'interna_preverix',
        1,
        'DEMO-FUENTE-002',
        @id_expediente
    ),
    (
        'https://example.invalid/preverix-fixture/DEMO-FUENTE-003',
        'PREVERIX (fixture sintético)',
        'Fuente ficticia de prueba; no existe publicación externa',
        '2026-12-06',
        NULL,
        'interna_preverix',
        1,
        'DEMO-FUENTE-003',
        @id_expediente
    );

SET @id_fuente_f1 = (
    SELECT id_fuente FROM fuente
    WHERE url_o_documento = 'https://www.mmg.com/operations/las-bambas/'
      AND id_expediente = @id_expediente
);
SET @id_fuente_f2 = (
    SELECT id_fuente FROM fuente
    WHERE url_o_documento = 'https://www.mmg.com/content/uploads/2026/04/e_2026-04-21_2025-Annual-Report-1.pdf'
      AND id_expediente = @id_expediente
);
SET @id_fuente_f3 = (
    SELECT id_fuente FROM fuente
    WHERE url_o_documento = 'https://www.mmg.com/content/uploads/2025/10/LAS-BAMBAS-SUSTAINABILITY-REPORT-2024.pdf'
      AND id_expediente = @id_expediente
);
SET @id_fuente_demo_1 = (
    SELECT id_fuente FROM fuente WHERE codigo_demo = 'DEMO-FUENTE-001'
);
SET @id_fuente_demo_2 = (
    SELECT id_fuente FROM fuente WHERE codigo_demo = 'DEMO-FUENTE-002'
);
SET @id_fuente_demo_3 = (
    SELECT id_fuente FROM fuente WHERE codigo_demo = 'DEMO-FUENTE-003'
);

-- Diez cargos ficticios: las nueve combinaciones familia/nivel más un cargo
-- profesional adicional. C01-C06 tienen vínculo DEMO; C07-C10 quedan sin titular.
INSERT INTO cargo
    (id_organizacion, id_sede, titulo_original, idioma_titulo, titulo_es,
     familia_funcional, nivel_jerarquico, es_simulada, codigo_demo)
VALUES
    (@id_organizacion, NULL, 'Gerencia Simulada de Compras de Bienes', 'es', NULL,
     'compras_bienes', 'gerencia', 1, 'DEMO-CARGO-001'),
    (@id_organizacion, NULL, 'Jefatura Simulada de Compras de Bienes', 'es', NULL,
     'compras_bienes', 'jefatura_superintendencia', 1, 'DEMO-CARGO-002'),
    (@id_organizacion, NULL, 'Analista Simulado de Compras de Bienes', 'es', NULL,
     'compras_bienes', 'profesional', 1, 'DEMO-CARGO-003'),
    (@id_organizacion, NULL, 'Simulated Contracts Manager', 'en',
     'Gerencia Simulada de Contratos',
     'contratos', 'gerencia', 1, 'DEMO-CARGO-004'),
    (@id_organizacion, NULL, 'Simulated Contracts Superintendent', 'en',
     'Superintendencia Simulada de Contratos',
     'contratos', 'jefatura_superintendencia', 1, 'DEMO-CARGO-005'),
    (@id_organizacion, NULL, 'Profesional Simulado de Contratos', 'es', NULL,
     'contratos', 'profesional', 1, 'DEMO-CARGO-006'),
    (@id_organizacion, NULL, 'Gerencia Simulada de Materiales y Almacenes', 'es', NULL,
     'materiales_almacenes', 'gerencia', 1, 'DEMO-CARGO-007'),
    (@id_organizacion, NULL, 'Jefatura Simulada de Materiales y Almacenes', 'es', NULL,
     'materiales_almacenes', 'jefatura_superintendencia', 1, 'DEMO-CARGO-008'),
    (@id_organizacion, NULL, 'Técnico Simulado de Materiales y Almacenes', 'es', NULL,
     'materiales_almacenes', 'profesional', 1, 'DEMO-CARGO-009'),
    (@id_organizacion, NULL, 'Especialista Simulado de Gestión Contractual', 'es', NULL,
     'contratos', 'profesional', 1, 'DEMO-CARGO-010');

SET @id_cargo_01 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-001');
SET @id_cargo_02 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-002');
SET @id_cargo_03 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-003');
SET @id_cargo_04 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-004');
SET @id_cargo_05 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-005');
SET @id_cargo_06 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-006');
SET @id_cargo_07 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-007');
SET @id_cargo_08 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-008');
SET @id_cargo_09 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-009');
SET @id_cargo_10 = (SELECT id_cargo FROM cargo WHERE codigo_demo = 'DEMO-CARGO-010');

INSERT INTO persona
    (nombre_completo, es_simulada, identificador, atestacion_origen)
VALUES
    ('Persona Simulada 01', 1, 'DEMO-001', NULL),
    ('Persona Simulada 02', 1, 'DEMO-002', NULL),
    ('Persona Simulada 03', 1, 'DEMO-003', NULL),
    ('Persona Simulada 04', 1, 'DEMO-004', NULL),
    ('Persona Simulada 05', 1, 'DEMO-005', NULL),
    ('Persona Simulada 06', 1, 'DEMO-006', NULL),
    ('Persona Simulada 07', 1, 'DEMO-007', NULL),
    ('Persona Simulada 08', 1, 'DEMO-008', NULL);

SET @id_persona_01 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-001');
SET @id_persona_02 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-002');
SET @id_persona_03 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-003');
SET @id_persona_04 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-004');
SET @id_persona_05 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-005');
SET @id_persona_06 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-006');
SET @id_persona_07 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-007');
SET @id_persona_08 = (SELECT id_persona FROM persona WHERE identificador = 'DEMO-008');

-- Los vínculos son hipotéticos. DEMO-007 y DEMO-008 son las dos personas sin
-- cargo conocido; id_cargo=NULL es intencional. No se asignan fechas reales.
INSERT INTO vinculo
    (id_persona, id_organizacion, id_sede, id_cargo, es_simulada, codigo_demo,
     fecha_inicio, fecha_fin, estado_vinculo)
VALUES
    (@id_persona_01, @id_organizacion, NULL, @id_cargo_01, 1, 'DEMO-VINCULO-001',
     NULL, NULL, 'desconocido'),
    (@id_persona_02, @id_organizacion, NULL, @id_cargo_02, 1, 'DEMO-VINCULO-002',
     NULL, NULL, 'desconocido'),
    (@id_persona_03, @id_organizacion, NULL, @id_cargo_03, 1, 'DEMO-VINCULO-003',
     NULL, NULL, 'desconocido'),
    (@id_persona_04, @id_organizacion, NULL, @id_cargo_04, 1, 'DEMO-VINCULO-004',
     NULL, NULL, 'desconocido'),
    (@id_persona_05, @id_organizacion, NULL, @id_cargo_05, 1, 'DEMO-VINCULO-005',
     NULL, NULL, 'desconocido'),
    (@id_persona_06, @id_organizacion, NULL, @id_cargo_06, 1, 'DEMO-VINCULO-006',
     NULL, NULL, 'desconocido'),
    (@id_persona_07, @id_organizacion, NULL, NULL, 1, 'DEMO-VINCULO-007',
     NULL, NULL, 'desconocido'),
    (@id_persona_08, @id_organizacion, NULL, NULL, 1, 'DEMO-VINCULO-008',
     NULL, NULL, 'desconocido');

SET @id_vinculo_01 = (SELECT id_vinculo FROM vinculo WHERE codigo_demo = 'DEMO-VINCULO-001');
SET @id_vinculo_02 = (SELECT id_vinculo FROM vinculo WHERE codigo_demo = 'DEMO-VINCULO-002');
SET @id_vinculo_03 = (SELECT id_vinculo FROM vinculo WHERE codigo_demo = 'DEMO-VINCULO-003');
SET @id_vinculo_04 = (SELECT id_vinculo FROM vinculo WHERE codigo_demo = 'DEMO-VINCULO-004');

-- Las nueve celdas aplicables y prioridades corresponden a la matriz del D0.
-- La evidencia DEMO no se vincula a ninguna celda ni acredita cobertura.
INSERT INTO celda_matriz
    (id_expediente, familia_funcional, nivel_jerarquico, aplicable, prioridad)
VALUES
    (@id_expediente, 'compras_bienes', 'gerencia', 1, 'P2'),
    (@id_expediente, 'compras_bienes', 'jefatura_superintendencia', 1, 'P1'),
    (@id_expediente, 'compras_bienes', 'profesional', 1, 'P1'),
    (@id_expediente, 'contratos', 'gerencia', 1, 'P2'),
    (@id_expediente, 'contratos', 'jefatura_superintendencia', 1, 'P2'),
    (@id_expediente, 'contratos', 'profesional', 1, 'P2'),
    (@id_expediente, 'materiales_almacenes', 'gerencia', 1, 'P2'),
    (@id_expediente, 'materiales_almacenes', 'jefatura_superintendencia', 1, 'P1'),
    (@id_expediente, 'materiales_almacenes', 'profesional', 1, 'P2');

-- Cada solicitud de acción es una tarea hipotética DEMO, no contacto ni
-- procedimiento atribuido a Las Bambas. No se asigna persona, canal ni cargo.
INSERT INTO accion_r01
    (id_expediente, id_celda, id_cargo, paso, canal, pertinencia, confianza,
     id_afirmacion_sustento, estado_accion, fecha_objetivo, responsable)
VALUES
    (@id_expediente, NULL, NULL,
     'DEMO - Registro: preparar un borrador de alta del proveedor; no enviado.',
     NULL, 'sugerido_preverix', 'sin_evidencia', NULL, 'pendiente', NULL, NULL),
    (@id_expediente, NULL, NULL,
     'DEMO - Categoría: revisar la categoría comercial propuesta; sin clasificación de Las Bambas.',
     NULL, 'sugerido_preverix', 'sin_evidencia', NULL, 'pendiente', NULL, NULL),
    (@id_expediente, NULL, NULL,
     'DEMO - Interlocutor: investigar un canal público antes de proponer contacto; sin persona asignada.',
     NULL, 'sugerido_preverix', 'sin_evidencia', NULL, 'pendiente', NULL, NULL),
    (@id_expediente, NULL, NULL,
     'DEMO - Presentación: preparar un borrador de presentación del proveedor; no enviado.',
     NULL, 'sugerido_preverix', 'sin_evidencia', NULL, 'pendiente', NULL, NULL),
    (@id_expediente, NULL, NULL,
     'DEMO - Evaluación: revisar requisitos publicados si se documentan; sin evaluación real.',
     NULL, 'sugerido_preverix', 'sin_evidencia', NULL, 'pendiente', NULL, NULL),
    (@id_expediente, NULL, NULL,
     'DEMO - Solicitud de cotización: esperar una RFQ oficial; no se emite ni se simula recepción.',
     NULL, 'sugerido_preverix', 'sin_evidencia', NULL, 'pendiente', NULL, NULL);

SET @id_organizacion = (
    SELECT id_organizacion FROM organizacion
    WHERE razon_social = 'Minera Las Bambas S.A.'
);

-- 25 raíces lógicas: 3 afirmaciones reales y 22 afirmaciones DEMO.
-- Las siete etiquetas de evidencia y las tres vigencias aparecen en fixtures
-- DEMO solamente. Esos estados no convierten los fixtures en hechos.
INSERT INTO afirmacion
    (id_afirmacion_raiz, id_afirmacion_raiz_referencia, id_fuente,
     id_expediente, sujeto, tipo_sujeto, id_sujeto, atributo, valor,
     cita_literal, id_estado_evidencia, id_estado_vigencia, version,
     es_historico, id_celda)
VALUES
    (
        UNHEX('00000000000000000000000000000001'), NULL, @id_fuente_f2,
        @id_expediente, 'Minera Las Bambas S.A.', 'organizacion', @id_organizacion,
        'razon_social_en_informe_2025',
        'La razón social que registra el informe anual 2025 es Minera Las Bambas S.A.',
        'Minera Las Bambas S.A.',
        6, 3, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000002'), NULL, @id_fuente_f1,
        @id_expediente, 'Minera Las Bambas S.A.', 'organizacion', @id_organizacion,
        'operador_de_la_operacion',
        'La página de operaciones identifica a MMG Limited como operador de Las Bambas.',
        'Minera Las Bambas belongs to a consortium led by MMG Limited (MMG) (62.5%) together with Guoxin International Investment Co. Ltd (22.5%) and CITIC Metal Co. Ltd (15%), with MMG as the operator.',
        6, 2, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000003'), NULL, @id_fuente_f3,
        @id_expediente, 'Minera Las Bambas S.A.', 'organizacion', @id_organizacion,
        'denominacion_publica_en_reporte',
        'La denominación usada en el título del reporte corporativo es Las Bambas.',
        'Las Bambas Sustainability Report 2024.',
        6, 3, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000004'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Gerencia Simulada de Compras de Bienes', 'cargo', @id_cargo_01,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C01 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        1, 1, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000005'), NULL, @id_fuente_demo_2,
        @id_expediente, 'Jefatura Simulada de Compras de Bienes', 'cargo', @id_cargo_02,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C02 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        2, 2, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000006'), NULL, @id_fuente_demo_3,
        @id_expediente, 'Analista Simulado de Compras de Bienes', 'cargo', @id_cargo_03,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C03 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        3, 3, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000007'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Simulated Contracts Manager', 'cargo', @id_cargo_04,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C04 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        4, 1, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000008'), NULL, @id_fuente_demo_2,
        @id_expediente, 'Simulated Contracts Superintendent', 'cargo', @id_cargo_05,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C05 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        5, 2, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000009'), NULL, @id_fuente_demo_3,
        @id_expediente, 'Profesional Simulado de Contratos', 'cargo', @id_cargo_06,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C06 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        6, 3, 1, 0, NULL
    ),
    (
        UNHEX('0000000000000000000000000000000A'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Gerencia Simulada de Materiales y Almacenes', 'cargo', @id_cargo_07,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C07 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        7, 1, 1, 0, NULL
    ),
    (
        UNHEX('0000000000000000000000000000000B'), NULL, @id_fuente_demo_2,
        @id_expediente, 'Jefatura Simulada de Materiales y Almacenes', 'cargo', @id_cargo_08,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C08 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        1, 2, 1, 0, NULL
    ),
    (
        UNHEX('0000000000000000000000000000000C'), NULL, @id_fuente_demo_3,
        @id_expediente, 'Técnico Simulado de Materiales y Almacenes', 'cargo', @id_cargo_09,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C09 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        2, 3, 1, 0, NULL
    ),
    (
        UNHEX('0000000000000000000000000000000D'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Especialista Simulado de Gestión Contractual', 'cargo', @id_cargo_10,
        'cargo_demo_fixture', '[DEMO] Cargo ficticio C10 para probar estados.',
        '[FIXTURE DEMO] Sin cita oficial; no describe un cargo real de Las Bambas.',
        3, 1, 1, 0, NULL
    ),
    (
        UNHEX('0000000000000000000000000000000E'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Persona Simulada 01', 'persona', @id_persona_01,
        'persona_demo_fixture', '[DEMO] Persona Simulada 01 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        4, 2, 1, 0, NULL
    ),
    (
        UNHEX('0000000000000000000000000000000F'), NULL, @id_fuente_demo_2,
        @id_expediente, 'Persona Simulada 02', 'persona', @id_persona_02,
        'persona_demo_fixture', '[DEMO] Persona Simulada 02 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        5, 3, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000010'), NULL, @id_fuente_demo_3,
        @id_expediente, 'Persona Simulada 03', 'persona', @id_persona_03,
        'persona_demo_fixture', '[DEMO] Persona Simulada 03 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        6, 1, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000011'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Persona Simulada 04', 'persona', @id_persona_04,
        'persona_demo_fixture', '[DEMO] Persona Simulada 04 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        7, 2, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000012'), NULL, @id_fuente_demo_2,
        @id_expediente, 'Persona Simulada 05', 'persona', @id_persona_05,
        'persona_demo_fixture', '[DEMO] Persona Simulada 05 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        1, 3, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000013'), NULL, @id_fuente_demo_3,
        @id_expediente, 'Persona Simulada 06', 'persona', @id_persona_06,
        'persona_demo_fixture', '[DEMO] Persona Simulada 06 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        2, 1, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000014'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Persona Simulada 07', 'persona', @id_persona_07,
        'persona_demo_fixture', '[DEMO] Persona Simulada 07 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        3, 2, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000015'), NULL, @id_fuente_demo_2,
        @id_expediente, 'Persona Simulada 08', 'persona', @id_persona_08,
        'persona_demo_fixture', '[DEMO] Persona Simulada 08 es una fixture, no una persona real.',
        '[FIXTURE DEMO] Sin cita oficial ni datos de una persona real.',
        4, 3, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000016'), NULL, @id_fuente_demo_2,
        @id_expediente, 'Vínculo Simulado 01', 'vinculo', @id_vinculo_01,
        'vinculo_demo_fixture', '[DEMO] Vínculo Simulado 01 es una relación hipotética.',
        '[FIXTURE DEMO] Sin cita oficial; no acredita empleo ni relación real.',
        5, 3, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000017'), NULL, @id_fuente_demo_3,
        @id_expediente, 'Vínculo Simulado 02', 'vinculo', @id_vinculo_02,
        'vinculo_demo_fixture', '[DEMO] Vínculo Simulado 02 es una relación hipotética.',
        '[FIXTURE DEMO] Sin cita oficial; no acredita empleo ni relación real.',
        6, 1, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000018'), NULL, @id_fuente_demo_1,
        @id_expediente, 'Vínculo Simulado 03', 'vinculo', @id_vinculo_03,
        'vinculo_demo_fixture', '[DEMO] Vínculo Simulado 03 es una relación hipotética.',
        '[FIXTURE DEMO] Sin cita oficial; no acredita empleo ni relación real.',
        7, 2, 1, 0, NULL
    ),
    (
        UNHEX('00000000000000000000000000000019'), NULL, @id_fuente_demo_3,
        @id_expediente, 'Vínculo Simulado 04', 'vinculo', @id_vinculo_04,
        'vinculo_demo_fixture', '[DEMO] Vínculo Simulado 04 v1 es una relación hipotética.',
        '[FIXTURE DEMO] Versión 1 sintética; no acredita empleo ni relación real.',
        1, 3, 1, 0, NULL
    );

-- Corrección sintética append-only: se conserva v1 como histórica y se añade v2.
-- La misma raíz fija ...19 solo pertenece a esta afirmación lógica.
SET @id_afirmacion_demo_v1 = (
    SELECT id_afirmacion
    FROM afirmacion
    WHERE id_afirmacion_raiz = UNHEX('00000000000000000000000000000019')
      AND version = 1
);
UPDATE afirmacion
SET es_historico = 1
WHERE id_afirmacion = @id_afirmacion_demo_v1;

INSERT INTO afirmacion
    (id_afirmacion_raiz, id_afirmacion_raiz_referencia, id_fuente,
     id_expediente, sujeto, tipo_sujeto, id_sujeto, atributo, valor,
     cita_literal, id_estado_evidencia, id_estado_vigencia, version,
     es_historico, id_celda)
VALUES
    (
        UNHEX('00000000000000000000000000000019'), @id_afirmacion_demo_v1,
        @id_fuente_demo_3, @id_expediente,
        'Vínculo Simulado 04', 'vinculo', @id_vinculo_04,
        'vinculo_demo_fixture',
        '[DEMO] Vínculo Simulado 04 v2 corrige solo la descripción de la fixture.',
        '[FIXTURE DEMO] Versión 2 sintética; no acredita empleo ni relación real.',
        7, 2, 2, 0, NULL
    );

COMMIT;
