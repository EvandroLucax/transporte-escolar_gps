<main class="wrap page" id="conteudo">
    <div class="intro"><div><p class="kicker">Organização do transporte</p><h1>Sala do motorista</h1><p>Converse com os participantes da rota e acompanhe os avisos sobre o transporte.</p></div></div>
    <div class="sala-layout"><aside class="card salas"><h2>Suas rotas</h2>
        <?php foreach ($rotas as $item): ?><a class="sala-link" href="<?= e(url_tei('avisos',['rota'=>$item['id']])) ?>" <?= (int)$item['id']===$rotaId ? 'aria-current="page"' : '' ?>>
            <strong><?= e($item['nome']) ?></strong><small><?= e($item['regiao']) ?></small></a><?php endforeach; ?>
        <p>Perfil · <?= e(['gestao'=>'Gestão','motorista'=>'Motorista','aluno'=>'Aluno'][$user['perfil']]) ?></p>
        <?php if ($rota): ?><a href="<?= e(url_tei('acompanhar',['rota'=>$rotaId])) ?>">Consultar rota</a><?php endif; ?>
    </aside><section class="card conversa">
        <?php if (!$rota): ?><h2>Nenhuma sala disponível</h2><p>Uma rota cadastrada dá origem à sua sala.</p>
        <?php else: ?><h2><?= e($rota['nome']) ?></h2><p>Conversa da rota</p>
        <div class="historico">
            <?php if (!$mensagens): ?><p>Ainda não há mensagens nesta rota.</p><?php endif; ?>
            <?php foreach ($mensagens as $msg): ?><article class="mensagem <?= $msg['fixada'] ? 'fixada' : '' ?>">
                <strong><?= $msg['fixada'] ? 'Aviso fixado · ' : '' ?><?= e($msg['nome']) ?></strong>
                <small><?= e(date('d/m/Y · H:i',strtotime($msg['criada_em']))) ?></small>
                <p><?= nl2br(e($msg['texto'])) ?></p></article><?php endforeach; ?>
        </div>
        <form method="post" class="compor"><?= csrf() ?><label for="texto"><?= $user['perfil']==='aluno' ? 'Mensagem para a rota' : 'Publicar aviso para os alunos' ?></label>
            <textarea id="texto" name="texto" required maxlength="1000" rows="3" placeholder="Escreva uma mensagem sobre o trajeto ou o horário…"><?= e($texto) ?></textarea>
            <?php if ($errors): ?><p class="erro" role="alert"><?= e($errors['texto']) ?></p><?php endif; ?>
            <div class="actions"><?php if ($user['perfil']!=='aluno'): ?><label class="check"><input type="checkbox" name="fixar" value="1"> Fixar como aviso da rota</label><?php endif; ?>
                <button class="btn" type="submit"><?= $user['perfil']==='aluno' ? 'Enviar mensagem' : 'Publicar aviso' ?></button></div>
        </form><?php endif; ?>
    </section></div>
</main>
