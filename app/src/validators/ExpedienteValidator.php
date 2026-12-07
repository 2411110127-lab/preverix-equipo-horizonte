<?php
declare(strict_types=1);

final class ExpedienteValidator
{
    private const REQUIRED_FIELDS = [
        'cliente' => 'Cliente',
        'pais' => 'País',
        'oferta' => 'Oferta',
        'objetivo' => 'Objetivo',
    ];

    private const MAX_LENGTHS = [
        'cliente' => 255,
        'pais' => 100,
        'oferta' => 500,
        'sector' => 150,
    ];

    public static function validate(array $input): array
    {
        $values = [];
        $errors = [];

        foreach (['cliente', 'pais', 'oferta', 'objetivo', 'sector', 'notas'] as $field) {
            $rawValue = $input[$field] ?? '';
            if (!is_string($rawValue) || preg_match('//u', $rawValue) !== 1) {
                $values[$field] = '';
                if (isset(self::REQUIRED_FIELDS[$field])) {
                    $errors[$field] = self::REQUIRED_FIELDS[$field] . ' es obligatorio.';
                } else {
                    $errors[$field] = 'El contenido del campo no tiene un formato de texto válido.';
                }
                continue;
            }

            $values[$field] = trim($rawValue);
        }

        foreach (self::REQUIRED_FIELDS as $field => $label) {
            $value = $values[$field] ?? '';
            if (
                $value === ''
                || preg_match('/^[\p{Z}\s]*$/u', $value) === 1
            ) {
                $errors[$field] = $label . ' es obligatorio y no puede contener solo espacios.';
            }
        }

        foreach (self::MAX_LENGTHS as $field => $maxLength) {
            if (
                isset($values[$field])
                && mb_strlen($values[$field], 'UTF-8') > $maxLength
            ) {
                $errors[$field] = 'El campo supera la longitud máxima permitida.';
            }
        }

        if (isset($values['notas']) && strlen($values['notas']) > 60000) {
            $errors['notas'] = 'Las notas superan la longitud máxima permitida.';
        }

        if (isset($values['notas']) && $values['notas'] === '') {
            $values['notas'] = null;
        }

        return [
            'values' => $values,
            'errors' => $errors,
        ];
    }
}
