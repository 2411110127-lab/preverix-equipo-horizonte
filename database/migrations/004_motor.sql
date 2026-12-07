-- D4-1: aplicar una sola vez, después de schema.sql y seed.sql.
-- Mantiene intactos los datos Día 3. Fuentes simuladas separan escenario y realidad.
ALTER TABLE fuente MODIFY tipo_fuente ENUM('oficial_cliente','publica','interna_preverix','declaracion_profesional','tercero') NOT NULL;
ALTER TABLE fuente DROP CONSTRAINT chk_fuente_oficial_real;
ALTER TABLE persona DROP CONSTRAINT chk_persona_demo;
ALTER TABLE persona ADD CONSTRAINT chk_persona_demo CHECK (
 (es_simulada=0 AND identificador IS NULL) OR
 (es_simulada=1 AND identificador IS NOT NULL AND BINARY identificador REGEXP '^DEMO-[0-9]{3}$'
 AND (BINARY nombre_completo REGEXP '^Persona Simulada [0-9]{2}$' OR BINARY nombre_completo REGEXP '^DEMO [[:alpha:]ÁÉÍÓÚÜÑáéíóúüñ .-]+$'))
);
CREATE TABLE motor_fuente (
 id_fuente INT UNSIGNED PRIMARY KEY,
 texto MEDIUMTEXT NOT NULL,
 texto_hash CHAR(64) NOT NULL,
 vigencia_revisada TINYINT NOT NULL DEFAULT 0 CHECK(vigencia_revisada IN(0,1)),
 FOREIGN KEY(id_fuente) REFERENCES fuente(id_fuente) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE motor_ejecucion (
 id_ejecucion BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_fuente INT UNSIGNED NOT NULL,
 proveedor VARCHAR(30) NOT NULL,
 modelo VARCHAR(150) NOT NULL,
 prompt_version VARCHAR(50) NOT NULL,
 intentos TINYINT NOT NULL,
 propuestas INT NOT NULL DEFAULT 0,
 aceptadas INT NOT NULL DEFAULT 0,
 duplicadas INT NOT NULL DEFAULT 0,
 descartadas INT NOT NULL DEFAULT 0,
 estado VARCHAR(30) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(id_fuente) REFERENCES fuente(id_fuente) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE motor_descarte (
 id_descarte BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_ejecucion BIGINT UNSIGNED NOT NULL,
 candidato_json MEDIUMTEXT NULL,
 regla VARCHAR(10) NOT NULL,
 motivo VARCHAR(500) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(id_ejecucion) REFERENCES motor_ejecucion(id_ejecucion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE motor_idempotencia (
 clave CHAR(64) PRIMARY KEY,
 id_fuente INT UNSIGNED NOT NULL,
 id_afirmacion BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY(id_fuente) REFERENCES fuente(id_fuente),
 FOREIGN KEY(id_afirmacion) REFERENCES afirmacion(id_afirmacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Contexto de entidad por fuente: evita atribuir una entidad hipotética a otra fuente.
CREATE TABLE motor_entidad (
 id_fuente INT UNSIGNED NOT NULL,
 tipo VARCHAR(20) NOT NULL,
 nombre_hash CHAR(64) NOT NULL,
 id_entidad INT UNSIGNED NOT NULL,
 PRIMARY KEY(id_fuente,tipo,nombre_hash),
 FOREIGN KEY(id_fuente) REFERENCES fuente(id_fuente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DELIMITER //
CREATE TRIGGER trg_motor_fuente_inmutable BEFORE UPDATE ON fuente FOR EACH ROW
BEGIN
 IF EXISTS(SELECT 1 FROM motor_fuente WHERE id_fuente=OLD.id_fuente)
 AND (NOT(NEW.tipo_fuente <=> OLD.tipo_fuente) OR NOT(NEW.es_simulada <=> OLD.es_simulada)
 OR NOT(NEW.fecha_dato <=> OLD.fecha_dato) OR NOT(NEW.id_expediente <=> OLD.id_expediente)) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fuente del motor inmutable: registra una nueva fuente para cambiar su contexto';
 END IF;
END//
CREATE TRIGGER trg_motor_texto_inmutable BEFORE UPDATE ON motor_fuente FOR EACH ROW
BEGIN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El texto fuente del motor es inmutable; registra una nueva fuente';
END//
DELIMITER ;
