<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($titulo) ?> · Transporte Escolar Inteligente</title>
    <?php if ($ativa==='acompanhar'): ?><link rel="stylesheet" href="assets/css/acompanhamento.css"><?php endif; ?>
    <link rel="stylesheet" href="assets/css/portal.css">
    <script src="assets/js/portal.js" defer></script>
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<header class="site-header">
    <div class="wrap brand-row">
        <a class="brand" href="<?= e(url_tei()) ?>"><span class="monograma">TEI</span><span><strong>Transporte Escolar Inteligente</strong><small>Seu caminho para a escola</small></span></a>
        <div class="session"><span class="selo">Projeto acadêmico</span>
        <?php if ($user ?? null): ?><form method="post" action="<?= e(url_tei('sair')) ?>"><?= csrf() ?><button class="link" type="submit">Sair</button></form>
        <?php elseif ($ativa!=='login'): ?><a href="<?= e(url_tei('login')) ?>">Entrar</a><?php endif; ?></div>
    </div>
    <?php if ($ativa!=='login'): ?>
    <div class="wrap menu-mobile" hidden><button id="menu-toggle" type="button" aria-controls="menu-principal" aria-expanded="false">Menu <span aria-hidden="true">▾</span></button></div>
    <nav id="menu-principal" class="wrap nav" aria-label="Navegação principal">
    <?php foreach (['inicio'=>'Início','acompanhar'=>'Acompanhar','rotas'=>'Rotas','pontos'=>'Pontos','onibus'=>'Ônibus',
        'avisos'=>'Avisos','veiculos'=>'Veículos','motoristas'=>'Motoristas','alunos'=>'Alunos'] as $key=>$label):
        if (isset($user) && $user['perfil']!=='gestao' && in_array($key,['veiculos','motoristas','alunos'],true)) { continue; } ?>
        <a href="<?= e(url_tei($key)) ?>" <?= $ativa===$key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?></nav>
    <?php endif; ?>
</header>
<?php if (isset($_SESSION['flash'])): ?><div class="wrap flash" role="status"><?= e($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
