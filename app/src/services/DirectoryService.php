<?php
declare(strict_types=1);

final class DirectoryService
{
    private const TYPES = ['ambos', 'cargos', 'personas'];

    private const FAMILIES = [
        '' => 'Todas las familias',
        'compras_bienes' => 'Compras de bienes',
        'contratos' => 'Contratos',
        'materiales_almacenes' => 'Materiales y almacenes',
    ];

    private const LEVELS = [
        '' => 'Todos los niveles',
        'gerencia' => 'Gerencia',
        'jefatura_superintendencia' => 'Jefatura / superintendencia',
        'profesional' => 'Profesional',
    ];

    private const EVIDENCE_CODES = [
        'confirmado_cliente',
        'declarado_profesional',
        'corroborado_independiente',
        'reportado_tercero',
        'sugerido_preverix',
        'pendiente_conflicto',
        'validado_usuario',
    ];

    private const VALIDITY_CODES = [
        'vigente_evidencia',
        'vigencia_pendiente',
        'historico',
    ];

    public static function parseFilters(array $query): array
    {
        $allowed = [
            'tipo' => self::TYPES,
            'familia' => array_keys(self::FAMILIES),
            'nivel' => array_keys(self::LEVELS),
            'evidencia' => array_merge([''], self::EVIDENCE_CODES),
            'vigencia' => array_merge([''], self::VALIDITY_CODES),
        ];
        $filters = [];

        foreach ($allowed as $key => $values) {
            $value = $query[$key] ?? ($key === 'tipo' ? 'ambos' : '');
            if (!is_string($value) || !in_array($value, $values, true)) {
                throw new InvalidArgumentException('Uno o más filtros no son válidos.');
            }
            $filters[$key] = $value;
        }

        return $filters;
    }

    public static function load(
        PDO $pdo,
        int $organizationId,
        int $expedienteId,
        array $filters
    ): array {
        $catalogs = self::loadStateLabels($pdo);
        $links = self::loadLinks($pdo, $organizationId);
        $cargoRows = [];
        $personRows = [];

        if ($filters['tipo'] !== 'personas') {
            $cargoRows = self::loadCargos($pdo, $organizationId, $filters);
        }

        if ($filters['tipo'] !== 'cargos') {
            $personRows = self::loadPeople($pdo, $organizationId, $filters);
        }

        $assertions = self::loadCurrentAssertions($pdo, $expedienteId, $filters);
        $claimsBySubject = [];
        foreach ($assertions as $assertion) {
            $key = $assertion['tipo_sujeto'] . ':' . $assertion['id_sujeto'];
            $claimsBySubject[$key][] = $assertion;
        }

        foreach ($links['by_persona'] as $personId => &$personLinks) {
            foreach ($personLinks as &$link) {
                $link['afirmaciones'] = $claimsBySubject['vinculo:' . $link['id_vinculo']] ?? [];
            }
            unset($link);
        }
        unset($personLinks);

        $cargos = [];
        foreach ($cargoRows as $cargo) {
            $cargo['titulares'] = self::uniqueLinks($links['by_cargo'][$cargo['id_cargo']] ?? [], 'persona');
            $cargo['afirmaciones'] = $claimsBySubject['cargo:' . $cargo['id_cargo']] ?? [];
            $cargos[] = $cargo;
        }

        $personas = [];
        foreach ($personRows as $person) {
            $person['vinculos'] = self::uniqueLinks($links['by_persona'][$person['id_persona']] ?? [], 'cargo');
            $person['afirmaciones'] = $claimsBySubject['persona:' . $person['id_persona']] ?? [];
            $personas[] = $person;
        }

        return [
            'cargos' => $cargos,
            'personas' => $personas,
            'organizacion_afirmaciones' => $claimsBySubject['organizacion:' . $organizationId] ?? [],
            'family_options' => self::FAMILIES,
            'level_options' => self::LEVELS,
            'evidence_options' => $catalogs['evidence'],
            'validity_options' => $catalogs['validity'],
        ];
    }

