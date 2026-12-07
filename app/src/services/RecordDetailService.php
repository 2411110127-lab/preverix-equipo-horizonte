<?php
declare(strict_types=1);

final class RecordDetailService
{
    public static function find(
        PDO $pdo,
        int $organizationId,
        int $expedienteId,
        string $type,
        int $recordId
    ): ?array {
        if ($type === 'cargo') {
            $record = self::findCargo($pdo, $organizationId, $recordId);
            if ($record === null) {
                return null;
            }
            $record['titulares'] = self::findCargoHolders($pdo, $organizationId, $recordId);
            $relatedLinks = $record['titulares'];
        } elseif ($type === 'persona') {
            $record = self::findPerson($pdo, $organizationId, $recordId);
            if ($record === null) {
                return null;
            }
            $record['vinculos'] = self::findPersonLinks($pdo, $organizationId, $recordId);
            $relatedLinks = $record['vinculos'];
        } elseif ($type === 'organizacion') {
            $record = self::findOrganization($pdo, $organizationId, $recordId);
            if ($record === null) {
                return null;
            }
            $relatedLinks = [];
        } elseif ($type === 'sede') {
            $record = self::findSite($pdo, $organizationId, $recordId);
            if ($record === null) {
                return null;
            }
            $relatedLinks = [];
        } elseif ($type === 'vinculo') {
            $record = self::findLink($pdo, $organizationId, $recordId);
            if ($record === null) {
                return null;
            }
            $relatedLinks = [];
        } else {
            return null;
        }

        return [
            'tipo' => $type,
            'registro' => $record,
            'afirmaciones' => self::findAssertions(
                $pdo,
                $expedienteId,
                $type,
                $recordId,
                $relatedLinks
            ),
        ];
    }

    public static function safeHttpUrl(string $url, bool $isSimulated): ?string
    {
        if ($isSimulated || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        if (
            !is_array($parts)
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            return null;
        }

        return $url;
    }

    private static function findCargo(PDO $pdo, int $organizationId, int $cargoId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id_cargo, titulo_original, idioma_titulo, titulo_es,
                    familia_funcional, nivel_jerarquico, es_simulada, codigo_demo
             FROM cargo
             WHERE id_cargo = :record_id
               AND id_organizacion = :organization_id'
        );
        $statement->execute([
            'record_id' => $cargoId,
            'organization_id' => $organizationId,
        ]);
        $record = $statement->fetch();
        return $record === false ? null : $record;
    }

