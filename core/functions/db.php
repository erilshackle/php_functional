<?php

/**
 * Retorna instância única de PDO.
 *
 * @return PDO
 */
function db(): PDO
{
    static $connection = null;

    if ($connection === null) {
        $db = Config::get('database'); // obtem a configuracao a partir do arquivo configs/config.php
        $dsn = match ($db["driver"]) {
            'mysql' => "mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset={$db['charset']}",
            'pgsql' => "pgsql:host={$db['host']};port={$db['port']};dbname={$db['database']}",
            'sqlite' => "sqlite:{$db['dbname']}",
            default => $db["url"] ?? throw new Exception("Driver de database desconhecido: {$db['driver']}"),
        };

        try {
            $connection = new PDO($dsn, $db['username'], $db['password'], array_merge([
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ], $db['options'] ?? []));
        } catch (Throwable $e) {
            throw new Exception("Database Connection Error: " . $e->getMessage());
        }
    }
    return $connection;
}

/**
 * Executa uma query e retorna PDOStatement.
 */
function db_query(string $sql, array $params = []): PDOStatement|false
{
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        db_error_message($e);
        return false;
    }
}

/**
 * Executa comando (INSERT, UPDATE, DELETE) e retorna bool.
 */
function db_execute(string $sql, array $params = []): bool
{
    return db_query($sql, $params) !== false;
}

/**
 * Executa uma transação na base de dados, garantindo que
 * se em caso de error, as alterações sejam desfeitas.
 *
 * @param callable(PDO) $callback Função que receberá a conexão como 
 *   parametro e executará as operações na base de dados.
 *
 * @return mixed O resultado da função callback.
 *
 * @throws Throwable Se uma exce o for lan ada durante
 *   a execu o da fun o callback.
 */
function db_transaction(callable $callback)
{
    $conn = db();
    $conn->beginTransaction();
    try {
        $result = $callback($conn);
        $conn->commit();
        return $result ?: true;
    } catch (Throwable $e) {
        $conn->rollBack();
        throw $e;
    }
}

/**
 * Insere dados e retorna o ID.
 */
function db_insert(string $table, array $data): int|false
{
    $cols   = implode(", ", array_keys($data));
    $marks  = implode(", ", array_fill(0, count($data), "?"));
    $sql    = "INSERT INTO {$table} ({$cols}) VALUES ({$marks})";

    if (db_execute($sql, array_values($data))) {
        return (int) db()->lastInsertId();
    }
    return false;
}

/**
 * Atualiza registros e retorna número de linhas afetadas.
 */
function db_update(string $table, array $data, string $where, array $params = []): int|false
{
    $set = implode(", ", array_map(fn($col) => "{$col} = ?", array_keys($data)));
    $sql = "UPDATE {$table} SET {$set} WHERE {$where}";

    $stmt = db_query($sql, array_merge(array_values($data), $params));
    return $stmt ? $stmt->rowCount() : false;
}

/**
 * Deleta registros e retorna número de linhas afetadas.
 */
function db_delete(string $table, string $where, array $params = []): int|false
{
    $sql  = "DELETE FROM {$table} WHERE {$where}";
    $stmt = db_query($sql, $params);
    return $stmt ? $stmt->rowCount() : false;
}

/**
 * Faz um SELECT e retorna todos os resultados.
 */
function db_select(string $fromTable, string $where, array $params = []): array
{
    $sql = "SELECT * FROM `$fromTable` WHERE $where";
    $stmt = db_query($sql, $params);
    $one = $one = preg_match('/LIMIT\s+1\s*(;)?\s*$/i', $sql);
    return $one ? ($stmt->fetch() ?: []) : $stmt->fetchAll();
}

/**
 * Paginação simples.
 *
 * @return array [data, total, page, per_page, total_pages]
 */
function db_paginate(string $table, ?string $where = null, array $params = [], int $page = 1, int $perPage = 10): array
{
    $sql = "SELECT * FROM `$table`";
    $sql .= $where ? " WHERE $where" : '';

    $offset = ($page - 1) * $perPage;
    $pagedSql = $sql . " LIMIT {$perPage} OFFSET {$offset}";

    $data = db_query($pagedSql, $params)?->fetchAll();

    // total
    $countSql = "SELECT COUNT(*) as total FROM ({$sql}) as sub";
    $total = db_query($countSql, $params)?->fetchColumn()['total'] ?? 0;

    return [
        'data'        => $data,
        'total'       => (int) $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => (int) ceil($total / $perPage)
    ];
}

/**
 * Exibe ou retorna mensagem de erro do banco.
 */
function db_error_message(Throwable $e, bool $print = false)
{
    $msg = $e->getMessage();
    $error = 'Erro interno na conexão à base de dados';

    // Chave duplicada (MySQL, PostgreSQL)
    if (str_contains($msg, 'Duplicate entry') || str_contains($msg, 'unique constraint')) {
        $error = "Já existe um registro com esse valor. Use um valor diferente.";
    }

    // Violação de chave estrangeira
    elseif (str_contains($msg, 'foreign key constraint') || str_contains($msg, 'violates foreign key')) {
        $error = "Não é possível excluir ou alterar este item porque ele está relacionado a outros dados.";
    }

    // Campo obrigatório não preenchido
    elseif (str_contains($msg, 'cannot be null') || str_contains($msg, 'violates not-null constraint')) {
        $error = "Um dos campos obrigatórios não foi preenchido.";
    }

    // Valor muito grande para o campo
    elseif (str_contains($msg, 'Data too long') || str_contains($msg, 'value too long')) {
        $error = "Um dos campos recebeu um valor maior do que o permitido.";
    }

    // Coluna desconhecida
    elseif (str_contains($msg, 'Unknown column') || str_contains($msg, 'undefined column')) {
        $error = "Erro interno: coluna desconhecida. Verifique a estrutura da base de dados.";
    }

    // Violação de integridade genérica
    elseif (str_contains($msg, 'SQLSTATE[23000]') || str_contains($msg, 'integrity constraint')) {
        $error = "Dados inválidos ou inconsistentes foram enviados.";
    }

    // Erro de sintaxe SQL
    elseif (str_contains($msg, 'SQLSTATE[42000]') || str_contains($msg, 'syntax error')) {
        $error = "Erro de sintaxe na consulta SQL. Contate o suporte técnico.";
    }

    error_log("[DB ERROR] " . $msg);
    if ($print) {
        if (php_sapi_name() === 'cli') {
            echo "Erro no database: " . $msg . PHP_EOL;
        } else {
            http_response_code(500);
            echo json_encode(['error' => $error]);
        }
    } else {
        return (env('APP_DEBUG', '0'))
            ? '[Erro técnico] ' . $error
            : "Ocorreu um erro ao processar a operação. Tente novamente ou contate o suporte.";
    }
}