    private static function loadStateLabels(PDO $pdo): array
    {
        $evidence = [];
        foreach ($pdo->query(
            'SELECT codigo, etiqueta FROM cat_estado_evidencia ORDER BY id_estado_evidencia'
        )->fetchAll() as $row) {
            $evidence[$row['codigo']] = $row['etiqueta'];
        }

        $validity = [];
        foreach ($pdo->query(
            'SELECT codigo, etiqueta FROM cat_estado_vigencia ORDER BY id_estado_vigencia'
        )->fetchAll() as $row) {
            $validity[$row['codigo']] = $row['etiqueta'];
        }

        return [
            'evidence' => ['' => 'Todos los estados'] + $evidence,
            'validity' => ['' => 'Todas las vigencias'] + $validity,
        ];
    }

    private static function loadCargos(PDO $pdo, int $organizationId, array $filters): array
    {
        $where = ['c.id_organizacion = :organization_id'];
        $parameters = ['organization_id' => $organizationId];

        if ($filters['familia'] !== '') {
            $where[] = 'c.familia_funcional = :cargo_family';
            $parameters['cargo_family'] = $filters['familia'];
        }
        if ($filters['nivel'] !== '') {
            $where[] = 'c.nivel_jerarquico = :cargo_level';
            $parameters['cargo_level'] = $filters['nivel'];
        }
        if ($filters['evidencia'] !== '' || $filters['vigencia'] !== '') {
            $where[] = self::matchingAssertionExists(
                'a',
                'cargo',
                'c.id_cargo',
                $filters,
                $parameters,
                'cargo'
            );
        }

        $statement = $pdo->prepare(
            'SELECT c.id_cargo, c.titulo_original, c.idioma_titulo, c.titulo_es,
                    c.familia_funcional, c.nivel_jerarquico, c.es_simulada, c.codigo_demo
             FROM cargo c
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.familia_funcional, c.nivel_jerarquico, c.titulo_original'
        );
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    private static function loadPeople(PDO $pdo, int $organizationId, array $filters): array
    {
        $where = [
            'EXISTS (
                SELECT 1 FROM vinculo v
                WHERE v.id_persona = p.id_persona
                  AND v.id_organizacion = :person_organization
            )',
        ];
        $parameters = ['person_organization' => $organizationId];

        if ($filters['familia'] !== '' || $filters['nivel'] !== '') {
            $cargoConditions = [
                'v2.id_persona = p.id_persona',
                'v2.id_organizacion = :linked_vinculo_organization',
                'c.id_organizacion = :linked_cargo_organization',
            ];
            $parameters['linked_vinculo_organization'] = $organizationId;
            $parameters['linked_cargo_organization'] = $organizationId;
            if ($filters['familia'] !== '') {
                $cargoConditions[] = 'c.familia_funcional = :person_family';
                $parameters['person_family'] = $filters['familia'];
            }
            if ($filters['nivel'] !== '') {
                $cargoConditions[] = 'c.nivel_jerarquico = :person_level';
                $parameters['person_level'] = $filters['nivel'];
            }
            $where[] = 'EXISTS (
                SELECT 1
                FROM vinculo v2
                INNER JOIN cargo c ON c.id_cargo = v2.id_cargo
                WHERE ' . implode(' AND ', $cargoConditions) . '
            )';
        }

        if ($filters['evidencia'] !== '' || $filters['vigencia'] !== '') {
            $where[] = self::matchingAssertionExists(
                'a',
                'persona',
                'p.id_persona',
                $filters,
                $parameters,
                'person'
            );
        }

