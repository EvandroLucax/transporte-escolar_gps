<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

// Isolado: estes testes não acessam o banco configurado para a aplicação.
$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('CREATE TABLE rotas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    regiao TEXT NOT NULL,
    duracao_min INTEGER NOT NULL CHECK (duracao_min BETWEEN 1 AND 180)
);
CREATE TABLE pontos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    referencia TEXT NOT NULL DEFAULT "",
    ordem INTEGER NOT NULL CHECK (ordem BETWEEN 1 AND 99),
    rota_id INTEGER NOT NULL REFERENCES rotas(id) ON DELETE RESTRICT,
    UNIQUE (rota_id, ordem)
);
CREATE TABLE onibus (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    codigo TEXT NOT NULL UNIQUE,
    capacidade INTEGER NOT NULL CHECK (capacidade BETWEEN 1 AND 100),
    rota_id INTEGER NOT NULL REFERENCES rotas(id) ON DELETE RESTRICT
)');
$db->exec('CREATE TABLE veiculos (id INTEGER PRIMARY KEY REFERENCES onibus(id), situacao TEXT NOT NULL)');
$seed = preg_replace('/^USE transporte_escolar;\s*$/m', '', file_get_contents(ROOT_PATH . '/database/seed.sql'));
$db->exec($seed);
$checks = 0;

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
        check(isset($error->errors[$field]), 'validação de ' . $field);
        return;
    }
    throw new RuntimeException('A operação deveria rejeitar o campo ' . $field);
}

function constrained(callable $operation, string $label): void {
    try {
        $operation();
    } catch (PDOException $error) {
        check($error->getCode() === '23000', $label);
        return;
    }
    throw new RuntimeException('O banco deveria impedir: ' . $label);
}

$rotas = new Rota($db);
$pontos = new Ponto($db);
$onibus = new Onibus($db);
check(count($rotas->all()) === 3 && count($pontos->all()) === 12 && count($onibus->all()) === 6, 'seed contém 3 rotas, 12 pontos e 6 ônibus');
foreach ($rotas->all() as $rota) {
    check((int) $rota['total_pontos'] === 4 && (int) $rota['total_onibus'] === 2, 'contagens relacionadas da rota ' . $rota['id']);
    check(array_map('intval', array_column($pontos->forRoute((int) $rota['id']), 'ordem')) === [1, 2, 3, 4], 'pontos em ordem na rota ' . $rota['id']);
    check(count($onibus->forRoute((int) $rota['id'])) === 2, 'ônibus filtrados por rota ' . $rota['id']);
}
check($pontos->forRoute(99999) === [] && $onibus->forRoute(99999) === [], 'rota inexistente produz listas vazias');

foreach ([0, 181, '1.5', true, [], null] as $duration) {
    invalid(fn() => $rotas->save(['nome' => 'Teste', 'regiao' => 'Centro', 'duracao_min' => $duration]), 'duracao_min');
}
invalid(fn() => $rotas->save(['nome' => ' ', 'regiao' => 'Centro', 'duracao_min' => 8]), 'nome');
invalid(fn() => $rotas->save(['nome' => str_repeat('á', 101), 'regiao' => 'Centro', 'duracao_min' => 8]), 'nome');
invalid(fn() => $rotas->save(['nome' => 'Teste', 'regiao' => [], 'duracao_min' => 8]), 'regiao');

$routeId = $rotas->save(['nome' => ' Rota de teste ', 'regiao' => 'Centro', 'duracao_min' => 1]);
$otherRouteId = $rotas->save(['nome' => 'Rota alternativa', 'regiao' => 'Sul', 'duracao_min' => 180]);
check($rotas->find($routeId)['nome'] === 'Rota de teste', 'cadastro remove espaços e aceita duração mínima');
check((int) $rotas->find($otherRouteId)['duracao_min'] === 180, 'duração máxima aceita');
$lastPointId = $pontos->save(['nome' => 'Último', 'ordem' => 99, 'rota_id' => $routeId]);
$firstPointId = $pontos->save(['nome' => 'Primeiro', 'ordem' => 1, 'rota_id' => $routeId]);
check(array_map('intval', array_column($pontos->forRoute($routeId), 'id')) === [$firstPointId, $lastPointId], 'consulta respeita ordem do trajeto em vez da ordem de cadastro');
check($pontos->find($firstPointId)['referencia'] === '', 'referência é opcional');
invalid(fn() => $pontos->save(['nome' => 'Repetido', 'ordem' => 1, 'rota_id' => $routeId]), 'ordem');
invalid(fn() => $pontos->save(['nome' => 'Inválido', 'ordem' => 100, 'rota_id' => $routeId]), 'ordem');
invalid(fn() => $pontos->save(['nome' => 'Inválido', 'ordem' => 0, 'rota_id' => $routeId]), 'ordem');
invalid(fn() => $pontos->save(['nome' => 'Inválido', 'referencia' => str_repeat('ç', 161), 'ordem' => 2, 'rota_id' => $routeId]), 'referencia');
foreach ([99999, '1 OR 1=1', true, [], 0] as $invalidRoute) {
    invalid(fn() => $pontos->save(['nome' => 'Inválido', 'ordem' => 2, 'rota_id' => $invalidRoute]), 'rota_id');
}
$otherPointId = $pontos->save(['nome' => 'Mesma ordem em outra rota', 'ordem' => 1, 'rota_id' => $otherRouteId]);
check($otherPointId > 0, 'ordem pode repetir em rotas diferentes');
$pontos->save(['nome' => 'Ponto editado', 'referencia' => 'Praça', 'ordem' => 1, 'rota_id' => $routeId], $firstPointId);
check($pontos->find($firstPointId)['nome'] === 'Ponto editado', 'edição aceita a própria ordem');

