<?php
declare(strict_types=1);
$databaseError = $databaseError ?? false;
$methodError = $methodError ?? false;
require_once ROOT_PATH . '/app/Core/web.php';
$titulo = 'Acompanhar ônibus';
$ativa = 'acompanhar';
require ROOT_PATH . '/app/Views/layout/topo.php';
?>
<link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
<main class="wrap page tracking-container" id="conteudo">
    <div class="intro">
        <div>
            <p class="kicker">Organização do transporte</p>
            <h1>Acompanhar ônibus</h1>
            <p>Selecione sua rota e seu ponto para consultar a previsão.</p>
        </div>
    </div>

<?php if ($methodError): ?>
    <section class="panel empty-state">
        <h2>Método não permitido</h2>
        <p>Abra esta página pelo navegador para consultar o acompanhamento.</p>
    </section>
<?php elseif ($databaseError): ?>
    <section class="panel empty-state" role="alert">
        <h2>Não foi possível carregar as rotas</h2>
        <p>Confira se o MySQL do XAMPP está iniciado, importe os scripts do banco e verifique a configuração da conexão. Depois, recarregue esta página.</p>
        <a class="tracking-button" href="index.php?p=acompanhar">Tentar novamente</a>
    </section>
<?php elseif (!$rotas): ?>
    <section class="panel empty-state">
        <h2>Nenhuma rota cadastrada</h2>
        <p>Cadastre uma rota, seus pontos e pelo menos um ônibus para iniciar a demonstração.</p>
    </section>