    private static function findPerson(PDO $pdo, int $organizationId, int $personId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT p.id_persona, p.nombre_completo, p.es_simulada, p.identificador
             FROM persona p
             WHERE p.id_persona = :record_id
               AND EXISTS (
                    SELECT 1
                    FROM vinculo v
                    WHERE v.id_persona = p.id_persona
                      AND v.id_organizacion = :organization_id
               )'
        );
        $statement->execute([
            'record_id' => $personId,
            'organization_id' => $organizationId,
        ]);
        $record = $statement->fetch();
        return $record === false ? null : $record;
    }

    private static function findOrganization(PDO $pdo, int $organizationId, int $recordId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id_organizacion, razon_social, nombre_comercial,
                    dominio_oficial, 0 AS es_simulada, NULL AS codigo_demo
             FROM organizacion
             WHERE id_organizacion = :record_id
               AND id_organizacion = :organization_id'
        );
        $statement->execute([
            'record_id' => $recordId,
            'organization_id' => $organizationId,
        ]);
        $record = $statement->fetch();
        return $record === false ? null : $record;
    }

    private static function findSite(PDO $pdo, int $organizationId, int $siteId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id_sede, nombre_sede, tipo_sede, id_fuente_registro,
                    0 AS es_simulada, NULL AS codigo_demo
             FROM sede
             WHERE id_sede = :record_id
               AND id_organizacion = :organization_id'
        );
        $statement->execute([
            'record_id' => $siteId,
            'organization_id' => $organizationId,
        ]);
        $record = $statement->fetch();
        return $record === false ? null : $record;
    }

    private static function findLink(PDO $pdo, int $organizationId, int $linkId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT v.id_vinculo, v.id_persona, v.id_cargo, v.es_simulada,
                    v.codigo_demo, v.fecha_inicio, v.fecha_fin, v.estado_vinculo,
                    p.nombre_completo, p.identificador,
                    c.titulo_original AS cargo_titulo, c.codigo_demo AS cargo_codigo_demo
             FROM vinculo v
             INNER JOIN persona p ON p.id_persona = v.id_persona
             LEFT JOIN cargo c ON c.id_cargo = v.id_cargo
             WHERE v.id_vinculo = :record_id
               AND v.id_organizacion = :organization_id'
        );
        $statement->execute([
            'record_id' => $linkId,
            'organization_id' => $organizationId,
        ]);
        $record = $statement->fetch();
        return $record === false ? null : $record;
    }

    private static function findCargoHolders(PDO $pdo, int $organizationId, int $cargoId): array
    {
        $statement = $pdo->prepare(
            'SELECT v.id_vinculo, v.es_simulada AS vinculo_simulado,
                    v.codigo_demo AS vinculo_codigo_demo, p.id_persona, p.nombre_completo,
                    p.es_simulada AS persona_simulada, p.identificador
             FROM vinculo v
             INNER JOIN persona p ON p.id_persona = v.id_persona
             WHERE v.id_organizacion = :organization_id
               AND v.id_cargo = :cargo_id
             ORDER BY p.nombre_completo, v.id_vinculo'
        );
        $statement->execute([
            'organization_id' => $organizationId,
            'cargo_id' => $cargoId,
        ]);
        return $statement->fetchAll();
    }

    private static function findPersonLinks(PDO $pdo, int $organizationId, int $personId): array
    {
        $statement = $pdo->prepare(
            'SELECT v.id_vinculo, v.id_cargo, v.es_simulada AS vinculo_simulado,
                    v.codigo_demo AS vinculo_codigo_demo, c.titulo_original AS cargo_titulo,
                    c.es_simulada AS cargo_simulado, c.codigo_demo AS cargo_codigo_demo
             FROM vinculo v
             LEFT JOIN cargo c ON c.id_cargo = v.id_cargo
             WHERE v.id_persona = :person_id
               AND v.id_organizacion = :organization_id
             ORDER BY c.titulo_original, v.id_vinculo'
        );
        $statement->execute([
            'person_id' => $personId,
            'organization_id' => $organizationId,
        ]);
        return $statement->fetchAll();
    }

    private static function findAssertions(
        PDO $pdo,
        int $expedienteId,
        string $subjectType,
        int $subjectId,
        array $relatedLinks
    ): array {
        $contexts = [
            $subjectType . ':' . $subjectId => [
                'organizacion' => 'Afirmación de la organización',
                'sede' => 'Afirmación de la sede',
                'cargo' => 'Afirmación del cargo',
                'persona' => 'Afirmación de la persona',
                'vinculo' => 'Afirmación del vínculo',
            ][$subjectType] ?? 'Afirmación del registro',
        ];
        $conditions = ['(a.tipo_sujeto = :subject_type AND a.id_sujeto = :subject_id)'];
        $parameters = [
            'expediente_id' => $expedienteId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
        ];
        $linkPlaceholders = [];
        foreach ($relatedLinks as $index => $link) {
            $linkId = (int) $link['id_vinculo'];
            $linkPlaceholder = 'link_id_' . $index;
            $linkPlaceholders[] = ':' . $linkPlaceholder;
            $parameters[$linkPlaceholder] = $linkId;
            $contexts['vinculo:' . $linkId] = $link['vinculo_codigo_demo'] === null
                ? 'Afirmación del vínculo'
                : 'Afirmación del vínculo ' . $link['vinculo_codigo_demo'];
        }
        if ($linkPlaceholders !== []) {
            $conditions[] = "(a.tipo_sujeto = 'vinculo' AND a.id_sujeto IN ("
                . implode(', ', $linkPlaceholders)
                . '))';
        }

        $sql = 'SELECT a.id_afirmacion_raiz, a.id_afirmacion, a.id_fuente,
                    a.tipo_sujeto, a.id_sujeto,
                    a.sujeto, a.atributo, a.valor, a.cita_literal,
                    a.version, a.es_historico, a.atestacion_usuario,
                    a.usuario_atestacion, a.fecha_atestacion, a.created_at,
                    ee.codigo AS evidencia_codigo, ee.etiqueta AS evidencia_etiqueta,
                    ev.codigo AS vigencia_codigo, ev.etiqueta AS vigencia_etiqueta,
                    f.url_o_documento, f.autor AS fuente_autor,
                    f.seccion AS fuente_seccion, f.fecha_consulta, f.fecha_dato,
                    f.tipo_fuente, f.es_simulada AS fuente_simulada,
                    f.codigo_demo AS fuente_codigo_demo
             FROM afirmacion a
             INNER JOIN cat_estado_evidencia ee
                ON ee.id_estado_evidencia = a.id_estado_evidencia
             INNER JOIN cat_estado_vigencia ev
                ON ev.id_estado_vigencia = a.id_estado_vigencia
             INNER JOIN fuente f ON f.id_fuente = a.id_fuente
             WHERE a.id_expediente = :expediente_id
               AND (' . implode(' OR ', $conditions) . ')
             ORDER BY a.id_afirmacion_raiz, a.version';
        $statement = $pdo->prepare($sql);
        $statement->execute($parameters);

        $groups = [];
        foreach ($statement->fetchAll() as $version) {
            $root = bin2hex($version['id_afirmacion_raiz']);
            if (!isset($groups[$root])) {
                $groups[$root] = [
                    'raiz' => $root,
                    'contexto' => $contexts[$version['tipo_sujeto'] . ':' . $version['id_sujeto']]
                        ?? 'Afirmación del vínculo',
                    'actual' => null,
                    'versiones' => [],
                ];
            }
            $version['es_historico'] = (int) $version['es_historico'];
            $version['fuente_simulada'] = (int) $version['fuente_simulada'];
            $groups[$root]['versiones'][] = $version;
            if ($version['es_historico'] === 0) {
                $groups[$root]['actual'] = $version;
            }
        }

        return array_values($groups);
    }
}
