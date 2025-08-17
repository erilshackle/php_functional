<?php

/**
 * Valida múltiplos campos de um array de entrada com várias regras
 */


/**
 * Valida um único valor usando as regras definidas
 */
function input_validate(mixed $field, string $rules, array &$err): mixed
{
    $errors = [];
    $isValid = validation(['campo' => $field], ['campo' => $rules], $errors);

    if ($isValid) {
        return $field;
    }

    $err = $errors['campo'] ?? [];
    return null;
}
