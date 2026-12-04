<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require_once ROOT_PATH . '/app/Core/web.php';
sessao();
$sec=$_GET['p'] ?? 'inicio';
$user=null;
try {
    $method=$_SERVER['REQUEST_METHOD'];
    if (!in_array($method,['GET','HEAD','POST'],true)) { throw new HttpErro(405,'Método não permitido.'); }
    if ($method==='POST') { checar_csrf(); }
    if ($sec==='sair' && $method==='POST') {
        $_SESSION=[]; session_regenerate_id(true); ir(url_tei());
    }
    $db=Database::connect();
    $contas=new Usuario($db);
    if (isset($_SESSION['demo_user'])) {
    $user = $_SESSION['demo_user'];
    } elseif (isset($_SESSION['uid'])) {
        $user = $contas->perfil((int)$_SESSION['uid']);
    }
    $cadastros=require ROOT_PATH . '/config/cadastros.php';
    if (is_string($sec) && isset($cadastros[$sec])) {
        (new CadastroController($db))->executar($sec,$cadastros[$sec],$user,$method);
    } elseif ($sec==='avisos') {
        exigir_perfil($user,false);
        (new SalaController($db))->executar($user,$method);
    } elseif ($sec==='login') {
    $erro='';
    $email='';

    if ($method==='POST') {
        $email=is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $senha=is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';

        if ($email !== '' && $senha !== '') {
            $nome = explode('@', $email)[0];

            $demoUser=[
            'id'=>0,
            'nome'=>$nome,
            'perfil'=>'gestao',
            'rota_id'=>null
        ];

            $destino=$_SESSION['retorno'] ?? url_tei();

            session_regenerate_id(true);

            $_SESSION=[
                'demo_user'=>$demoUser,
                'csrf'=>bin2hex(random_bytes(32)),
                'atividade'=>time()
            ];

            ir($destino);
        }

        http_response_code(422);
        $erro='Informe um e-mail e uma senha para continuar.';
    }

    pagina('login','Entre na sua conta','login',compact('user','erro','email'));
    } elseif ($sec==='inicio' && $method!=='POST') {
        $rotas=(new Rota($db))->all();
        $totais=['rotas'=>count($rotas),'pontos'=>array_sum(array_column($rotas,'total_pontos')),
            'onibus'=>array_sum(array_column($rotas,'total_onibus'))];
        pagina('inicio','Início','inicio',compact('user','totais'));
    } elseif ($sec==='inicio' || $sec==='sair') {
        throw new HttpErro(405,'Método não permitido para esta página.');
    } else { throw new HttpErro(404,'Página não encontrada.'); }
} catch (HttpErro $e) {
    http_response_code($e->status);
    pagina('erro','Não foi possível continuar','', ['mensagem'=>$e->getMessage(),'user'=>$user]);
} catch (PDOException $e) {
    http_response_code(503);
    error_log('TEI: falha de banco. Código ' . $e->getCode());
    pagina('erro','Serviço indisponível','',['mensagem'=>'Confira se o MySQL está ativo e se a instalação do banco foi concluída.','user'=>$user]);
}
