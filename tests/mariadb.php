<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

// Nunca usa config/database*.php: o banco de teste precisa ser explícito e novo.
$dsn = getenv('TEST_DB_DSN') ?: '';
if (!preg_match('/^mysql:.*(?:^|;)dbname=(transporte_escolar_test_[a-z0-9_]+)(?:;|$)/', $dsn, $matches)) {
    throw new RuntimeException('Defina TEST_DB_DSN com um banco novo chamado transporte_escolar_test_*.');
}
$databaseName = $matches[1];
$serverDsn = preg_replace('/;dbname=[^;]+/', '', $dsn);
$db = new PDO($serverDsn, getenv('TEST_DB_USER') ?: 'root', getenv('TEST_DB_PASSWORD') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$existing = $db->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
$existing->execute([$databaseName]);
if ($existing->fetchColumn() !== false) {
    throw new RuntimeException('O banco de teste já existe. Use outro nome para preservar seu conteúdo.');
}
$checks = 0;
$created = false;

function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FALHOU: ' . $label);
    }
    $checks++;
    echo "OK: $label\n";
}

function invalid(callable $operation, string $field): void {
    try {
        $operation();
    } catch (ValidationException $error) {
        check(isset($error->errors[$field]), 'validação MariaDB: ' . $field);
        return;
    }
    throw new RuntimeException('A operação deveria rejeitar o campo ' . $field);
}

function constrained(callable $operation, string $label): void {
    try {
        $operation();
    } catch (PDOException $error) {
        check(in_array($error->errorInfo[1] ?? 0, [1062, 1451, 1452, 4025], true), $label);
        return;
    }
    throw new RuntimeException('MariaDB deveria impedir: ' . $label);
}

try {
    // O nome foi validado acima. CREATE sem IF NOT EXISTS protege o teste de corridas.
    $db->exec('CREATE DATABASE `' . $databaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $created = true;
    $schema = preg_replace('/\btransporte_escolar\b/', $databaseName, file_get_contents(ROOT_PATH . '/database/schema.sql'));
    $seed = preg_replace('/\btransporte_escolar\b/', $databaseName, file_get_contents(ROOT_PATH . '/database/seed.sql'));
    $db->exec($schema);
    $db->exec($seed);
    $rotas = new Rota($db);
    $pontos = new Ponto($db);
    $onibus = new Onibus($db);
    check(count($rotas->all()) === 3 && count($pontos->all()) === 12 && count($onibus->all()) === 6, 'schema e seed reais importados no MariaDB');
    $tableNames = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    sort($tableNames);
    check($tableNames === ['onibus', 'pontos', 'rotas'], 'as três tabelas foram criadas');
    $portal = preg_replace('/^--.*$/m', '', file_get_contents(ROOT_PATH . '/database/portal.sql'));
    foreach (explode(';', $portal) as $sql) {
        if (trim($sql) !== '') { $db->query($sql)->closeCursor(); }
    }
    foreach ($rotas->all() as $rota) {
        check((int) $rota['total_pontos'] === 4 && (int) $rota['total_onibus'] === 2, 'relacionamentos da rota ' . $rota['id']);
        check(array_map('intval', array_column($pontos->forRoute((int) $rota['id']), 'ordem')) === [1, 2, 3, 4], 'ordem de pontos da rota ' . $rota['id']);
    }
    constrained(fn() => $db->exec('DELETE FROM rotas WHERE id = 1'), 'FK impede apagar rota vinculada');
    constrained(fn() => $db->exec("INSERT INTO pontos (nome, ordem, rota_id) VALUES ('Órfão', 1, 99999)"), 'FK impede ponto órfão');
    constrained(fn() => $db->exec("INSERT INTO onibus (codigo, capacidade, rota_id) VALUES ('Órfão', 40, 99999)"), 'FK impede ônibus órfão');
    constrained(fn() => $db->exec("INSERT INTO pontos (nome, ordem, rota_id) VALUES ('Duplicado', 1, 1)"), 'UNIQUE impede ordem duplicada por rota');
    constrained(fn() => $db->exec("INSERT INTO onibus (codigo, capacidade, rota_id) VALUES ('escolar 01', 40, 1)"), 'UNIQUE usa collation sem distinguir maiúsculas');
    constrained(fn() => $db->exec("INSERT INTO rotas (nome, regiao, duracao_min) VALUES ('Inválida', 'Centro', 181)"), 'CHECK restringe duração');
    constrained(fn() => $db->exec("INSERT INTO pontos (nome, ordem, rota_id) VALUES ('Inválido', 100, 1)"), 'CHECK restringe ordem');
    constrained(fn() => $db->exec("INSERT INTO onibus (codigo, capacidade, rota_id) VALUES ('Inválido', 101, 1)"), 'CHECK restringe capacidade');
    invalid(fn() => $onibus->save(['codigo' => 'escolar 01', 'capacidade' => 40, 'rota_id' => 1]), 'codigo');
    invalid(fn() => $pontos->save(['nome' => 'Duplicado', 'ordem' => 1, 'rota_id' => 1]), 'ordem');
    invalid(fn() => $rotas->delete(1), 'geral');
    $routeId = $rotas->save(['nome' => 'Rota São João 🚌', 'regiao' => "'; DROP TABLE rotas;--", 'duracao_min' => 10]);
    $pointId = $pontos->save(['nome' => 'Escola ação', 'ordem' => 1, 'rota_id' => $routeId]);
    $busId = $onibus->save(['codigo' => 'TESTE-01', 'capacidade' => 35, 'rota_id' => $routeId]);
    check($rotas->find($routeId)['nome'] === 'Rota São João 🚌' && count($rotas->all()) === 4, 'utf8mb4 e consultas parametrizadas');
    check(count($pontos->forRoute($routeId)) === 1 && count($onibus->forRoute($routeId)) === 1, 'cadastros disponíveis para acompanhamento');
    $rotas->save(['nome' => 'Rota editada', 'regiao' => 'Norte', 'duracao_min' => 12], $routeId);
    $pontos->save(['nome' => 'Ponto editado', 'ordem' => 2, 'rota_id' => $routeId], $pointId);
    $onibus->save(['codigo' => 'TESTE-01', 'capacidade' => 36, 'rota_id' => $routeId], $busId);
    check((int) $rotas->find($routeId)['duracao_min'] === 12 && (int) $pontos->find($pointId)['ordem'] === 2 && (int) $onibus->find($busId)['capacidade'] === 36, 'edições persistem nos três Models');
    $pontos->delete($pointId);
    $onibus->delete($busId);
    $rotas->delete($routeId);
    check($rotas->find($routeId) === null && count($rotas->all()) === 3, 'exclusão de dependências libera rota');
    require __DIR__ . '/portal-mariadb.php';
    testarPortal($db);
    echo "\n$checks verificações passaram no MariaDB.\n";
} finally {
    if ($created) {
        $db->exec('DROP DATABASE `' . $databaseName . '`');
    }
}
