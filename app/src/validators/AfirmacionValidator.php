<?php
declare(strict_types=1);

final class AfirmacionValidationException extends RuntimeException
{
    private array $errors;

    public function __construct(array $errors)
    {
        parent::__construct('La afirmación no cumple las validaciones.');
        $this->errors = $errors;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}

final class AfirmacionValidator
{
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

    public static function loadOptions(PDO $pdo, int $organizationId, int $expedienteId): array
    {
        $subjects = [];
        $organization = $pdo->prepare(
            'SELECT o.id_organizacion, o.razon_social, o.nombre_comercial
             FROM organizacion o
             INNER JOIN expediente e ON e.id_organizacion = o.id_organizacion
             WHERE o.id_organizacion = :organization_id
               AND e.id_expediente = :expediente_id'
        );
        $organization->execute([
            'organization_id' => $organizationId,
            'expediente_id' => $expedienteId,
        ]);
        foreach ($organization->fetchAll() as $row) {
            $subjects[] = self::subjectOption(
                'organizacion',
                (int) $row['id_organizacion'],
                (string) $row['razon_social'],
                false,
                null
            );
        }

        $sites = $pdo->prepare(
            'SELECT s.id_sede, s.nombre_sede, s.tipo_sede
             FROM sede s
             WHERE s.id_organizacion = :organization_id
             ORDER BY s.nombre_sede, s.id_sede'
        );
        $sites->execute(['organization_id' => $organizationId]);
        foreach ($sites->fetchAll() as $row) {
            $label = (string) $row['nombre_sede'];
            if ($row['tipo_sede'] !== null && $row['tipo_sede'] !== '') {
                $label .= ' · ' . $row['tipo_sede'];
            }
            $subjects[] = self::subjectOption('sede', (int) $row['id_sede'], $label, false, null);
        }

        $positions = $pdo->prepare(
            'SELECT id_cargo, titulo_original, es_simulada, codigo_demo
             FROM cargo
             WHERE id_organizacion = :organization_id
             ORDER BY titulo_original, id_cargo'
        );
        $positions->execute(['organization_id' => $organizationId]);
        foreach ($positions->fetchAll() as $row) {
            $subjects[] = self::subjectOption(
                'cargo',
                (int) $row['id_cargo'],
                (string) $row['titulo_original'],
                (int) $row['es_simulada'] === 1,
                $row['codigo_demo']
            );
        }

        $people = $pdo->prepare(
            'SELECT DISTINCT p.id_persona, p.nombre_completo, p.es_simulada, p.identificador
             FROM persona p
             INNER JOIN vinculo v ON v.id_persona = p.id_persona
             WHERE v.id_organizacion = :organization_id
             ORDER BY p.nombre_completo, p.id_persona'
        );
        $people->execute(['organization_id' => $organizationId]);
        foreach ($people->fetchAll() as $row) {
            $subjects[] = self::subjectOption(
                'persona',
                (int) $row['id_persona'],
                (string) $row['nombre_completo'],
                (int) $row['es_simulada'] === 1,
                $row['identificador']
            );
        }

        $links = $pdo->prepare(
            'SELECT v.id_vinculo, v.es_simulada, v.codigo_demo,
                    p.nombre_completo, c.titulo_original
             FROM vinculo v
             INNER JOIN persona p ON p.id_persona = v.id_persona
             LEFT JOIN cargo c ON c.id_cargo = v.id_cargo
             WHERE v.id_organizacion = :organization_id
             ORDER BY p.nombre_completo, v.id_vinculo'
        );
        $links->execute(['organization_id' => $organizationId]);
        foreach ($links->fetchAll() as $row) {
            $label = (string) $row['nombre_completo'] . ' · ';
            $label .= $row['titulo_original'] === null
                ? 'Cargo no documentado'
                : (string) $row['titulo_original'];
            $subjects[] = self::subjectOption(
                'vinculo',
                (int) $row['id_vinculo'],
                $label,
                (int) $row['es_simulada'] === 1,
                $row['codigo_demo']
            );
        }

        $sourcesQuery = $pdo->prepare(
            'SELECT id_fuente, url_o_documento, autor, tipo_fuente,
                    es_simulada, codigo_demo
             FROM fuente
             WHERE id_expediente = :expediente_id
             ORDER BY id_fuente'
        );
        $sourcesQuery->execute(['expediente_id' => $expedienteId]);

        $evidenceQuery = $pdo->query(
            'SELECT codigo, etiqueta
             FROM cat_estado_evidencia
             ORDER BY id_estado_evidencia'
        );
        $validityQuery = $pdo->query(
            'SELECT codigo, etiqueta
             FROM cat_estado_vigencia
             ORDER BY id_estado_vigencia'
        );

        return [
            'subjects' => $subjects,
            'sources' => $sourcesQuery->fetchAll(),
            'evidence_states' => $evidenceQuery->fetchAll(),
            'validity_states' => $validityQuery->fetchAll(),
        ];
    }

