<?php

/**
 * Summary of validation
 * @param array $input
 * @param array|string $rules
 *  rules:
 *      required | email | url | ip | min | max | between | numeric | integer | float | decimal | boolean | regex | alpha |
 *       alnum | alpha_dash | identifier | fullname | date | before | after | in | not_in | same | different | json | uuid |
 * @param array $errors
 * @return bool
 */
function validation(array $input, array $rules,  &$errors = [], bool $redirectBackWithErrors = false): bool
{
    $isValid = true;

    foreach ($rules as $field => $ruleString) {
        $value = $input[$field] ?? null;
        $fieldErrors = [];

        foreach (explode('|', $ruleString) as $rule) {
            $params = null;

            if (strpos($rule, ':') !== false) {
                [$rule, $params] = explode(':', $rule, 2);
            }

            switch (strtolower($rule)) {
                case 'required':
                    if (empty($value) && $value !== '0') {
                        $fieldErrors[] = "O campo {$field} é obrigatório.";
                    }
                    break;

                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $fieldErrors[] = "O campo {$field} deve ser um e-mail válido.";
                    }
                    break;

                case 'url':
                    if (!filter_var($value, FILTER_VALIDATE_URL)) {
                        $fieldErrors[] = "O campo {$field} deve ser uma URL válida.";
                    }
                    break;

                case 'ip':
                    if (!filter_var($value, FILTER_VALIDATE_IP)) {
                        $fieldErrors[] = "O campo {$field} deve ser um IP válido.";
                    }
                    break;

                case 'min':
                    if (strlen((string)$value) < (int)$params) {
                        $fieldErrors[] = "O campo {$field} deve ter no mínimo {$params} caracteres.";
                    }
                    break;

                case 'max':
                    if (strlen((string)$value) > (int)$params) {
                        $fieldErrors[] = "O campo {$field} deve ter no máximo {$params} caracteres.";
                    }
                    break;

                case 'between':
                    [$min, $max] = explode(',', $params);
                    $len = strlen((string)$value);
                    if ($len < (int)$min || $len > (int)$max) {
                        $fieldErrors[] = "O campo {$field} deve ter entre {$min} e {$max} caracteres.";
                    }
                    break;

                case 'numeric':
                    if (!is_numeric($value)) {
                        $fieldErrors[] = "O campo {$field} deve ser numérico.";
                    }
                    break;

                case 'integer':
                    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $fieldErrors[] = "O campo {$field} deve ser um número inteiro.";
                    }
                    break;

                case 'float':
                case 'decimal':
                    if (filter_var($value, FILTER_VALIDATE_FLOAT) === false) {
                        $fieldErrors[] = "O campo {$field} deve ser um número decimal.";
                    }
                    break;

                case 'boolean':
                    if (!in_array(strtolower((string)$value), ['1', '0', 'true', 'false'], true)) {
                        $fieldErrors[] = "O campo {$field} deve ser verdadeiro ou falso.";
                    }
                    break;

                case 'regex':
                    if (!preg_match($params, $value)) {
                        $fieldErrors[] = "O campo {$field} não está no formato correto.";
                    }
                    break;

                case 'identifier':
                    if (!preg_match('/^[a-zA-Z0-9_-]{3,}$/', $value)) {
                        $fieldErrors[]  = "O campo {$field} deve conter pelo menos 3 caracteres alfanuméricos, traço ou sublinhado.";
                    }
                    break;

                case 'fullname':
                    if (!preg_match('/^[\p{L}\'\- ]+$/u', $value)) {
                        $fieldErrors[]  = "O campo {$field} deve conter um nome de válido de entidade ou pessoa";
                    }
                    break;

                case 'alpha':
                    if (!ctype_alpha($value)) {
                        $fieldErrors[] = "O campo {$field} deve conter apenas letras.";
                    }
                    break;

                case 'alnum':
                    if (!ctype_alnum($value)) {
                        $fieldErrors[] = "O campo {$field} deve conter apenas letras e números.";
                    }
                    break;

                case 'alpha_dash':
                    if (!preg_match('/^[a-z0-9_-]+$/i', $value)) {
                        $fieldErrors[] = "O campo {$field} deve conter apenas letras, números, hífens ou underscores.";
                    }
                    break;

                case 'date':
                    if (!strtotime($value)) {
                        $fieldErrors[] = "O campo {$field} deve ser uma data válida.";
                    }
                    break;

                case 'before':
                    if (strtotime($value) >= strtotime($params)) {
                        $fieldErrors[] = "O campo {$field} deve ser antes de {$params}.";
                    }
                    break;

                case 'after':
                    if (strtotime($value) <= strtotime($params)) {
                        $fieldErrors[] = "O campo {$field} deve ser depois de {$params}.";
                    }
                    break;

                case 'in':
                    $options = explode(',', $params);
                    if (!in_array($value, $options)) {
                        $fieldErrors[] = "O campo {$field} deve estar entre: " . implode(', ', $options);
                    }
                    break;

                case 'not_in':
                    $options = explode(',', $params);
                    if (in_array($value, $options)) {
                        $fieldErrors[] = "O campo {$field} não pode ser: " . implode(', ', $options);
                    }
                    break;

                case 'same':
                    if ($value !== ($input[$params] ?? null)) {
                        $fieldErrors[] = "O campo {$field} deve ser igual ao campo {$params}.";
                    }
                    break;

                case 'different':
                    if ($value === ($input[$params] ?? null)) {
                        $fieldErrors[] = "O campo {$field} deve ser diferente do campo {$params}.";
                    }
                    break;

                case 'json':
                    json_decode($value);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $fieldErrors[] = "O campo {$field} deve ser um JSON válido.";
                    }
                    break;

                case 'uuid':
                    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value)) {
                        $fieldErrors[] = "O campo {$field} deve ser um UUID válido.";
                    }
                    break;

                    // Você pode expandir ainda mais se quiser
            }
        }

        if (!empty($fieldErrors)) {
            $errors[$field] = $fieldErrors;
            $isValid = false;
        }
    }
    invalidate($errors);
    if ($redirectBackWithErrors) {
        remember_form_data();
        post_redirect_get();
    }
    return $isValid;
}


