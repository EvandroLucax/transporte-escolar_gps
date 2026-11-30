<main class="wrap page" id="conteudo">
<div class="login-grid">
    <section class="login-art"><p class="kicker">Mais informação no seu caminho</p>
        <h2>Uma rotina escolar<br>mais organizada.</h2>
        <p>Acesse trajetos, pontos de embarque e informações do transporte em um só lugar.</p>
        <img src="assets/img/onibus-login.svg" width="550" height="245" alt="">
    </section>
    <section class="card login-form"><p class="kicker">Bem-vindo ao TEI</p><h1>Entre na sua conta</h1>
        <p>Informe seus dados para acessar o sistema.</p>
        <?php if ($erro): ?><p class="falha" role="alert"><?= e($erro) ?></p><?php endif; ?>
        <form method="post" action="<?= e(url_tei('login')) ?>"><?= csrf() ?>
            <label for="email">E-mail *</label><input type="email" id="email" name="email" autocomplete="username" required maxlength="190" placeholder="seuemail@exemplo.com" value="<?= e($email) ?>">
            <label for="senha">Senha *</label><input type="password" id="senha" name="senha" autocomplete="current-password" required>
            <button class="btn" type="submit">Entrar</button>
        </form>
        <a href="<?= e(url_tei()) ?>">Voltar ao início</a>
    </section>
</div>
</main>
