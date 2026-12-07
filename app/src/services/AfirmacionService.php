<?php
declare(strict_types=1);

final class AfirmacionConflictException extends RuntimeException
{
}

final class AfirmacionRootException extends RuntimeException
{
}

final class AfirmacionService
{
    private Closure $rootGenerator;

    public function __construct(?callable $rootGenerator = null)
    {
        $this->rootGenerator = $rootGenerator === null
            ? static function (int $length): string {
                return random_bytes($length);
            }
            : Closure::fromCallable($rootGenerator);
    }

    public function insert(
        PDO $pdo,
        int $organizationId,
        int $expedienteId,
        array $input
    ): array {
        $validated = AfirmacionValidator::validateNew(
            $pdo,
            $organizationId,
            $expedienteId,
            $input
        );
        $root = $this->generateRoot();
        $insert = $pdo->prepare(
            'INSERT INTO afirmacion
                (id_afirmacion_raiz, id_afirmacion_raiz_referencia,
                 id_fuente, id_expediente, sujeto, tipo_sujeto, id_sujeto,
                 atributo, valor, cita_literal, id_estado_evidencia,
                 id_estado_vigencia, version, es_historico,
                 atestacion_usuario, usuario_atestacion, fecha_atestacion, id_celda)
             VALUES
                (:root, :root_version_id, :source_id, :expediente_id, :subject_label,
                 :subject_type, :subject_id, :attribute, :value, :citation,
                 :evidence_id, :validity_id, :new_version, 0,
                 :attestation, :attester,
                 CASE WHEN :has_attestation = 1 THEN CURRENT_TIMESTAMP ELSE NULL END,
                 :cell_id)'
        );
        $insert->execute(self::insertParameters($root, $expedienteId, $validated, null));

        return [
            'id_afirmacion' => (int) $pdo->lastInsertId(),
            'tipo_sujeto' => $validated['tipo_sujeto'],
            'id_sujeto' => $validated['id_sujeto'],
        ];
    }

    public function findForCorrection(PDO $pdo, int $expedienteId, int $assertionId): ?array
    {
        $rootQuery = $pdo->prepare(
            'SELECT id_afirmacion_raiz
             FROM afirmacion
             WHERE id_afirmacion = :assertion_id
               AND id_expediente = :expediente_id'
        );
        $rootQuery->execute([
            'assertion_id' => $assertionId,
            'expediente_id' => $expedienteId,
        ]);
        $root = $rootQuery->fetchColumn();
        if ($root === false) {
            return null;
        }

        $currentQuery = $pdo->prepare(
            'SELECT a.id_afirmacion, a.id_afirmacion_raiz, a.id_expediente,
                    a.id_fuente, a.sujeto, a.tipo_sujeto, a.id_sujeto,
                    a.atributo, a.valor, a.cita_literal, a.version,
                    a.id_estado_evidencia, a.id_estado_vigencia, a.es_historico,
                    a.atestacion_usuario, a.usuario_atestacion, a.id_celda,
                    ee.codigo AS evidencia_codigo,
                    ev.codigo AS vigencia_codigo
             FROM afirmacion a
             INNER JOIN cat_estado_evidencia ee
                ON ee.id_estado_evidencia = a.id_estado_evidencia
             INNER JOIN cat_estado_vigencia ev
                ON ev.id_estado_vigencia = a.id_estado_vigencia
             WHERE a.id_afirmacion_raiz = :root
               AND a.id_expediente = :expediente_id
               AND a.es_historico = 0'
        );
        $currentQuery->execute([
            'root' => $root,
            'expediente_id' => $expedienteId,
        ]);
        $current = $currentQuery->fetch();
        if ($current === false) {
            return null;
        }
        $current['id_organizacion'] = self::organizationIdForExpediente($pdo, $expedienteId);
        return $current;
    }