        $statement = $pdo->prepare(
            'SELECT p.id_persona, p.nombre_completo, p.es_simulada, p.identificador
             FROM persona p
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.nombre_completo'
        );
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    private static function matchingAssertionExists(
        string $alias,
        string $subjectType,
        string $subjectId,
        array $filters,
        array &$parameters,
        string $prefix
    ): string {
        $conditions = [
            $alias . '.tipo_sujeto = :' . $prefix . '_subject_type',
            $alias . '.id_sujeto = ' . $subjectId,
            $alias . '.id_expediente = :' . $prefix . '_expediente',
            $alias . '.es_historico = 0',
        ];
        $parameters[$prefix . '_subject_type'] = $subjectType;
        $parameters[$prefix . '_expediente'] = $filters['_expediente_id'];

        if ($filters['evidencia'] !== '') {
            $conditions[] = $alias . '_e.codigo = :' . $prefix . '_evidence';
            $parameters[$prefix . '_evidence'] = $filters['evidencia'];
        }
        if ($filters['vigencia'] !== '') {
            $conditions[] = $alias . '_v.codigo = :' . $prefix . '_validity';
            $parameters[$prefix . '_validity'] = $filters['vigencia'];
        }

        $joins = '';
        if ($filters['evidencia'] !== '') {
            $joins .= ' INNER JOIN cat_estado_evidencia ' . $alias . '_e
                        ON ' . $alias . '_e.id_estado_evidencia = ' . $alias . '.id_estado_evidencia';
        }
        if ($filters['vigencia'] !== '') {
            $joins .= ' INNER JOIN cat_estado_vigencia ' . $alias . '_v
                        ON ' . $alias . '_v.id_estado_vigencia = ' . $alias . '.id_estado_vigencia';
        }

        return 'EXISTS (
            SELECT 1 FROM afirmacion ' . $alias . $joins . '
            WHERE ' . implode(' AND ', $conditions) . '
        )';
    }

    private static function loadCurrentAssertions(
        PDO $pdo,
        int $expedienteId,
        array $filters
    ): array {
        $where = [
            'a.id_expediente = :expediente_id',
            'a.es_historico = 0',
            "a.tipo_sujeto IN ('cargo', 'persona', 'vinculo', 'organizacion')",
        ];
        $parameters = ['expediente_id' => $expedienteId];

        if ($filters['evidencia'] !== '') {
            $where[] = 'ee.codigo = :evidence_code';
            $parameters['evidence_code'] = $filters['evidencia'];
        }
        if ($filters['vigencia'] !== '') {
            $where[] = 'ev.codigo = :validity_code';
            $parameters['validity_code'] = $filters['vigencia'];
        }

        $statement = $pdo->prepare(
            'SELECT a.id_afirmacion, a.tipo_sujeto, a.id_sujeto, a.atributo, a.valor,
                    a.version, a.es_historico, ee.codigo AS evidencia_codigo,
                    ee.etiqueta AS evidencia_etiqueta, ev.codigo AS vigencia_codigo,
                    ev.etiqueta AS vigencia_etiqueta, f.es_simulada AS fuente_simulada,
                    f.codigo_demo AS fuente_codigo_demo
             FROM afirmacion a
             INNER JOIN cat_estado_evidencia ee
                ON ee.id_estado_evidencia = a.id_estado_evidencia
             INNER JOIN cat_estado_vigencia ev
                ON ev.id_estado_vigencia = a.id_estado_vigencia
             INNER JOIN fuente f ON f.id_fuente = a.id_fuente
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.tipo_sujeto, a.id_sujeto, a.atributo, a.version'
        );
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    private static function loadLinks(PDO $pdo, int $organizationId): array
    {
        $statement = $pdo->prepare(
            'SELECT v.id_vinculo, v.id_persona, v.id_cargo, v.es_simulada AS vinculo_simulado,
                    v.codigo_demo AS vinculo_codigo_demo, p.nombre_completo,
                    p.es_simulada AS persona_simulada, p.identificador,
                    c.titulo_original AS cargo_titulo
             FROM vinculo v
             INNER JOIN persona p ON p.id_persona = v.id_persona
             LEFT JOIN cargo c ON c.id_cargo = v.id_cargo
             WHERE v.id_organizacion = :organization_id
             ORDER BY p.nombre_completo, c.titulo_original'
        );
        $statement->execute(['organization_id' => $organizationId]);

        $byCargo = [];
        $byPerson = [];
        foreach ($statement->fetchAll() as $link) {
            if ($link['id_cargo'] !== null) {
                $byCargo[$link['id_cargo']][] = $link;
            }
            $byPerson[$link['id_persona']][] = $link;
        }

        return ['by_cargo' => $byCargo, 'by_persona' => $byPerson];
    }

    private static function uniqueLinks(array $links, string $kind): array
    {
        $unique = [];
        foreach ($links as $link) {
            $key = $kind === 'persona'
                ? (string) $link['id_persona']
                : ($link['id_cargo'] === null ? 'none' : (string) $link['id_cargo']);
            if (!isset($unique[$key])) {
                $unique[$key] = $link;
            }
        }
        return array_values($unique);
    }
}
