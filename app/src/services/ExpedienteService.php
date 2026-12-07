<?php
declare(strict_types=1);

final class DuplicateExpedienteException extends RuntimeException
{
}

final class ExpedienteService
{
    public static function findSingleOrganization(PDO $pdo): array
    {
        $statement = $pdo->query(
            'SELECT id_organizacion, razon_social, nombre_comercial
             FROM organizacion
             ORDER BY id_organizacion
             LIMIT 2'
        );
        $organizations = $statement->fetchAll();

        if (count($organizations) !== 1) {
            throw new RuntimeException('La ficha requiere exactamente una organización configurada.');
        }

        return $organizations[0];
    }

    public static function findSingleForOrganization(PDO $pdo, int $organizationId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id_expediente, id_organizacion, cliente, pais, oferta, objetivo,
                    sector, ruta_activa, hito_activo, profundidad, modo,
                    formato_reporte, notas, ultima_modificacion, created_at
             FROM expediente
             WHERE id_organizacion = :organization_id
             ORDER BY id_expediente
             LIMIT 2'
        );
        $statement->execute(['organization_id' => $organizationId]);
        $records = $statement->fetchAll();

        if (count($records) > 1) {
            throw new RuntimeException('La base contiene más de un expediente para la organización.');
        }

        return $records[0] ?? null;
    }

    public static function create(PDO $pdo, int $organizationId, array $values): int
    {
        $pdo->beginTransaction();

        try {
            $lockOrganization = $pdo->prepare(
                'SELECT id_organizacion
                 FROM organizacion
                 WHERE id_organizacion = :organization_id
                 FOR UPDATE'
            );
            $lockOrganization->execute(['organization_id' => $organizationId]);
            if ($lockOrganization->fetchColumn() === false) {
                throw new RuntimeException('La organización seleccionada ya no existe.');
            }

            $findExisting = $pdo->prepare(
                'SELECT id_expediente
                 FROM expediente
                 WHERE id_organizacion = :organization_id
                 LIMIT 1'
            );
            $findExisting->execute(['organization_id' => $organizationId]);
            if ($findExisting->fetchColumn() !== false) {
                throw new DuplicateExpedienteException('Ya existe un expediente para esta organización.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO expediente
                    (id_organizacion, cliente, pais, oferta, objetivo, sector, ruta_activa,
                     hito_activo, profundidad, modo, formato_reporte, notas)
                 VALUES
                    (:organization_id, :cliente, :pais, :oferta, :objetivo, :sector, :route,
                     :milestone, :depth, :mode, :report_format, :notes)'
            );
            $insert->execute([
                'organization_id' => $organizationId,
                'cliente' => $values['cliente'],
                'pais' => $values['pais'],
                'oferta' => $values['oferta'],
                'objetivo' => $values['objetivo'],
                'sector' => $values['sector'],
                'route' => 'R00',
                'milestone' => 'R00_pendiente',
                'depth' => 'estandar_9_celdas',
                'mode' => 'desde_cero',
                'report_format' => 'pdf',
                'notes' => $values['notas'],
            ]);

            $expedienteId = (int) $pdo->lastInsertId();
            $pdo->commit();

            return $expedienteId;
        } catch (PDOException | RuntimeException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function update(
        PDO $pdo,
        int $organizationId,
        int $expedienteId,
        array $values
    ): void {
        $pdo->beginTransaction();

        try {
            $lockOrganization = $pdo->prepare(
                'SELECT id_organizacion
                 FROM organizacion
                 WHERE id_organizacion = :organization_id
                 FOR UPDATE'
            );
            $lockOrganization->execute(['organization_id' => $organizationId]);
            if ($lockOrganization->fetchColumn() === false) {
                throw new RuntimeException('La organización seleccionada ya no existe.');
            }

            $findRecord = $pdo->prepare(
                'SELECT id_expediente
                 FROM expediente
                 WHERE id_expediente = :expediente_id
                   AND id_organizacion = :organization_id
                 FOR UPDATE'
            );
            $findRecord->execute([
                'expediente_id' => $expedienteId,
                'organization_id' => $organizationId,
            ]);
            if ($findRecord->fetchColumn() === false) {
                throw new RuntimeException('El expediente seleccionado ya no existe.');
            }

            $update = $pdo->prepare(
                'UPDATE expediente
                 SET cliente = :cliente,
                     pais = :pais,
                     oferta = :oferta,
                     objetivo = :objetivo,
                     sector = :sector,
                     notas = :notes,
                     ultima_modificacion = CURRENT_TIMESTAMP
                 WHERE id_expediente = :expediente_id
                   AND id_organizacion = :organization_id'
            );
            $update->execute([
                'cliente' => $values['cliente'],
                'pais' => $values['pais'],
                'oferta' => $values['oferta'],
                'objetivo' => $values['objetivo'],
                'sector' => $values['sector'],
                'notes' => $values['notas'],
                'expediente_id' => $expedienteId,
                'organization_id' => $organizationId,
            ]);

            if ($update->rowCount() > 1) {
                throw new RuntimeException('La actualización afectó más de un expediente.');
            }

            $pdo->commit();
        } catch (PDOException | RuntimeException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
