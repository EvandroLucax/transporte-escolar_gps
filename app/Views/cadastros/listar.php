<?php $podeEditar=!isset($user) || $user['perfil']==='gestao'; ?>
<main class="wrap page" id="conteudo">
    <div class="intro"><div><p class="kicker">Organização do transporte</p><h1><?= e($def['titulo']) ?></h1>
        <p>Consulte e mantenha os dados desta demonstração.</p></div>
        <?php if ($podeEditar): ?><a class="btn" href="<?= e(url_tei($sec,['acao'=>'novo'])) ?>">Cadastrar <?= e($def['singular']) ?></a><?php endif; ?>
    </div>
    <section class="card list-card">
        <div class="card-title"><h2>Registros cadastrados</h2><span class="contador"><?= count($lista) ?> <?= count($lista)===1 ? 'registro' : 'registros' ?></span></div>
        <?php if (!$lista): ?><div class="vazio"><h3>Nenhum registro por aqui</h3><p>Os cadastros desta categoria aparecem aqui.</p>
            <?php if ($podeEditar): ?><a class="btn" href="<?= e(url_tei($sec,['acao'=>'novo'])) ?>">Cadastrar <?= e($def['singular']) ?></a><?php endif; ?></div>
        <?php else: ?><div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($def['titulo']) ?>"><table>
            <thead><tr><?php foreach ($def['colunas'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
            <?php if ($podeEditar): ?><th scope="col">Ações</th><?php endif; ?></tr></thead><tbody>
            <?php foreach ($lista as $item): ?><tr>
                <?php foreach ($def['colunas'] as $key=>$label): ?><td><?= e($item[$key] ?? '—') ?><?= $key==='duracao_min' ? ' min' : '' ?></td><?php endforeach; ?>
                <?php if ($podeEditar): ?><td><div class="row-actions"><a class="btn secundario" href="<?= e(url_tei($sec,['acao'=>'editar','id'=>$item['id']])) ?>">Editar</a>
                <a class="btn danger-outline" href="<?= e(url_tei($sec,['acao'=>'excluir','id'=>$item['id']])) ?>">Excluir</a></div></td><?php endif; ?>
            </tr><?php endforeach; ?></tbody>
        </table></div><?php endif; ?>
    </section>
    <?php if ($acao==='excluir'): ?>
    <div class="modal-back"><section role="dialog" aria-modal="true" aria-labelledby="confirm-title" class="card confirm">
        <h2 id="confirm-title">Confirmar exclusão de <?= e($def['singular']) ?>?</h2>
        <p><strong><?= e($registro['nome'] ?? $registro['codigo'] ?? $registro['placa']) ?></strong> será removido do cadastro.
        <?php if ($sec==='veiculos'): ?>O ônibus correspondente também será removido.<?php endif; ?> Esta ação é permanente.</p>
        <?php foreach ($errors as $msg): ?><p class="falha" role="alert"><?= e($msg) ?></p><?php endforeach; ?>
        <form method="post" class="actions"><?= csrf() ?><a class="btn secundario" data-cancelar autofocus href="<?= e(url_tei($sec,['acao'=>'listar'])) ?>">Cancelar</a>
            <button class="btn danger" type="submit">Confirmar exclusão</button></form>
    </section></div><?php endif; ?>
</main>
