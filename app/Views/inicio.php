<main class="wrap page home" id="conteudo">
    <section class="hero"><div>
        <p class="kicker">Menos incerteza na espera</p>
        <h1>O caminho para a escola<br> começa com informação.</h1>
        <p class="lead">Consulte pontos e trajetos para reduzir a incerteza durante a espera pelo transporte escolar.</p>
        <div class="actions"><a class="btn" href="<?= e(url_tei('acompanhar')) ?>">Acompanhar ônibus</a>
        <a class="btn secundario" href="<?= e(url_tei('rotas')) ?>">Consultar rotas</a></div>
    </div><img src="assets/img/onibus-inicio.svg" width="465" height="300" alt=""></section>
    <p class="aviso">Os cadastros ficam salvos. O movimento e os horários dos ônibus são simulados.</p>
    <section class="stats" aria-label="Resumo dos cadastros">
    <?php foreach (['rotas'=>'Rotas cadastradas','pontos'=>'Pontos de embarque','onibus'=>'Ônibus cadastrados'] as $key=>$label): ?>
        <a class="card stat" href="<?= e(url_tei($key)) ?>"><span><?= e($label) ?></span><strong><?= e($totais[$key]) ?></strong><span class="consultar">Consultar <span aria-hidden="true">→</span></span></a>
    <?php endforeach; ?>
    </section>
    <section class="card como"><h2>Como usar</h2><p>Escolha seu trajeto, explore a previsão e organize os cadastros pelo menu.</p></section>
</main>
