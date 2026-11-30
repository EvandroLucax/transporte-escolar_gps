<?php
// Roteador do servidor de desenvolvimento do PHP.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?? '');
if ($path==='/' || $path==='/index.php') {
    $_SERVER['SCRIPT_NAME']='/index.php';
    require dirname(__DIR__).'/index.php';
} elseif ($path==='/acompanhamento.php') {
    $_SERVER['SCRIPT_NAME']=$path;
    require dirname(__DIR__).'/acompanhamento.php';
} elseif (!str_contains($path,'..') && !str_contains($path,'\\') &&
    preg_match('~^/(assets|docs/concepts)/[a-zA-Z0-9_./-]+\.(css|js|svg|png|html)$~D',$path)) {
    return false;
} else { http_response_code(404); echo 'Página não encontrada.'; }