    public static function validateNew(
        PDO $pdo,
        int $organizationId,
        int $expedienteId,
        array $input
    ): array {
        $errors = [];
        $subjectKey = self::readString($input, 'sujeto', 'Sujeto', 100, $errors);
        $subject = $subjectKey === null
            ? null
            : self::findSubjectFromKey($pdo, $organizationId, $expedienteId, $subjectKey, $errors);
        $content = self::validateContent($pdo, $expedienteId, $subject, null, $input, $errors);

        if ($errors !== []) {
            throw new AfirmacionValidationException($errors);
        }

        return array_merge($content, [
            'sujeto' => $subject['label'],
            'tipo_sujeto' => $subject['type'],
            'id_sujeto' => $subject['id'],
            'id_celda' => null,
        ]);
    }

    public static function validateRevision(
        PDO $pdo,
        int $expedienteId,
        array $current,
        array $input
    ): array {
        $errors = [];
        $subject = self::findSubject(
            $pdo,
            (string) $current['tipo_sujeto'],
            (int) $current['id_sujeto'],
            (int) $current['id_organizacion'],
            $expedienteId
        );
        if ($subject === null) {
            $errors['form'][] = 'El sujeto de la versión ya no está disponible en este expediente.';
        }
        $content = self::validateContent(
            $pdo,
            $expedienteId,
            $subject,
            (string) $current['atributo'],
            $input,
            $errors
        );

        if ($errors !== []) {
            throw new AfirmacionValidationException($errors);
        }

        return array_merge($content, [
            'sujeto' => (string) $current['sujeto'],
            'tipo_sujeto' => (string) $current['tipo_sujeto'],
            'id_sujeto' => (int) $current['id_sujeto'],
            'atributo' => (string) $current['atributo'],
            'id_celda' => $current['id_celda'] === null ? null : (int) $current['id_celda'],
        ]);
    }

    private static function validateContent(
        PDO $pdo,
        int $expedienteId,
        ?array $subject,
        ?string $fixedAttribute,
        array $input,
        array &$errors
    ): array {
        $sourceId = self::readPositiveId($input, 'id_fuente', 'Fuente', $errors);
        $source = $sourceId === null
            ? null
            : self::findSource($pdo, $expedienteId, $sourceId);
        if ($sourceId !== null && $source === null) {
            $errors['id_fuente'][] = 'La fuente no existe en este expediente.';
        }

        $attribute = $fixedAttribute;
        if ($fixedAttribute === null) {
            $attribute = self::readString($input, 'atributo', 'Atributo', 1020, $errors);
            if ($attribute !== null && preg_match('/\A.{1,255}\z/us', $attribute) !== 1) {
                $errors['atributo'][] = 'El atributo debe tener entre 1 y 255 caracteres.';
            }
        }
        $value = self::readText($input, 'valor', 'Valor', $errors);
        $citation = self::readText($input, 'cita_literal', 'Cita de respaldo', $errors);

        $evidenceCode = self::readString(
            $input,
            'estado_evidencia',
            'Estado de evidencia',
            64,
            $errors
        );
        $evidenceId = $evidenceCode === null
            ? null
            : self::evidenceStateId($pdo, $evidenceCode);
        if ($evidenceCode !== null && $evidenceId === null) {
            $errors['estado_evidencia'][] = 'Selecciona uno de los siete estados de evidencia permitidos.';
        }

        $validityCode = self::readString(
            $input,
            'estado_vigencia',
            'Vigencia',
            64,
            $errors
        );
        $validityId = $validityCode === null
            ? null
            : self::validityStateId($pdo, $validityCode);
        if ($validityCode !== null && $validityId === null) {
            $errors['estado_vigencia'][] = 'Selecciona una de las tres vigencias permitidas.';
        }

        $attested = in_array($evidenceCode, ['confirmado_cliente', 'validado_usuario'], true);
        $attestation = null;
        $attester = null;
        if ($attested) {
            if (($input['confirmacion_usuario'] ?? null) !== '1') {
                $errors['confirmacion_usuario'][] = 'Confirma explícitamente la validación del usuario.';
            }
            $attester = self::readString(
                $input,
                'usuario_atestacion',
                'Usuario que valida',
                1020,
                $errors
            );
            if ($attester !== null && preg_match('/\A.{1,255}\z/us', $attester) !== 1) {
                $errors['usuario_atestacion'][] = 'El nombre del usuario debe tener como máximo 255 caracteres.';
            }
            $attestation = self::readText(
                $input,
                'atestacion_usuario',
                'Atestación del usuario',
                $errors
            );
        } elseif (
            self::hasNonEmptyString($input, 'usuario_atestacion')
            || self::hasNonEmptyString($input, 'atestacion_usuario')
            || ($input['confirmacion_usuario'] ?? null) === '1'
        ) {
            $errors['atestacion_usuario'][] = 'La atestación solo se registra con «Confirmado por el cliente» o «Validado por el usuario».';
        }

        if ($subject !== null && $source !== null) {
            if ($subject['is_simulated'] && !$source['is_simulated']) {
                $errors['id_fuente'][] = 'Una afirmación sobre un sujeto simulado requiere una fuente simulada.';
            } elseif (!$subject['is_simulated'] && $source['is_simulated']) {
                $errors['id_fuente'][] = 'Una fuente simulada solo puede respaldar sujetos simulados.';
            }
        }

        if (
            $evidenceCode === 'confirmado_cliente'
            && $source !== null
            && ($source['tipo_fuente'] !== 'oficial_cliente' || $source['is_simulated'])
        ) {
            $errors['estado_evidencia'][] = 'La fuente no está clasificada como oficial del cliente.';
        }

        return [
            'id_fuente' => $sourceId,
            'atributo' => $attribute,
            'valor' => $value,
            'cita_literal' => $citation,
            'id_estado_evidencia' => $evidenceId,
            'id_estado_vigencia' => $validityId,
            'atestacion_usuario' => $attestation,
            'usuario_atestacion' => $attester,
            'fecha_atestacion' => $attested && $attester !== null && $attestation !== null,
        ];
    }