function invalidate(array $errors)
{
    if (!empty($errors)) {
        flash('invalidations', $errors);
    }
}

function invalidated(string $field)
{
    static $invalidations = null;
    $invalidations ??= flash('invalidations') ?? flash('errors') ?? [];
    return $invalidations[$field][0] ?? '';
}


/**
 * Valida múltiplos campos com base em regras definidas.
 *
 * A função interrompe na primeira regra inválida e retorna false,
 * atribuindo a mensagem de erro à variável $error passada por referência.
 *
 * Cada item do array $fields deve seguir o formato:
 * [
 *     'nome_do_campo' => [$valor, 'regra1|regra2|...'],
 *     ...
 * ]
 *
 * O nome do campo é usado para gerar mensagens legíveis, substituindo "_" por espaço
 * e aplicando ucfirst() para exibição amigável no erro.
 *
 * Regras suportadas:
 * - required        → valor não pode estar vazio
 * - email           → deve ser um e-mail válido
 * - phone           → deve corresponder a um número de telefone
 * - identifier      → letras, números, hífen ou sublinhado (mín. 3 caracteres)
 * - name            → apenas letras, acentos, espaços, apóstrofos e hífens
 * - range:min,max   → valor numérico entre min e max
 * - min:n           → comprimento mínimo (n caracteres)
 * - max:n           → comprimento máximo (n caracteres)
 * - pattern:regex   → expressão regular personalizada
 * - in:val1,val2    → valor deve estar entre as opções especificadas
 * - num             → valor numérico (inteiro ou decimal)
 * - date            → data válida (formato livre para strtotime)
 * - date:future     → data deve estar no futuro
 * - date:past       → data deve estar no passado
 * - função anônima  → callable personalizada que retorna string (mensagem de erro) ou true
 *
 * @param array $fields Lista de campos no formato ['nome' => [$valor, $regras]]
 * @param string|null &$error Mensagem de erro (primeira encontrada), retornada por referência
 * @return bool Retorna true se todos os campos forem válidos; false no primeiro erro
 *
 * @example
 * $dados = [
 *     'nome_completo' => [$_POST['nome_completo'] ?? '', 'required|name'],
 *     'email'         => [$_POST['email'] ?? '', 'required|email'],
 *     'idade'         => [$_POST['idade'] ?? '', 'required|num|range:18,99']
 * ];
 *
 * if (!validator($dados, $erro)) {
 *     echo $erro;
 * }
 */

