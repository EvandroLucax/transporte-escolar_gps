<?php
declare(strict_types=1);


function sessao(): void {
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';

    session_name('TEI' . substr(hash('sha256', $path), 0, 12));
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'path' => $path,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);

    session_start();

    if (isset($_SESSION['atividade']) && time() - $_SESSION['atividade'] > 3600) {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    $_SESSION['atividade'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: origin-when-cross-origin');

    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: https://tiles.stadiamaps.com; connect-src 'self' https://router.project-osrm.org; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
}

function url_tei(string $pagina='inicio',array $params=[]): string {
    if ($pagina==='acompanhar') { return 'acompanhamento.php' . ($params ? '?' . http_build_query($params) : ''); }
    return 'index.php?' . http_build_query(['p'=>$pagina]+$params);
}
function ir(string $destino): void { header('Location: ' . $destino,true,303); exit; }
function csrf(): string {
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf'] ?? '') . '">';
}
function checar_csrf(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) {
        throw new HttpErro(403,'A sessão do formulário expirou. Reabra a página e tente novamente.');
    }
}
function pagina(string $arquivo,string $titulo,string $ativa,array $dados=[]): void {
    extract($dados,EXTR_SKIP);
    require ROOT_PATH . '/app/Views/layout/topo.php';
    require ROOT_PATH . '/app/Views/' . $arquivo . '.php';
    require ROOT_PATH . '/app/Views/layout/rodape.php';
}
function exigir_perfil(?array $user,bool $gestao): void {
    if (!$user) {
        if ($_SERVER['REQUEST_METHOD']==='GET') {
            $_SESSION['retorno']='index.php?' . http_build_query(array_intersect_key($_GET,array_flip(['p','acao','id','rota'])));
        }
        ir(url_tei('login'));
    }
    if ($gestao && $user['perfil']!=='gestao') { throw new HttpErro(403,'Esta área é reservada à gestão escolar.'); }
}