    private static function findSubjectFromKey(
        PDO $pdo,
        int $organizationId,
        int $expedienteId,
        string $subjectKey,
        array &$errors
    ): ?array {
        if (preg_match('/\A(organizacion|sede|cargo|persona|vinculo):([1-9][0-9]*)\z/D', $subjectKey, $matches) !== 1) {
            $errors['sujeto'][] = 'Selecciona un sujeto existente.';
            return null;
        }

        $id = filter_var($matches[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $errors['sujeto'][] = 'El identificador del sujeto no es válido.';
            return null;
        }

        $subject = self::findSubject($pdo, $matches[1], (int) $id, $organizationId, $expedienteId);
        if ($subject === null) {
            $errors['sujeto'][] = 'El sujeto no existe o no pertenece a este expediente.';
        }
        return $subject;
    }

    private static function findSubject(
        PDO $pdo,
        string $type,
        int $id,
        int $organizationId,
        int $expedienteId
    ): ?array {
        if ($type === 'organizacion') {
            $statement = $pdo->prepare(
                'SELECT razon_social AS label
                 FROM organizacion
                 WHERE id_organizacion = :record_id
                   AND id_organizacion = :organization_id
                   AND EXISTS (
                       SELECT 1 FROM expediente
                       WHERE id_expediente = :expediente_id
                         AND id_organizacion = :expediente_organization_id
                   )'
            );
            $statement->execute([
                'record_id' => $id,
                'organization_id' => $organizationId,
                'expediente_id' => $expedienteId,
                'expediente_organization_id' => $organizationId,
            ]);
            $row = $statement->fetch();
            return $row === false ? null : self::subjectData($type, $id, (string) $row['label'], false);
        }

        if ($type === 'sede') {
            $statement = $pdo->prepare(
                'SELECT nombre_sede AS label
                 FROM sede
                 WHERE id_sede = :record_id
                   AND id_organizacion = :organization_id'
            );
            $statement->execute(['record_id' => $id, 'organization_id' => $organizationId]);
            $row = $statement->fetch();
            return $row === false ? null : self::subjectData($type, $id, (string) $row['label'], false);
        }

        if ($type === 'cargo') {
            $statement = $pdo->prepare(
                'SELECT titulo_original AS label, es_simulada, codigo_demo
                 FROM cargo
                 WHERE id_cargo = :record_id
                   AND id_organizacion = :organization_id'
            );
            $statement->execute(['record_id' => $id, 'organization_id' => $organizationId]);
            $row = $statement->fetch();
            return $row === false
                ? null
                : self::subjectData($type, $id, (string) $row['label'], (int) $row['es_simulada'] === 1);
        }

        if ($type === 'persona') {
            $statement = $pdo->prepare(
                'SELECT p.nombre_completo AS label, p.es_simulada
                 FROM persona p
                 WHERE p.id_persona = :record_id
                   AND EXISTS (
                       SELECT 1
                       FROM vinculo v
                       INNER JOIN expediente e ON e.id_organizacion = v.id_organizacion
                       WHERE v.id_persona = p.id_persona
                         AND e.id_expediente = :expediente_id
                   )'
            );
            $statement->execute(['record_id' => $id, 'expediente_id' => $expedienteId]);
            $row = $statement->fetch();
            return $row === false
                ? null
                : self::subjectData($type, $id, (string) $row['label'], (int) $row['es_simulada'] === 1);
        }

        if ($type === 'vinculo') {
            $statement = $pdo->prepare(
                'SELECT CONCAT(p.nombre_completo, COALESCE(CONCAT(\' · \', c.titulo_original), \' · Cargo no documentado\')) AS label,
                        v.es_simulada
                 FROM vinculo v
                 INNER JOIN persona p ON p.id_persona = v.id_persona
                 LEFT JOIN cargo c ON c.id_cargo = v.id_cargo
                 WHERE v.id_vinculo = :record_id
                   AND v.id_organizacion = :organization_id'
            );
            $statement->execute(['record_id' => $id, 'organization_id' => $organizationId]);
            $row = $statement->fetch();
            return $row === false
                ? null
                : self::subjectData($type, $id, (string) $row['label'], (int) $row['es_simulada'] === 1);
        }

        return null;
    }

    private static function findSource(PDO $pdo, int $expedienteId, int $sourceId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT tipo_fuente, es_simulada
             FROM fuente
             WHERE id_fuente = :source_id
               AND id_expediente = :expediente_id'
        );
        $statement->execute([
            'source_id' => $sourceId,
            'expediente_id' => $expedienteId,
        ]);
        $source = $statement->fetch();
        if ($source === false) {
            return null;
        }
        $source['is_simulated'] = (int) $source['es_simulada'] === 1;
        return $source;
    }

