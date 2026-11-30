<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('CREATE TABLE rotas (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, regiao TEXT NOT NULL, duracao_min INTEGER NOT NULL);
CREATE TABLE pontos (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT NOT NULL, referencia TEXT NOT NULL DEFAULT "", ordem INTEGER NOT NULL, rota_id INTEGER NOT NULL REFERENCES rotas(id) ON DELETE RESTRICT, UNIQUE(rota_id, ordem));
CREATE TABLE onibus (id INTEGER PRIMARY KEY AUTOINCREMENT, codigo TEXT NOT NULL UNIQUE, capacidade INTEGER NOT NULL, rota_id INTEGER NOT NULL REFERENCES rotas(id) ON DELETE RESTRICT)');
$db->exec('CREATE TABLE veiculos (id INTEGER PRIMARY KEY REFERENCES onibus(id), situacao TEXT NOT NULL)');
$seed = preg_replace('/^USE transporte_escolar;\r?$/m', '', file_get_contents(ROOT_PATH . '/database/seed.sql'));
$db->exec($seed);
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FALHOU: ' . $label);
    $checks++;
    echo "OK: $label\n";
}
function renderTracking(array $data): string {
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT_PATH . '/app/Views/acompanhamento.php';
    return ob_get_clean();
}

$controller = new AcompanhamentoController($db);
$response = $controller->index([]);
check(count($response['data']['rotas']) === 3, 'lista das rotas persistidas');
check(count($response['data']['dados']) === 1, 'payload contém somente a rota selecionada');
$selected = $response['data']['dados'][0];
check(count($selected['pontos']) === 4 && count($selected['onibus']) === 2, 'pontos e ônibus da rota vêm do banco');
check(array_map('intval', array_column($selected['pontos'], 'ordem')) === [1, 2, 3, 4], 'pontos em ordem de embarque');
foreach ([null, 'abc', '-4', '999999', ['1'], true, '1.5'] as $invalid) {
    $fallback = $controller->index(['rota' => $invalid]);
    check($fallback['data']['rotaId'] === $response['data']['rotaId'], 'seleção inválida usa primeira rota');
}
$data = $controller->index(['rota' => 2])['data'];
check($data['rotaId'] === 2 && $data['dados'][0]['id'] === 2, 'rota solicitada selecionada');
check(array_unique(array_map('intval', array_column($data['dados'][0]['pontos'], 'rota_id'))) === [2], 'pontos de outra rota não vazam');
check(array_unique(array_map('intval', array_column($data['dados'][0]['onibus'], 'rota_id'))) === [2], 'ônibus de outra rota não vazam');

$rotas = new Rota($db);
$pontos = new Ponto($db);
$onibus = new Onibus($db);
$routeId = $rotas->save(['nome' => 'Rota nova', 'regiao' => 'Centro', 'duracao_min' => 13]);
$late = $pontos->save(['nome' => 'Último', 'ordem' => 20, 'rota_id' => $routeId]);
$first = $pontos->save(['nome' => 'Primeiro', 'ordem' => 3, 'rota_id' => $routeId]);
$bus = $onibus->save(['codigo' => 'Novo 01', 'capacidade' => 35, 'rota_id' => $routeId]);
$data = $controller->index(['rota' => $routeId])['data'];
check($data['dados'][0]['duracao'] === 13 && count($data['dados'][0]['onibus']) === 1, 'novos cadastros alimentam duração e frota');
check(array_column($data['dados'][0]['pontos'], 'nome') === ['Primeiro', 'Último'], 'ordem do banco independe da ordem de inserção');
$attack = '</script><script>alert("x")</script>';
$pontos->save(['nome' => $attack, 'ordem' => 3, 'rota_id' => $routeId], $first);
$rotas->save(['nome' => '<img src=x>', 'regiao' => 'Teste', 'duracao_min' => 11], $routeId);
$data = $controller->index(['rota' => $routeId])['data'];
check($data['dados'][0]['duracao'] === 11 && $data['dados'][0]['pontos'][0]['nome'] === $attack, 'edições aparecem na consulta seguinte');
$html = renderTracking($data);
preg_match('/<script type="application\/json" id="tracking-data">(.*?)<\/script>/s', $html, $matches);
$payload = json_decode($matches[1] ?? '', true, 512, JSON_THROW_ON_ERROR);
check(strpos($html, $attack) === false && strpos($matches[1], '\\u003C') !== false && $payload['routes'][0]['pontos'][0]['nome'] === $attack, 'JSON preserva o dado sem fechar a tag script');
check(strpos($html, '<img src=x>') === false && strpos($html, '&lt;img src=x&gt;') !== false, 'rótulos HTML escapados');
check(substr_count($html, '<main ') === 1 && strpos($html, 'simulacao-core.js') !== false && strpos($html, 'simulacao.js') !== false, 'View inclui o fluxo completo');

$pontos->delete($late);
$pontos->delete($first);
$data = $controller->index(['rota' => $routeId])['data'];
check($data['dados'][0]['pontos'] === [] && count($data['dados'][0]['onibus']) === 1, 'rota sem pontos preserva o estado vazio');
$onibus->delete($bus);
check($controller->index(['rota' => $routeId])['data']['dados'][0]['onibus'] === [], 'rota sem ônibus preserva o estado vazio');
$db->exec('DELETE FROM pontos; DELETE FROM onibus; DELETE FROM rotas');
$html = renderTracking($controller->index([])['data']);
check(strpos($html, 'Nenhuma rota cadastrada') !== false && strpos($html, 'tracking-data') === false, 'banco sem rotas renderiza mensagem sem inicializar simulação');
echo "\n$checks verificações de acompanhamento passaram.\n";