    public function correct(
        PDO $pdo,
        int $organizationId,
        int $expedienteId,
        int $assertionId,
        int $expectedVersion,
        array $input
    ): int {
        $pdo->beginTransaction();

        try {
            $lock = $pdo->prepare(
                'SELECT a.id_afirmacion, a.id_afirmacion_raiz,
                        a.id_expediente, a.sujeto, a.tipo_sujeto, a.id_sujeto,
                        a.atributo, a.version, a.es_historico, a.id_fuente,
                        a.id_celda
                 FROM afirmacion a
                 WHERE a.id_afirmacion = :assertion_id
                   AND a.id_expediente = :expediente_id
                 FOR UPDATE'
            );
            $lock->execute([
                'assertion_id' => $assertionId,
                'expediente_id' => $expedienteId,
            ]);
            $current = $lock->fetch();
            if ($current === false) {
                throw new AfirmacionConflictException('La versión ya no está disponible. Recarga el detalle.');
            }
            if ((int) $current['es_historico'] !== 0 || (int) $current['version'] !== $expectedVersion) {
                throw new AfirmacionConflictException('La afirmación cambió desde que abriste el formulario. Recarga la versión actual.');
            }

            $current['id_organizacion'] = $organizationId;
            $validated = AfirmacionValidator::validateRevision(
                $pdo,
                $expedienteId,
                $current,
                $input
            );

            $root = $current['id_afirmacion_raiz'];
            if (!is_string($root) || strlen($root) !== 16) {
                throw new RuntimeException('La raíz almacenada no tiene un formato binario válido.');
            }

            $rootVersionQuery = $pdo->prepare(
                'SELECT id_afirmacion
                 FROM afirmacion
                 WHERE id_afirmacion_raiz = :root
                   AND id_expediente = :expediente_id
                   AND version = 1'
            );
            $rootVersionQuery->execute([
                'root' => $root,
                'expediente_id' => $expedienteId,
            ]);
            $rootVersionId = $rootVersionQuery->fetchColumn();
            if ($rootVersionId === false) {
                throw new RuntimeException('No se encontró la versión inicial de esta afirmación.');
            }

            $markHistorical = $pdo->prepare(
                'UPDATE afirmacion
                 SET es_historico = 1
                 WHERE id_afirmacion = :assertion_id
                   AND id_expediente = :expediente_id
                   AND version = :expected_version
                   AND es_historico = 0'
            );
            $markHistorical->execute([
                'assertion_id' => $assertionId,
                'expediente_id' => $expedienteId,
                'expected_version' => $expectedVersion,
            ]);
            if ($markHistorical->rowCount() !== 1) {
                throw new AfirmacionConflictException('La afirmación cambió desde que abriste el formulario. Recarga la versión actual.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO afirmacion
                    (id_afirmacion_raiz, id_afirmacion_raiz_referencia,
                     id_fuente, id_expediente, sujeto, tipo_sujeto, id_sujeto,
                     atributo, valor, cita_literal, id_estado_evidencia,
                     id_estado_vigencia, version, es_historico,
                     atestacion_usuario, usuario_atestacion, fecha_atestacion, id_celda)
                 VALUES
                    (:root, :root_version_id, :source_id, :expediente_id,
                     :subject_label, :subject_type, :subject_id, :attribute,
                     :value, :citation, :evidence_id, :validity_id,
                     :new_version, 0, :attestation, :attester,
                     CASE WHEN :has_attestation = 1 THEN CURRENT_TIMESTAMP ELSE NULL END,
                     :cell_id)'
            );
            $newVersion = $expectedVersion + 1;
            $insert->execute(self::insertParameters(
                $root,
                $expedienteId,
                $validated,
                (int) $rootVersionId,
                $newVersion
            ));

            $newAssertionId = (int) $pdo->lastInsertId();
            $pdo->commit();
            return $newAssertionId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function generateRoot(): string
    {
        try {
            $root = ($this->rootGenerator)(16);
        } catch (Throwable $exception) {
            throw new AfirmacionRootException(
                'No se pudo generar la raíz de la afirmación.',
                0,
                $exception
            );
        }

        if (!is_string($root) || strlen($root) !== 16) {
            throw new AfirmacionRootException('El generador no devolvió una raíz de 16 bytes.');
        }
        return $root;
    }

    private static function insertParameters(
        string $root,
        int $expedienteId,
        array $values,
        ?int $rootVersionId,
        int $version = 1
    ): array {
        return [
            'root' => $root,
            'root_version_id' => $rootVersionId,
            'source_id' => $values['id_fuente'],
            'expediente_id' => $expedienteId,
            'subject_label' => $values['sujeto'],
            'subject_type' => $values['tipo_sujeto'],
            'subject_id' => $values['id_sujeto'],
            'attribute' => $values['atributo'],
            'value' => $values['valor'],
            'citation' => $values['cita_literal'],
            'evidence_id' => $values['id_estado_evidencia'],
            'validity_id' => $values['id_estado_vigencia'],
            'new_version' => $version,
            'attestation' => $values['atestacion_usuario'],
            'attester' => $values['usuario_atestacion'],
            'has_attestation' => $values['fecha_atestacion'] ? 1 : 0,
            'cell_id' => $values['id_celda'],
        ];
    }

    private static function organizationIdForExpediente(PDO $pdo, int $expedienteId): int
    {
        $statement = $pdo->prepare(
            'SELECT id_organizacion
             FROM expediente
             WHERE id_expediente = :expediente_id'
        );
        $statement->execute(['expediente_id' => $expedienteId]);
        $organizationId = $statement->fetchColumn();
        if ($organizationId === false) {
            throw new RuntimeException('No se encontró la organización del expediente.');
        }
        return (int) $organizationId;
    }
}