<?php else: ?>
    <noscript>
        <p class="notice">Ative o JavaScript para visualizar os detalhes do ônibus, o acompanhamento em tempo real e a geolocalização.</p>
    </noscript>

    <section class="panel tei-selecao-bar" aria-label="Seleção de rota e ponto">
        <form method="get" action="index.php" id="route-form" class="tei-filtro-form">
            <input type="hidden" name="p" value="acompanhar">
            <div class="tei-campo">
                <label for="route">Rota e região</label>
                <select id="route" name="rota">
                    <?php foreach ($rotas as $rota): ?>
                        <option value="<?= e((string) $rota['id']) ?>" <?= (int) $rota['id'] === (int) $rotaId ? 'selected' : '' ?>>
                            <?= e($rota['nome'] . ' · ' . $rota['regiao']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="tei-campo">
                <label for="stop">Ponto de embarque</label>
                <select id="stop" name="ponto">
                    <option value="">Carregando pontos…</option>
                </select>
            </div>

            <noscript>
                <button class="tracking-button" type="submit">Selecionar rota</button>
            </noscript>
        </form>
    </section>

    <!-- TELA 1: Ficha do Ônibus, Motorista e Estimativa -->
    <section id="tela-ficha" class="panel tei-card" aria-label="Informações do ônibus e motorista">
        <header class="tei-card-topo">
            <div>
                <h2 id="ficha-onibus-nome">Ônibus 200AB</h2>
                <p id="ficha-onibus-codigo" class="small">Código: 458-B</p>
                <div class="tei-motorista-box">
                    <strong id="ficha-motorista-nome">Motorista: Carlos Silva</strong>
                    <span id="ficha-motorista-matricula" class="small">Matrícula: 8842</span>
                </div>
            </div>

            <img
                id="ficha-motorista-foto"
                src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='96' height='96' viewBox='0 0 96 96'><rect width='96' height='96' rx='48' fill='%23d8ccb6'/><circle cx='48' cy='38' r='16' fill='%231b4d38'/><path d='M20 82c4-16 16-24 28-24s24 8 28 24' fill='%231b4d38'/></svg>"
                alt="Foto do motorista"
                class="tei-avatar"
            >
        </header>

        <div class="tei-card-corpo">
            <div class="tei-rota-pill">
                <span id="ficha-rota-origem">UFMA</span>
                <span aria-hidden="true">→</span>
                <span id="ficha-rota-destino">IFMA</span>
            </div>

            <div class="tei-estimativa-linha">
                <div>
                    <span class="small">Estimativa de passagem:</span>
                    <strong id="ficha-estimativa-hora" class="tei-hora-grande">12:30</strong>
                    <span id="ficha-ponto-nome" class="small">Ponto selecionado</span>
                </div>

                <svg viewBox="0 0 180 100" width="150" height="84" aria-hidden="true">
                    <rect x="20" y="18" width="140" height="54" rx="12" fill="#e8dcc5" stroke="#1b4d38" stroke-width="3"/>
                    <rect x="32" y="28" width="24" height="18" rx="3" fill="#ffffff" stroke="#1b4d38" stroke-width="2"/>
                    <rect x="62" y="28" width="24" height="18" rx="3" fill="#ffffff" stroke="#1b4d38" stroke-width="2"/>
                    <rect x="92" y="28" width="24" height="18" rx="3" fill="#ffffff" stroke="#1b4d38" stroke-width="2"/>
                    <rect x="122" y="28" width="26" height="28" rx="3" fill="#cfe3d8" stroke="#1b4d38" stroke-width="2"/>
                    <line x1="20" y1="58" x2="160" y2="58" stroke="#c96a38" stroke-width="5"/>
                    <circle cx="52" cy="74" r="10" fill="#1b4d38"/>
                    <circle cx="132" cy="74" r="10" fill="#1b4d38"/>
                </svg>
            </div>

            <button id="btn-ver-tempo-real" type="button" class="tracking-button tei-btn-bloco">
                Ver em Tempo Real
            </button>
        </div>
    </section>

    <!-- TELA 2: Tempo Real, Mapa e Pontos de Referência -->
    <section id="tela-tempo-real" class="panel tei-card tei-oculto" aria-label="Acompanhamento em tempo real" aria-live="polite">
        <header class="tei-tr-topo">
            <button id="btn-voltar" type="button" class="tracking-button secondary">← Voltar</button>
            <div class="tei-tr-cabecalho-info">
                <h2 id="map-title">Tempo Real</h2>
                <span id="tr-badge-onibus" class="state-pill">Ônibus 200AB · 458-B</span>
            </div>
            <span class="state-pill" id="state">Aguardando</span>
        </header>

        <div id="arrival" class="arrival-box">
            <p><strong id="tr-minutos">14 min</strong> até o local de embarque</p>
            <p class="small">Estimativa de chegada: <strong id="tr-hora-chegada">12:30</strong> · Sentido: <strong id="tr-sentido">UFMA → IFMA</strong></p>
        </div>

        <p id="tracking-empty" class="notice" hidden></p>

        <div class="tei-mapa-box">
            <div id="tr-mapa" class="tei-mapa-canvas"></div>
            <svg id="map" class="tei-oculto" viewBox="0 0 800 500" role="img" aria-label="Circuito ilustrativo com pontos e ônibus simulados"></svg>
        </div>

        <div class="tei-tr-rodape">
            <div id="buses">
                <p id="tr-ref-1">Próximo à Delegacia</p>
                <p id="tr-ref-2">Próximo ao supermercado</p>
            </div>
            <div class="tracking-actions">
                <button class="tracking-button" id="pause" type="button">Atualizar agora</button>
                <button class="tracking-button secondary" id="reset" type="button">Reiniciar GPS/rota</button>
            </div>
        </div>
        <p class="small" id="clock"></p>
    </section>

    <script type="application/json" id="tracking-data"><?= json_encode(['routes' => $dados, 'selected' => $rotaId], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>

    <script src="assets/js/simulacao-core.js" defer></script>
    <script src="assets/js/leaflet.js" defer></script>
    <script src="assets/js/simulacao.js" defer></script>

<?php endif; ?>
</main>
<?php require ROOT_PATH . '/app/Views/layout/rodape.php'; ?>