function validate(array $fields, ?array &$errors): bool
{
    $errors = [];

    foreach ($fields as $fieldName => $info) {
        if (count($info) > 3) {
            throw new InvalidArgumentException("Campo '$fieldName' tem mais de dois argumentos no array.");
        }

        [$value, $rules, $customLabel] = $info + [null, null, null];
        $label = $customLabel ?? ucfirst(str_replace('_', ' ', $fieldName));

        $label = ucfirst(str_replace('_', ' ', $fieldName)); // nome de campo legível
        $ruleList = is_string($rules) ? explode('|', $rules) : (array)$rules;


        foreach ($ruleList as $rule) {
            if (is_callable($rule)) {
                $result = $rule($value);
                if (is_string($result)) {
                    $error[$fieldName] = $result;
                    return false;
                }
                continue;
            }

            $ruleName = $rule;
            $param = null;

            if (strpos($rule, ':') !== false) {
                [$ruleName, $param] = explode(':', $rule, 2);
            }

            switch ($ruleName) {
                case 'required':
                    if (trim($value) === '') {
                        $errors[$fieldName] = "O campo $label é obrigatório.";
                    }
                    break;

                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$fieldName] = "Informe um $label válido (ex: nome@exemplo.com).";
                    }
                    break;

                case 'phone':
                    if (!preg_match('/^\+?[0-9\s\-().]{7,20}$/', $value)) {
                        $errors[$fieldName] = "Informe um número $label válido com formato DDD.";
                    }
                    break;

                case 'identifier':
                    if (!preg_match('/^[a-zA-Z0-9_-]{3,}$/', $value)) {
                        $errors[$fieldName] = "O $label deve conter pelo menos 3 caracteres alfanuméricos, traço ou sublinhado.";
                    }
                    break;

                case 'name':
                    if (!preg_match('/^[\p{L}\'\- ]+$/u', $value)) {
                        $errors[$fieldName] = "O $label deve conter apenas letras, espaços ou acentos.";
                    }
                    break;

                case 'range':
                    $range = array_map('trim', explode(',', $param, 2));
                    $val = intval($value);
                    if ($val < (int)$range[0] || $val > (int)$range[1]) {
                        $errors[$fieldName] = "O valor de $label deve estar entre {$range[0]} e {$range[1]}.";
                    }
                    break;

                case 'min':
                    if (strlen($value) < (int)$param) {
                        $errors[$fieldName] = "O campo $label deve ter no mínimo $param caracteres.";
                    }
                    break;

                case 'max':
                    if (strlen($value) > (int)$param) {
                        $errors[$fieldName] = "O campo $label deve ter no máximo $param caracteres.";
                    }
                    break;

                case 'pattern':
                    if (!preg_match($param, $value)) {
                        $errors[$fieldName] = "O formato de $label é inválido.";
                    }
                    break;

                case 'in':
                    $options = array_map('trim', explode(',', $param));
                    if (!in_array($value, $options)) {
                        $errors[$fieldName] = "O valor de $label deve ser um dos seguintes: " . implode(', ', $options) . ".";
                    }
                    break;

                case 'num':
                    if (!is_numeric($value)) {
                        $errors[$fieldName] = "O campo $label deve conter um número válido.";
                    }
                    break;
                case 'bool':
                    if (!in_array($value, [0, 1, '0', '1', true, false], true)) {
                        $errors[$fieldName] = "O campo $label deve ser verdadeiro ou falso.";
                    }
                    break;

                case 'int':
                    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $errors[$fieldName] = "O campo $label deve ser um número inteiro.";
                    }
                    break;

                case 'float':
                    if (filter_var($value, FILTER_VALIDATE_FLOAT) === false) {
                        $errors[$fieldName] = "O campo $label deve ser um número decimal.";
                    }
                    break;

                case 'date':
                    $timestamp = strtotime($value);
                    if ($timestamp === false) {
                        $errors[$fieldName] = "A data informada em $label é inválida.";
                    } elseif ($param === 'future' && $timestamp <= time()) {
                        $errors[$fieldName] = "A $label deve ser uma data futura.";
                    } elseif ($param === 'past' && $timestamp >= time()) {
                        $errors[$fieldName] = "A $label deve ser uma data passada.";
                    }
                    break;
                case 'same':
                    if ($value !== ($fields[$param][0] ?? null)) {
                        $errors[$fieldName] = "O campo $label deve ser igual ao campo " . ucfirst(str_replace('_', ' ', $param)) . ".";
                    }
                    break;
                case 'different':
                    if ($value === ($fields[$param][0] ?? null)) {
                        $errors[$fieldName] = "O campo $label deve ser diferente de " . ucfirst(str_replace('_', ' ', $param)) . ".";
                    }
                    break;
            }

            if ($errors) break; // parar na primeira falha do campo
        }
    }

    return empty($errors);;
}



