-- PREVERIX - schema Día 3
-- Compatible con XAMPP MariaDB 10.4.32 e InnoDB.
-- El curso denomina el stack PHP + MySQL sobre XAMPP; este equipo tiene
-- MariaDB 10.4.32, no MySQL 8.
-- No crea ni elimina bases de datos. No insertar aquí datos de negocio.
-- Solo se cargan los dos catálogos fijos necesarios antes de aceptar afirmaciones.
-- D3-10: nombre_comercial es NULL cuando no hay respaldo documental suficiente.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE cat_estado_evidencia (
    id_estado_evidencia TINYINT UNSIGNED NOT NULL,
    codigo ENUM(
        'confirmado_cliente',
        'declarado_profesional',
        'corroborado_independiente',
        'reportado_tercero',
        'sugerido_preverix',
        'pendiente_conflicto',
        'validado_usuario'
    ) NOT NULL,
    etiqueta VARCHAR(100) NOT NULL,
    descripcion TEXT NOT NULL,
    PRIMARY KEY (id_estado_evidencia),
    UNIQUE KEY uq_cat_estado_evidencia_codigo (codigo),
    CONSTRAINT chk_cat_estado_evidencia_no_vacio CHECK (codigo <> '')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cat_estado_vigencia (
    id_estado_vigencia TINYINT UNSIGNED NOT NULL,
    codigo ENUM(
        'vigente_evidencia',
        'vigencia_pendiente',
        'historico'
    ) NOT NULL,
    etiqueta VARCHAR(100) NOT NULL,
    descripcion TEXT NOT NULL,
    PRIMARY KEY (id_estado_vigencia),
    UNIQUE KEY uq_cat_estado_vigencia_codigo (codigo),
    CONSTRAINT chk_cat_estado_vigencia_no_vacio CHECK (codigo <> '')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cat_estado_evidencia
    (id_estado_evidencia, codigo, etiqueta, descripcion)
VALUES
    (1, 'confirmado_cliente', 'Confirmado por el cliente',
        'Fuente oficial del cliente que respalda el atributo concreto y validación explícita del usuario.'),
    (2, 'declarado_profesional', 'Declarado por el profesional',
        'El propio profesional declaró el dato en una fuente identificable.'),
    (3, 'corroborado_independiente', 'Corroborado por fuentes independientes',
        'Dos o más orígenes realmente independientes coinciden en el dato.'),
    (4, 'reportado_tercero', 'Reportado por tercero',
        'Una fuente distinta del cliente y del profesional reporta el dato.'),
    (5, 'sugerido_preverix', 'Sugerido por PREVERIX',
        'Sugerencia sin respaldo factual directo; no confirma hechos ni cierra hitos.'),
    (6, 'pendiente_conflicto', 'Pendiente o en conflicto',
        'Afirmación pendiente de revisión o discrepancia que requiere decisión del usuario.'),
    (7, 'validado_usuario', 'Validado por el usuario',
        'El usuario validó explícitamente la afirmación; su atestación se conserva aparte del respaldo público.');

INSERT INTO cat_estado_vigencia
    (id_estado_vigencia, codigo, etiqueta, descripcion)
VALUES
    (1, 'vigente_evidencia', 'Vigente con evidencia',
        'La afirmación tiene fecha del dato reciente o señal explícita de actualidad.'),
    (2, 'vigencia_pendiente', 'Vigencia pendiente',
        'No hay fecha del dato o señal de actualidad; requiere revisión humana y no caduca automáticamente.'),
    (3, 'historico', 'Histórico',
        'El dato está documentado como pasado o superado; es distinto de una versión reemplazada.');

CREATE TABLE organizacion (
    id_organizacion INT UNSIGNED NOT NULL AUTO_INCREMENT,
    razon_social VARCHAR(255) NOT NULL,
    nombre_comercial VARCHAR(255) NULL,
    alias_es VARCHAR(255) NOT NULL,
    alias_en VARCHAR(255) NOT NULL,
    dominio_oficial VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_organizacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expediente (
    id_expediente INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_organizacion INT UNSIGNED NOT NULL,
    cliente VARCHAR(255) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    oferta VARCHAR(500) NOT NULL,
    objetivo TEXT NOT NULL,
    sector VARCHAR(150) NOT NULL,
    ruta_activa ENUM('R00', 'R01') NOT NULL DEFAULT 'R00',
    hito_activo ENUM(
        'R00_pendiente',
        'R00_cumplido',
        'R01_pendiente',
        'R01_cumplido'
    ) NOT NULL DEFAULT 'R00_pendiente',
    profundidad ENUM('estandar_9_celdas') NOT NULL DEFAULT 'estandar_9_celdas',
    modo ENUM('desde_cero') NOT NULL DEFAULT 'desde_cero',
    formato_reporte ENUM('pdf') NOT NULL DEFAULT 'pdf',
    notas TEXT NULL,
    ultima_modificacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_expediente),
    KEY ix_expediente_organizacion (id_organizacion),
    CONSTRAINT fk_expediente_organizacion
        FOREIGN KEY (id_organizacion)
        REFERENCES organizacion (id_organizacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuente (
    id_fuente INT UNSIGNED NOT NULL AUTO_INCREMENT,
    url_o_documento VARCHAR(1000) NOT NULL,
    autor VARCHAR(255) NULL,
    seccion VARCHAR(500) NULL,
    fecha_consulta DATE NOT NULL,
    fecha_dato DATE NULL,
    tipo_fuente ENUM('oficial_cliente', 'publica', 'interna_preverix') NOT NULL,
    es_simulada TINYINT(1) NOT NULL DEFAULT 0,
    codigo_demo VARCHAR(32) NULL,
    id_expediente INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_fuente),
    UNIQUE KEY uq_fuente_codigo_demo (codigo_demo),
    UNIQUE KEY uq_fuente_expediente (id_fuente, id_expediente),
    KEY ix_fuente_expediente (id_expediente),
    CONSTRAINT chk_fuente_flag CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_fuente_demo CHECK (
        (es_simulada = 0 AND codigo_demo IS NULL)
        OR
        (es_simulada = 1 AND codigo_demo IS NOT NULL AND BINARY codigo_demo LIKE 'DEMO-%')
    ),
    CONSTRAINT chk_fuente_oficial_real CHECK (
        tipo_fuente <> 'oficial_cliente' OR es_simulada = 0
    ),
    CONSTRAINT fk_fuente_expediente
        FOREIGN KEY (id_expediente)
        REFERENCES expediente (id_expediente)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sede (
    id_sede INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_organizacion INT UNSIGNED NOT NULL,
    nombre_sede VARCHAR(255) NOT NULL,
    tipo_sede VARCHAR(100) NULL,
    id_fuente_registro INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_sede),
    UNIQUE KEY uq_sede_organizacion (id_sede, id_organizacion),
    KEY ix_sede_organizacion (id_organizacion),
    KEY ix_sede_fuente (id_fuente_registro),
    CONSTRAINT fk_sede_organizacion
        FOREIGN KEY (id_organizacion)
        REFERENCES organizacion (id_organizacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_sede_fuente
        FOREIGN KEY (id_fuente_registro)
        REFERENCES fuente (id_fuente)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cargo (
    id_cargo INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_organizacion INT UNSIGNED NOT NULL,
    id_sede INT UNSIGNED NULL,
    titulo_original VARCHAR(255) NOT NULL,
    idioma_titulo VARCHAR(20) NOT NULL,
    titulo_es VARCHAR(255) NULL,
    familia_funcional ENUM(
        'compras_bienes',
        'contratos',
        'materiales_almacenes'
    ) NOT NULL,
    nivel_jerarquico ENUM(
        'gerencia',
        'jefatura_superintendencia',
        'profesional'
    ) NOT NULL,
    es_simulada TINYINT(1) NOT NULL DEFAULT 0,
    codigo_demo VARCHAR(32) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_cargo),
    UNIQUE KEY uq_cargo_codigo_demo (codigo_demo),
    UNIQUE KEY uq_cargo_organizacion (id_cargo, id_organizacion),
    KEY ix_cargo_organizacion (id_organizacion),
    KEY ix_cargo_sede_organizacion (id_sede, id_organizacion),
    KEY ix_cargo_filtros (familia_funcional, nivel_jerarquico),
    CONSTRAINT chk_cargo_flag CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_cargo_demo CHECK (
        (es_simulada = 0 AND codigo_demo IS NULL)
        OR
        (es_simulada = 1 AND codigo_demo IS NOT NULL AND BINARY codigo_demo LIKE 'DEMO-%')
    ),
    CONSTRAINT fk_cargo_organizacion
        FOREIGN KEY (id_organizacion)
        REFERENCES organizacion (id_organizacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_cargo_sede_organizacion
        FOREIGN KEY (id_sede, id_organizacion)
        REFERENCES sede (id_sede, id_organizacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE persona (
    id_persona INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre_completo VARCHAR(255) NOT NULL,
    es_simulada TINYINT(1) NOT NULL DEFAULT 0,
    identificador VARCHAR(20) NULL,
    atestacion_origen TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_persona),
    UNIQUE KEY uq_persona_identificador (identificador),
    CONSTRAINT chk_persona_flag CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_persona_demo CHECK (
        (es_simulada = 0 AND identificador IS NULL)
        OR
        (
            es_simulada = 1
            AND identificador IS NOT NULL
            AND BINARY identificador REGEXP '^DEMO-[0-9]{3}$'
            AND BINARY nombre_completo REGEXP '^Persona Simulada [0-9]{2}$'
        )
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vinculo (
    id_vinculo INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_persona INT UNSIGNED NOT NULL,
    id_organizacion INT UNSIGNED NOT NULL,
    id_sede INT UNSIGNED NULL,
    id_cargo INT UNSIGNED NULL,
    es_simulada TINYINT(1) NOT NULL DEFAULT 0,
    codigo_demo VARCHAR(32) NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    estado_vinculo ENUM('activo', 'inactivo', 'desconocido') NOT NULL DEFAULT 'desconocido',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_vinculo),
    UNIQUE KEY uq_vinculo_codigo_demo (codigo_demo),
    KEY ix_vinculo_persona (id_persona),
    KEY ix_vinculo_organizacion (id_organizacion),
    KEY ix_vinculo_sede_organizacion (id_sede, id_organizacion),
    KEY ix_vinculo_cargo_organizacion (id_cargo, id_organizacion),
    CONSTRAINT chk_vinculo_flag CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_vinculo_demo CHECK (
        (es_simulada = 0 AND codigo_demo IS NULL)
        OR
        (es_simulada = 1 AND codigo_demo IS NOT NULL AND BINARY codigo_demo LIKE 'DEMO-%')
    ),
    CONSTRAINT chk_vinculo_fechas CHECK (
        fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_fin >= fecha_inicio
    ),
    CONSTRAINT fk_vinculo_persona
        FOREIGN KEY (id_persona)
        REFERENCES persona (id_persona)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculo_organizacion
        FOREIGN KEY (id_organizacion)
        REFERENCES organizacion (id_organizacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculo_sede_organizacion
        FOREIGN KEY (id_sede, id_organizacion)
        REFERENCES sede (id_sede, id_organizacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vinculo_cargo_organizacion
        FOREIGN KEY (id_cargo, id_organizacion)
        REFERENCES cargo (id_cargo, id_organizacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celda_matriz (
    id_celda INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_expediente INT UNSIGNED NOT NULL,
    familia_funcional ENUM(
        'compras_bienes',
        'contratos',
        'materiales_almacenes'
    ) NOT NULL,
    nivel_jerarquico ENUM(
        'gerencia',
        'jefatura_superintendencia',
        'profesional'
    ) NOT NULL,
    aplicable TINYINT(1) NOT NULL DEFAULT 1,
    prioridad ENUM('P1', 'P2') NULL,
    estado_investigacion ENUM(
        'vacia',
        'con_evidencia',
        'en_conflicto',
        'solo_sugerencias'
    ) NOT NULL DEFAULT 'vacia',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_celda),
    UNIQUE KEY uq_celda_expediente (id_celda, id_expediente),
    UNIQUE KEY uq_celda_matriz (id_expediente, familia_funcional, nivel_jerarquico),
    KEY ix_celda_expediente (id_expediente),
    CONSTRAINT chk_celda_aplicable CHECK (aplicable IN (0, 1)),
    CONSTRAINT fk_celda_expediente
        FOREIGN KEY (id_expediente)
        REFERENCES expediente (id_expediente)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion (
    id_afirmacion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_afirmacion_raiz BINARY(16) NOT NULL,
    id_afirmacion_raiz_referencia BIGINT UNSIGNED NULL,
    id_fuente INT UNSIGNED NOT NULL,
    id_expediente INT UNSIGNED NOT NULL,
    sujeto VARCHAR(255) NOT NULL,
    tipo_sujeto ENUM('organizacion', 'sede', 'cargo', 'persona', 'vinculo') NOT NULL,
    id_sujeto INT UNSIGNED NOT NULL,
    atributo VARCHAR(255) NOT NULL,
    valor TEXT NOT NULL,
    cita_literal TEXT NOT NULL,
    id_estado_evidencia TINYINT UNSIGNED NOT NULL,
    id_estado_vigencia TINYINT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    es_historico TINYINT(1) NOT NULL DEFAULT 0,
    raiz_actual_unica BINARY(16)
        GENERATED ALWAYS AS (
            CASE
                WHEN es_historico = 0 THEN id_afirmacion_raiz
                ELSE NULL
            END
        ) PERSISTENT,
    atestacion_usuario TEXT NULL,
    usuario_atestacion VARCHAR(255) NULL,
    fecha_atestacion DATETIME NULL,
    id_celda INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_afirmacion),
    UNIQUE KEY uq_afirmacion_raiz_version (id_afirmacion_raiz, version),
    UNIQUE KEY uq_afirmacion_raiz_actual (raiz_actual_unica),
    KEY ix_afirmacion_fuente_expediente (id_fuente, id_expediente),
    KEY ix_afirmacion_expediente_actual (id_expediente, es_historico),
    KEY ix_afirmacion_sujeto (tipo_sujeto, id_sujeto),
    KEY ix_afirmacion_estado (id_estado_evidencia, id_estado_vigencia),
    KEY ix_afirmacion_celda_expediente (id_celda, id_expediente),
    CONSTRAINT chk_afirmacion_version CHECK (
        version >= 1
        AND es_historico IN (0, 1)
        AND (
            (version = 1 AND id_afirmacion_raiz_referencia IS NULL)
            OR
            (version > 1 AND id_afirmacion_raiz_referencia IS NOT NULL)
        )
    ),
    CONSTRAINT fk_afirmacion_raiz
        FOREIGN KEY (id_afirmacion_raiz_referencia)
        REFERENCES afirmacion (id_afirmacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_fuente_expediente
        FOREIGN KEY (id_fuente, id_expediente)
        REFERENCES fuente (id_fuente, id_expediente)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_expediente
        FOREIGN KEY (id_expediente)
        REFERENCES expediente (id_expediente)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_estado_evidencia
        FOREIGN KEY (id_estado_evidencia)
        REFERENCES cat_estado_evidencia (id_estado_evidencia)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_estado_vigencia
        FOREIGN KEY (id_estado_vigencia)
        REFERENCES cat_estado_vigencia (id_estado_vigencia)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_afirmacion_celda_expediente
        FOREIGN KEY (id_celda, id_expediente)
        REFERENCES celda_matriz (id_celda, id_expediente)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accion_r01 (
    id_accion INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_expediente INT UNSIGNED NOT NULL,
    id_celda INT UNSIGNED NULL,
    id_cargo INT UNSIGNED NULL,
    paso VARCHAR(500) NOT NULL,
    canal VARCHAR(255) NULL,
    pertinencia VARCHAR(100) NOT NULL,
    confianza VARCHAR(100) NOT NULL,
    id_afirmacion_sustento BIGINT UNSIGNED NULL,
    estado_accion ENUM(
        'pendiente',
        'en_gestion',
        'completado',
        'bloqueado',
        'no_requerido'
    ) NOT NULL DEFAULT 'pendiente',
    fecha_objetivo DATE NULL,
    responsable VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_accion),
    KEY ix_accion_expediente (id_expediente),
    KEY ix_accion_celda_expediente (id_celda, id_expediente),
    KEY ix_accion_cargo (id_cargo),
    KEY ix_accion_afirmacion (id_afirmacion_sustento),
    CONSTRAINT fk_accion_expediente
        FOREIGN KEY (id_expediente)
        REFERENCES expediente (id_expediente)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_accion_celda_expediente
        FOREIGN KEY (id_celda, id_expediente)
        REFERENCES celda_matriz (id_celda, id_expediente)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_accion_cargo
        FOREIGN KEY (id_cargo)
        REFERENCES cargo (id_cargo)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_accion_afirmacion
        FOREIGN KEY (id_afirmacion_sustento)
        REFERENCES afirmacion (id_afirmacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER //

CREATE TRIGGER trg_cat_estado_evidencia_before_update
BEFORE UPDATE ON cat_estado_evidencia
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El catálogo de evidencia es inmutable';
END//

CREATE TRIGGER trg_cat_estado_evidencia_before_delete
BEFORE DELETE ON cat_estado_evidencia
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El catálogo de evidencia es inmutable';
END//

CREATE TRIGGER trg_cat_estado_vigencia_before_update
BEFORE UPDATE ON cat_estado_vigencia
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El catálogo de vigencia es inmutable';
END//

CREATE TRIGGER trg_cat_estado_vigencia_before_delete
BEFORE DELETE ON cat_estado_vigencia
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El catálogo de vigencia es inmutable';
END//

CREATE TRIGGER trg_sede_before_insert
BEFORE INSERT ON sede
FOR EACH ROW
BEGIN
    DECLARE v_valid_source INT DEFAULT 0;

    SELECT COUNT(*)
      INTO v_valid_source
      FROM fuente f
      INNER JOIN expediente e ON e.id_expediente = f.id_expediente
     WHERE f.id_fuente = NEW.id_fuente_registro
       AND f.tipo_fuente = 'oficial_cliente'
       AND f.es_simulada = 0
       AND e.id_organizacion = NEW.id_organizacion;

    IF v_valid_source <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La sede requiere fuente oficial real de su organización';
    END IF;
END//

CREATE TRIGGER trg_sede_before_update
BEFORE UPDATE ON sede
FOR EACH ROW
BEGIN
    DECLARE v_valid_source INT DEFAULT 0;

    SELECT COUNT(*)
      INTO v_valid_source
      FROM fuente f
      INNER JOIN expediente e ON e.id_expediente = f.id_expediente
     WHERE f.id_fuente = NEW.id_fuente_registro
       AND f.tipo_fuente = 'oficial_cliente'
       AND f.es_simulada = 0
       AND e.id_organizacion = NEW.id_organizacion;

    IF v_valid_source <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La sede requiere fuente oficial real de su organización';
    END IF;

    IF (
        NOT (NEW.id_sede <=> OLD.id_sede)
        OR NOT (NEW.id_fuente_registro <=> OLD.id_fuente_registro)
    ) AND EXISTS (
        SELECT 1
          FROM afirmacion a
         WHERE a.tipo_sujeto = 'sede'
           AND a.id_sujeto = OLD.id_sede
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar ID o fuente de sede referida por afirmaciones';
    END IF;
END//

CREATE TRIGGER trg_vinculo_before_insert
BEFORE INSERT ON vinculo
FOR EACH ROW
BEGIN
    DECLARE v_persona_simulada TINYINT DEFAULT 0;
    DECLARE v_cargo_simulado TINYINT DEFAULT 0;

    SELECT COALESCE(MAX(es_simulada), 0)
      INTO v_persona_simulada
      FROM persona
     WHERE id_persona = NEW.id_persona;

    IF NEW.id_cargo IS NOT NULL THEN
        SELECT COALESCE(MAX(es_simulada), 0)
          INTO v_cargo_simulado
          FROM cargo
         WHERE id_cargo = NEW.id_cargo;
    END IF;

    IF (v_persona_simulada = 1 OR v_cargo_simulado = 1)
       AND NEW.es_simulada <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un vínculo con persona o cargo simulado no puede ser real';
    END IF;
END//

CREATE TRIGGER trg_vinculo_before_update
BEFORE UPDATE ON vinculo
FOR EACH ROW
BEGIN
    DECLARE v_persona_simulada TINYINT DEFAULT 0;
    DECLARE v_cargo_simulado TINYINT DEFAULT 0;

    SELECT COALESCE(MAX(es_simulada), 0)
      INTO v_persona_simulada
      FROM persona
     WHERE id_persona = NEW.id_persona;

    IF NEW.id_cargo IS NOT NULL THEN
        SELECT COALESCE(MAX(es_simulada), 0)
          INTO v_cargo_simulado
          FROM cargo
         WHERE id_cargo = NEW.id_cargo;
    END IF;

    IF (v_persona_simulada = 1 OR v_cargo_simulado = 1)
       AND NEW.es_simulada <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un vínculo con persona o cargo simulado no puede ser real';
    END IF;

    IF (
        NOT (NEW.es_simulada <=> OLD.es_simulada)
        OR NOT (NEW.codigo_demo <=> OLD.codigo_demo)
        OR NOT (NEW.id_vinculo <=> OLD.id_vinculo)
    ) AND EXISTS (
        SELECT 1
          FROM afirmacion a
         WHERE a.tipo_sujeto = 'vinculo'
           AND a.id_sujeto = OLD.id_vinculo
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar simulación o ID de vínculo referido por afirmaciones';
    END IF;
END//

CREATE TRIGGER trg_persona_before_update
BEFORE UPDATE ON persona
FOR EACH ROW
BEGIN
    IF (
        NOT (NEW.es_simulada <=> OLD.es_simulada)
        OR NOT (NEW.identificador <=> OLD.identificador)
        OR NOT (NEW.id_persona <=> OLD.id_persona)
    ) AND (
        EXISTS (
            SELECT 1
              FROM afirmacion a
             WHERE a.tipo_sujeto = 'persona'
               AND a.id_sujeto = OLD.id_persona
        )
        OR EXISTS (
            SELECT 1
              FROM vinculo v
             WHERE v.id_persona = OLD.id_persona
        )
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar la simulación de una persona referenciada';
    END IF;
END//

CREATE TRIGGER trg_persona_before_delete
BEFORE DELETE ON persona
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
          FROM afirmacion a
         WHERE a.tipo_sujeto = 'persona'
           AND a.id_sujeto = OLD.id_persona
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede borrar una persona referida por afirmaciones';
    END IF;
END//

CREATE TRIGGER trg_cargo_before_update
BEFORE UPDATE ON cargo
FOR EACH ROW
BEGIN
    IF (
        NOT (NEW.es_simulada <=> OLD.es_simulada)
        OR NOT (NEW.codigo_demo <=> OLD.codigo_demo)
        OR NOT (NEW.id_cargo <=> OLD.id_cargo)
    ) AND (
        EXISTS (
            SELECT 1
              FROM afirmacion a
             WHERE a.tipo_sujeto = 'cargo'
               AND a.id_sujeto = OLD.id_cargo
        )
        OR EXISTS (
            SELECT 1
              FROM vinculo v
             WHERE v.id_cargo = OLD.id_cargo
        )
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar la simulación de un cargo referenciado';
    END IF;
END//

CREATE TRIGGER trg_cargo_before_delete
BEFORE DELETE ON cargo
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
          FROM afirmacion a
         WHERE a.tipo_sujeto = 'cargo'
           AND a.id_sujeto = OLD.id_cargo
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede borrar un cargo referido por afirmaciones';
    END IF;
END//

CREATE TRIGGER trg_fuente_before_update
BEFORE UPDATE ON fuente
FOR EACH ROW
BEGIN
    IF (
        NOT (NEW.es_simulada <=> OLD.es_simulada)
        OR NOT (NEW.codigo_demo <=> OLD.codigo_demo)
    ) AND (
        EXISTS (
            SELECT 1
              FROM afirmacion a
             WHERE a.id_fuente = OLD.id_fuente
        )
        OR EXISTS (
            SELECT 1
              FROM sede s
             WHERE s.id_fuente_registro = OLD.id_fuente
        )
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar la simulación de una fuente referenciada';
    END IF;
END//

CREATE TRIGGER trg_sede_before_delete
BEFORE DELETE ON sede
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
          FROM afirmacion a
         WHERE a.tipo_sujeto = 'sede'
           AND a.id_sujeto = OLD.id_sede
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede borrar una sede referida por afirmaciones';
    END IF;
END//

CREATE TRIGGER trg_vinculo_before_delete
BEFORE DELETE ON vinculo
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1
          FROM afirmacion a
         WHERE a.tipo_sujeto = 'vinculo'
           AND a.id_sujeto = OLD.id_vinculo
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede borrar un vínculo referido por afirmaciones';
    END IF;
END//

CREATE TRIGGER trg_afirmacion_before_insert
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
    DECLARE v_cantidad INT DEFAULT 0;
    DECLARE v_sujeto_valido INT DEFAULT 0;
    DECLARE v_persona_simulada TINYINT DEFAULT 0;
    DECLARE v_fuente_simulada TINYINT DEFAULT 0;
    DECLARE v_raiz_existe INT DEFAULT 0;
    DECLARE v_version_max INT DEFAULT 0;
    DECLARE v_raiz_referencia BINARY(16);
    DECLARE v_tipo_sujeto_referencia VARCHAR(20);
    DECLARE v_id_sujeto_referencia INT UNSIGNED;
    DECLARE v_atributo_referencia VARCHAR(255);

    SELECT COUNT(*) INTO v_cantidad FROM cat_estado_evidencia;
    IF v_cantidad <> 7 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Debe cargarse el catálogo completo de siete estados de evidencia';
    END IF;

    SELECT COUNT(*) INTO v_cantidad FROM cat_estado_vigencia;
    IF v_cantidad <> 3 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Debe cargarse el catálogo completo de tres estados de vigencia';
    END IF;

    IF NEW.es_historico <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una afirmación nueva debe ser la versión actual';
    END IF;

    IF NEW.version = 1 THEN
        IF NEW.id_afirmacion_raiz_referencia IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La primera versión no debe tener referencia de raíz';
        END IF;

        SELECT COUNT(*)
          INTO v_raiz_existe
          FROM afirmacion
         WHERE id_afirmacion_raiz = NEW.id_afirmacion_raiz;

        IF v_raiz_existe <> 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La versión 1 debe iniciar un historial nuevo';
        END IF;
    ELSE
        IF NEW.id_afirmacion_raiz_referencia IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Las versiones posteriores requieren una raíz existente';
        END IF;

        SELECT COUNT(*)
          INTO v_raiz_existe
          FROM afirmacion
         WHERE id_afirmacion = NEW.id_afirmacion_raiz_referencia
           AND version = 1;

        IF v_raiz_existe <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La referencia de raíz debe apuntar a la versión 1';
        END IF;

        SELECT id_afirmacion_raiz, tipo_sujeto, id_sujeto, atributo
          INTO v_raiz_referencia, v_tipo_sujeto_referencia,
               v_id_sujeto_referencia, v_atributo_referencia
          FROM afirmacion
         WHERE id_afirmacion = NEW.id_afirmacion_raiz_referencia
           AND version = 1;

        IF NOT (NEW.id_afirmacion_raiz <=> v_raiz_referencia) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La versión debe conservar la raíz binaria de la versión 1';
        END IF;

        IF NEW.tipo_sujeto <> v_tipo_sujeto_referencia
           OR NEW.id_sujeto <> v_id_sujeto_referencia
           OR NEW.atributo <> v_atributo_referencia THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una versión debe conservar sujeto y atributo de la versión 1';
        END IF;

        SELECT COALESCE(MAX(version), 0)
          INTO v_version_max
          FROM afirmacion
         WHERE id_afirmacion_raiz = NEW.id_afirmacion_raiz;

        IF NEW.version <> v_version_max + 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La nueva versión debe ser consecutiva';
        END IF;
    END IF;

    SET v_sujeto_valido = 0;

    IF NEW.tipo_sujeto = 'organizacion' THEN
        SELECT COUNT(*)
          INTO v_sujeto_valido
          FROM organizacion o
          INNER JOIN expediente e ON e.id_organizacion = o.id_organizacion
         WHERE o.id_organizacion = NEW.id_sujeto
           AND e.id_expediente = NEW.id_expediente;
    ELSEIF NEW.tipo_sujeto = 'sede' THEN
        SELECT COUNT(*)
          INTO v_sujeto_valido
          FROM sede s
          INNER JOIN expediente e ON e.id_organizacion = s.id_organizacion
         WHERE s.id_sede = NEW.id_sujeto
           AND e.id_expediente = NEW.id_expediente;
    ELSEIF NEW.tipo_sujeto = 'cargo' THEN
        SELECT COUNT(*)
          INTO v_sujeto_valido
          FROM cargo c
          INNER JOIN expediente e ON e.id_organizacion = c.id_organizacion
         WHERE c.id_cargo = NEW.id_sujeto
           AND e.id_expediente = NEW.id_expediente;
    ELSEIF NEW.tipo_sujeto = 'persona' THEN
        SELECT COUNT(*), COALESCE(MAX(es_simulada), 0)
          INTO v_sujeto_valido, v_persona_simulada
          FROM persona
         WHERE id_persona = NEW.id_sujeto;
    ELSEIF NEW.tipo_sujeto = 'vinculo' THEN
        SELECT COUNT(*)
          INTO v_sujeto_valido
          FROM vinculo v
          INNER JOIN expediente e ON e.id_organizacion = v.id_organizacion
         WHERE v.id_vinculo = NEW.id_sujeto
           AND e.id_expediente = NEW.id_expediente;
    END IF;

    IF v_sujeto_valido <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'tipo_sujeto e id_sujeto no identifican una entidad existente del expediente';
    END IF;

    IF NEW.tipo_sujeto = 'persona' AND v_persona_simulada = 1 THEN
        SELECT COALESCE(MAX(es_simulada), 0)
          INTO v_fuente_simulada
          FROM fuente
         WHERE id_fuente = NEW.id_fuente;

        IF v_fuente_simulada <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una afirmación sobre persona simulada requiere fuente simulada';
        END IF;
    END IF;
END//

CREATE TRIGGER trg_afirmacion_before_update
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
    IF NOT (
        OLD.es_historico = 0
        AND NEW.es_historico = 1
        AND (NEW.id_afirmacion <=> OLD.id_afirmacion)
        AND (NEW.id_afirmacion_raiz <=> OLD.id_afirmacion_raiz)
        AND (NEW.id_afirmacion_raiz_referencia <=> OLD.id_afirmacion_raiz_referencia)
        AND (NEW.id_fuente <=> OLD.id_fuente)
        AND (NEW.id_expediente <=> OLD.id_expediente)
        AND (NEW.sujeto <=> OLD.sujeto)
        AND (NEW.tipo_sujeto <=> OLD.tipo_sujeto)
        AND (NEW.id_sujeto <=> OLD.id_sujeto)
        AND (NEW.atributo <=> OLD.atributo)
        AND (NEW.valor <=> OLD.valor)
        AND (NEW.cita_literal <=> OLD.cita_literal)
        AND (NEW.id_estado_evidencia <=> OLD.id_estado_evidencia)
        AND (NEW.id_estado_vigencia <=> OLD.id_estado_vigencia)
        AND (NEW.version <=> OLD.version)
        AND (NEW.atestacion_usuario <=> OLD.atestacion_usuario)
        AND (NEW.usuario_atestacion <=> OLD.usuario_atestacion)
        AND (NEW.fecha_atestacion <=> OLD.fecha_atestacion)
        AND (NEW.id_celda <=> OLD.id_celda)
        AND (NEW.created_at <=> OLD.created_at)
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El contenido de una versión es inmutable; solo se permite marcarla histórica';
    END IF;
END//

DELIMITER ;
