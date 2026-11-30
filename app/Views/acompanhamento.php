<?php
declare(strict_types=1);
$databaseError = $databaseError ?? false;
$methodError = $methodError ?? false;
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acompanhar ônibus · Transporte Escolar Inteligente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/acompanhamento.css" rel="stylesheet">
</head>
<body>
<main class="tracking-container" id="conteudo">
    <div class="page-heading">
        <div><p class="eyebrow">TRANSPORTE ESCOLAR INTELIGENTE</p><h1>Acompanhar ônibus</h1><p>Selecione sua rota e seu ponto para explorar a previsão.</p></div>
        <span class="demo-pill">Simulação</span>
    </div>
    <p class="notice"><strong>Movimento e horários fictícios.</strong> Rotas, pontos e ônibus vêm do banco de dados. O circuito é ilustrativo, sem escala ou GPS real.</p>
<?php if ($methodError): ?>
    <section class="panel empty-state"><h2>Método não permitido</h2><p>Abra esta página pelo navegador para consultar o acompanhamento.</p></section>
<?php elseif ($databaseError): ?>
    <section class="panel empty-state" role="alert"><h2>Não foi possível carregar as rotas</h2><p>Confira se o MySQL do XAMPP está iniciado, importe os scripts do banco e verifique a configuração da conexão. Depois, recarregue esta página.</p><a class="tracking-button" href="acompanhamento.php">Tentar novamente</a></section>
<?php elseif (!$rotas): ?>
    <section class="panel empty-state"><h2>Nenhuma rota cadastrada</h2><p>Cadastre uma rota, seus pontos e pelo menos um ônibus para iniciar a demonstração.</p></section>
<?php else: ?>
    <noscript><p class="notice">Ative o JavaScript para visualizar o circuito, selecionar o ponto e executar a simulação. A escolha da rota continua disponível abaixo.</p></noscript>
    <div class="tracking-grid">
        <aside class="panel">
            <h2>Seu embarque</h2>
            <form method="get" action="acompanhamento.php" id="route-form">
                <label for="route">Rota e região</label>
                <select id="route" name="rota"><?php foreach ($rotas as $rota): ?>
                    <option value="<?= e($rota['id']) ?>" <?= (int) $rota['id'] === $rotaId ? 'selected' : '' ?>><?= e($rota['nome'] . ' · ' . $rota['regiao']) ?></option>
                <?php endforeach; ?></select>
                <noscript><button class="tracking-button" type="submit">Selecionar rota</button></noscript>
            </form>
            <label for="stop">Ponto de embarque</label>
            <select id="stop" disabled><option value="">Carregando pontos…</option></select>
            <div id="arrival" class="arrival-box" aria-live="polite"><p>Aguardando a simulação.</p></div>
            <h3>Ônibus desta rota</h3><div id="buses"></div>
            <div class="tracking-actions">
                <button class="tracking-button" id="pause" type="button" disabled>Pausar simulação</button>
                <button class="tracking-button secondary" id="reset" type="button" disabled>Reiniciar demonstração</button>
            </div>
            <p class="small">1 segundo real equivale a 15 segundos de trajeto. A previsão considera uma velocidade fictícia constante.</p>
        </aside>
        <section class="panel map-panel" aria-label="Circuito da rota selecionada">
            <div class="map-heading"><div><h2 id="map-title">Circuito ilustrativo</h2><p class="small">Pontos distribuídos esquematicamente, sem escala</p></div><span class="state-pill" id="state">Aguardando</span></div>
            <p id="tracking-empty" class="notice" hidden></p>
            <svg id="map" viewBox="0 0 800 500" role="img" aria-label="Circuito ilustrativo com pontos e ônibus simulados"></svg>
            <div class="map-legend"><span><i class="legend-stop"></i>Ponto</span><span><i class="legend-selected"></i>Ponto selecionado</span><span><i class="legend-bus"></i>Ônibus simulado</span></div>
            <p class="small" id="clock"></p>
        </section>
    </div>
    <script type="application/json" id="tracking-data"><?= json_encode(['routes' => $dados, 'selected' => $rotaId], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
    <script src="assets/js/simulacao-core.js" defer></script>
    <script src="assets/js/simulacao.js" defer></script>
<?php endif; ?>
</main>
</body>
</html>
