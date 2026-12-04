<?php $ampliado=!empty($def['ampliado']); ?>
<?php $ehMotorista=$sec==='motoristas'; ?>

<main class="wrap page" id="conteudo">
    <div class="intro">
        <div>
            <p class="kicker">Organização do transporte</p>
            <h1><?= e($titulo) ?></h1>
            <p>Os campos marcados com * são obrigatórios.</p>
        </div>
        <a class="btn secundario" href="<?= e(url_tei($sec,['acao'=>'listar'])) ?>">Voltar à listagem</a>
    </div>

    <?php if ($errors): ?>
        <div class="falha" role="alert">
            <strong>Não foi possível salvar.</strong>
            <?= e($errors['geral'] ?? reset($errors)) ?>
        </div>
    <?php endif; ?>

    <div class="<?= $ampliado ? 'full-form' : 'form-layout' ?>">

    <form method="post" enctype="multipart/form-data" class="card editor">
        <?= csrf() ?>

        <div class="fields <?= $ampliado ? 'duplas' : '' ?>">

        <?php foreach ($def['campos'] as $key=>$campo):
            [$label,$tipo]=$campo;
            $required=!in_array($key,$def['opcionais'] ?? [],true);
            $valor=(string)($registro[$key] ?? ($key==='situacao' ? 'Ativo' : ''));
            $erro=$errors[$key] ?? '';
            $attrs=($required ? ' required' : '') . ($erro ? ' aria-invalid="true" aria-describedby="erro-'.$key.'"' : '');
        ?>

            <div class="field">
                <label for="<?= e($key) ?>">
                    <?= e($label) ?><?= $required ? ' *' : '' ?>
                </label>

                <?php if ($tipo==='select'): ?>

                    <select name="<?= e($key) ?>" id="<?= e($key) ?>"<?= $attrs ?>>
                        <option value="">
                            <?= $key==='onibus_id' ? 'Vincular depois' : 'Selecione uma opção' ?>
                        </option>

                        <?php foreach ($opcoes[$key] ?? [] as [$val,$texto,$route]): ?>
                            <option value="<?= e($val) ?>" <?= (string)$val===$valor ? 'selected' : '' ?>
                                <?php if ($route!==null): ?>data-rota="<?= e($route) ?>"<?php endif; ?>>
                                <?= e($texto) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php else: ?>

                    <input
                        id="<?= e($key) ?>"
                        name="<?= e($key) ?>"
                        type="<?= e($tipo) ?>"
                        value="<?= e($valor) ?>"
                        <?= $attrs ?>
                        <?php if ($tipo==='number'): ?>
                            min="<?= e($campo[2]) ?>"
                            max="<?= e($campo[3]) ?>"
                        <?php elseif (isset($campo[2])): ?>
                            maxlength="<?= e($campo[2]) ?>"
                        <?php endif; ?>
                    >

                <?php endif; ?>

                <?php if ($erro): ?>
                    <small id="erro-<?= e($key) ?>" class="erro"><?= e($erro) ?></small>
                <?php endif; ?>
            </div>

        <?php endforeach; ?>

        <?php if ($ehMotorista): ?>
            <div class="field">
                <label for="foto">Foto do motorista</label>

                <?php if (!empty($registro['foto_url'])): ?>
                    <div style="margin-bottom: 10px;">
                        <img
                            src="<?= e($registro['foto_url']) ?>"
                            alt="Foto atual do motorista"
                            style="width: 110px; height: 110px; object-fit: cover; border-radius: 50%;"
                        >
                        <p class="hint">Foto atual do motorista.</p>
                    </div>
                <?php endif; ?>

                <input
                    type="file"
                    name="foto"
                    id="foto"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small class="hint">Formatos permitidos: JPG, PNG e WebP. Tamanho máximo: 2 MB. A foto é opcional.</small>

                <?php if (!empty($errors['foto'])): ?>
                    <small class="erro"><?= e($errors['foto']) ?></small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        </div>

        <?php if ($sec==='veiculos'): ?>
            <p class="hint">
                Cadastre primeiro um motorista na mesma rota. Se ele já tiver um ônibus simplificado, a ficha ampliará esse cadastro.
            </p>
        <?php endif; ?>

        <div class="actions">
            <button type="submit" class="btn">Salvar <?= e($def['singular']) ?></button>
            <a class="btn secundario" href="<?= e(url_tei($sec,['acao'=>'listar'])) ?>">Cancelar</a>
        </div>
    </form>

    <?php if (!$ampliado): ?>
        <aside class="card ajuda">
            <h2>Cadastro e edição</h2>
            <p>A edição usa os mesmos campos, preenchidos com os dados existentes.</p>
        </aside>
    <?php endif; ?>

    </div>
</main>
