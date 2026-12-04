<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

require_once ROOT_PATH . '/app/Core/web.php';
sessao();
$user = $_SESSION['demo_user'] ?? null;
header('Content-Type: text/html; charset=UTF-8');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$databaseError = false;
$methodError = !in_array($method, ['GET', 'HEAD'], true);
$rotas = [];
$rotaId = 0;
$dados = [];

if ($methodError) {
    http_response_code(405);
    header('Allow: GET, HEAD');
} else {
    try {
        $db = Database::connect();
        if (isset($_SESSION['demo_user'])) {
            $user = $_SESSION['demo_user'];
        } elseif (isset($_SESSION['uid'])) {
            $user = (new Usuario($db))->perfil((int)$_SESSION['uid']);
        }
        $response = (new AcompanhamentoController($db))->index($_GET);
        $rotas = $response['data']['rotas'];
        $rotaId = $response['data']['rotaId'];
        $dados = $response['data']['dados'];
    } catch (PDOException $error) {
        http_response_code(503);
        $databaseError = true;
        // Credenciais e detalhes internos da conexão não são enviados ao navegador.
        error_log('Não foi possível consultar o banco no acompanhamento.');
    }
}

require __DIR__ . '/app/Views/acompanhamento.php';