$busId = $onibus->save(['codigo' => 'Teste B', 'capacidade' => 1, 'rota_id' => $routeId]);
$otherBusId = $onibus->save(['codigo' => 'Teste A', 'capacidade' => 100, 'rota_id' => $routeId]);
check(array_column($onibus->forRoute($routeId), 'codigo') === ['Teste A', 'Teste B'], 'ônibus têm ordenação estável');
invalid(fn() => $onibus->save(['codigo' => 'Teste B', 'capacidade' => 40, 'rota_id' => $otherRouteId]), 'codigo');
foreach ([0, 101, '4.5', true] as $capacity) {
    invalid(fn() => $onibus->save(['codigo' => 'Teste C', 'capacidade' => $capacity, 'rota_id' => $routeId]), 'capacidade');
}
invalid(fn() => $onibus->save(['codigo' => 'Teste C', 'capacidade' => 40, 'rota_id' => 99999]), 'rota_id');
$onibus->save(['codigo' => 'Teste B', 'capacidade' => 35, 'rota_id' => $otherRouteId], $busId);
check((int) $onibus->find($busId)['rota_id'] === $otherRouteId && count($onibus->forRoute($routeId)) === 1, 'edição transfere ônibus entre rotas');
$rotas->save(['nome' => 'Rota editada', 'regiao' => 'Centro', 'duracao_min' => 12], $routeId);
check((int) $rotas->find($routeId)['duracao_min'] === 12, 'duração editada fica disponível à simulação');
invalid(fn() => $rotas->delete($routeId), 'geral');
invalid(fn() => $rotas->save(['nome' => 'Ausente', 'regiao' => 'Centro', 'duracao_min' => 8], 99999), 'geral');
invalid(fn() => $pontos->delete(99999), 'geral');

$sqlText = "'; DROP TABLE rotas; --";
$injectionId = $rotas->save(['nome' => '<script>alert(1)</script>', 'regiao' => $sqlText, 'duracao_min' => 8]);
check($rotas->find($injectionId)['regiao'] === $sqlText && count($rotas->all()) === 6, 'consultas parametrizadas guardam texto sem executar SQL');
check(e($rotas->find($injectionId)['nome']) === '&lt;script&gt;alert(1)&lt;/script&gt;', 'helper escapa HTML para as Views');

constrained(fn() => $db->exec('DELETE FROM rotas WHERE id = ' . $routeId), 'chave estrangeira também bloqueia exclusão direta');
constrained(fn() => $db->exec("INSERT INTO pontos (nome, ordem, rota_id) VALUES ('Órfão', 1, 99999)"), 'chave estrangeira impede ponto sem rota');
constrained(fn() => $db->exec("INSERT INTO onibus (codigo, capacidade, rota_id) VALUES ('Teste B', 40, 1)"), 'banco impede código duplicado');
constrained(fn() => $db->exec("INSERT INTO pontos (nome, ordem, rota_id) VALUES ('Duplicado', 1, 1)"), 'banco impede ordem duplicada por rota');
constrained(fn() => $db->exec("INSERT INTO rotas (nome, regiao, duracao_min) VALUES ('Inválida', 'Centro', 181)"), 'CHECK impede duração fora dos limites');
constrained(fn() => $db->exec("INSERT INTO onibus (codigo, capacidade, rota_id) VALUES ('Capacidade inválida', 101, 1)"), 'CHECK impede capacidade fora dos limites');

foreach ([$firstPointId, $lastPointId, $otherPointId] as $id) { $pontos->delete($id); }
foreach ([$busId, $otherBusId] as $id) { $onibus->delete($id); }
foreach ([$routeId, $otherRouteId, $injectionId] as $id) { $rotas->delete($id); }
check(count($rotas->all()) === 3 && count($pontos->all()) === 12 && count($onibus->all()) === 6, 'exclusão de filhos libera a rota e preserva dados originais');
check($rotas->find($routeId) === null, 'registro excluído não é encontrado');
echo "\n$checks verificações passaram em SQLite. Para importar e verificar o schema real, execute tests/mariadb.php em um banco de teste explícito.\n";