/**
 * Obtém e valida um campo do $_POST.
 *
 * Retorna o valor validado se for válido, ou null se inválido.
 * Armazena o erro na variavel $error passado por referência.
 * Se z vzriavel de referencia ja tiver erro, ele não armazena 
 *
 * @param string $nome Nome do campo em $_POST
 * @param string|array $validateRules Regras de validação (string separada por | ou array)
 * @param array &$erros Array de erros acumulados por referência
 * @return mixed|null Valor validado ou null se inválido
 * @example $email = posted('email', "required|email|pattern:/gmail.com$/", $err); 
 */
function posted(string $field, string $validateRules = '', ?string &$error): ?string
{
    if (str_contains($field, ': ')) {
        $fieldLabel = explode(': ', $field, 2) + [null, null];
        $field = trim($fieldLabel[0] ?? $field);
        $label = trim($fieldLabel[1] ?? $field);
    } else {
        $label = $field;
    }


    $valor = $_POST[$field] ?? '';
    $valor = filter_var($valor, FILTER_DEFAULT);

    if (!validate([$label => [$valor, $validateRules]], $err)) {
        if (!$error) $error = $err[$label];
        return null;
    }
    return is_string($valor) ? trim($valor) : $valor;
}

/**
 * Summary of validate_file
 * @param array $file
 * @param array{
 *   max?:string,
 *   ext?:array,
 *   type?:string,
 *   mime?:array,
 * } $rules: max | ext | mime
 * @param mixed $error receives the description of error in case of any
 * @return bool
 */
function validate_file(array $file, array $rules, &$error = null): bool
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Erro ao carregar o arquivo.';
        return false;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $size = $file['size'];

    if (isset($rules['max']) && $size > $rules['max']) {
        $error = 'Arquivo excede o tamanho máximo permitido.';
        return false;
    }

    if (isset($rules['ext']) && !in_array($ext, (array)$rules['ext'])) {
        $error = 'Extensão de arquivo inválida.';
        return false;
    }

    if (isset($rules['type']) && !in_array($file['type'], (array)$rules['mime'])) {
        $error = 'Tipo de arquivo inválido.';
        return false;
    }

    if (isset($rules['mime'])) {
        $type = mime_content_type($file['tmp_name']);
        if (!in_array($type, $rules['mime'])) {
            $error = 'Tipo de arquivo não permitido.';
            return false;
        }
    }

    return true;
}