    private static function evidenceStateId(PDO $pdo, string $code): ?int
    {
        if (!in_array($code, self::EVIDENCE_CODES, true)) {
            return null;
        }
        $statement = $pdo->prepare(
            'SELECT id_estado_evidencia
             FROM cat_estado_evidencia
             WHERE codigo = :code'
        );
        $statement->execute(['code' => $code]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private static function validityStateId(PDO $pdo, string $code): ?int
    {
        if (!in_array($code, self::VALIDITY_CODES, true)) {
            return null;
        }
        $statement = $pdo->prepare(
            'SELECT id_estado_vigencia
             FROM cat_estado_vigencia
             WHERE codigo = :code'
        );
        $statement->execute(['code' => $code]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private static function readPositiveId(array $input, string $key, string $label, array &$errors): ?int
    {
        $raw = $input[$key] ?? null;
        if (!is_string($raw) || preg_match('/\A[1-9][0-9]*\z/D', $raw) !== 1) {
            $errors[$key][] = $label . ' es obligatoria y debe ser válida.';
            return null;
        }
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $errors[$key][] = $label . ' es obligatoria y debe ser válida.';
            return null;
        }
        return (int) $id;
    }

    private static function readString(
        array $input,
        string $key,
        string $label,
        int $maxBytes,
        array &$errors
    ): ?string {
        $value = $input[$key] ?? null;
        if (!is_string($value)) {
            $errors[$key][] = $label . ' es obligatorio.';
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            $errors[$key][] = $label . ' es obligatorio.';
            return null;
        }
        if (strlen($value) > $maxBytes || preg_match('//u', $value) !== 1) {
            $errors[$key][] = $label . ' excede el límite permitido o no es texto UTF-8 válido.';
            return null;
        }
        return $value;
    }

    private static function readText(array $input, string $key, string $label, array &$errors): ?string
    {
        $value = self::readString($input, $key, $label, 65000, $errors);
        if ($value !== null && preg_match('/\A.{1,65535}\z/us', $value) !== 1) {
            $errors[$key][] = $label . ' excede el límite de texto permitido.';
            return null;
        }
        return $value;
    }

    private static function hasNonEmptyString(array $input, string $key): bool
    {
        return isset($input[$key]) && is_string($input[$key]) && trim($input[$key]) !== '';
    }

    private static function subjectOption(
        string $type,
        int $id,
        string $label,
        bool $simulated,
        ?string $demoCode
    ): array {
        $subject = self::subjectData($type, $id, $label, $simulated);
        $subject['key'] = $type . ':' . $id;
        $subject['demo_code'] = $demoCode;
        return $subject;
    }

    private static function subjectData(string $type, int $id, string $label, bool $simulated): array
    {
        return [
            'type' => $type,
            'id' => $id,
            'label' => $label,
            'is_simulated' => $simulated,
        ];
    }
}
