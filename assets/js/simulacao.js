'use strict';
(() => {
    const payload = document.getElementById('tracking-data');
    if (!payload) return;
    const data = JSON.parse(payload.textContent);
    const $ = id => document.getElementById(id);
    const route = data.routes.find(item => Number(item.id) === Number(data.selected));
    if (!route) return;
    const engine = TransporteEscolarSimulation.create(route);
    const escape = text => String(text).replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const position = TransporteEscolarSimulation.position;

    $('stop').innerHTML = '';
    route.pontos.forEach((point, index) => $('stop').add(new Option(point.nome, index)));
    if (!route.pontos.length) $('stop').add(new Option('Nenhum ponto cadastrado', ''));
    $('route').addEventListener('change', () => $('route-form').submit());
    $('stop').addEventListener('change', event => { engine.selectStop(Number(event.target.value)); render(); });
    $('pause').addEventListener('click', () => { engine.togglePause(); render(); });
    $('reset').addEventListener('click', () => { engine.reset(); render(); });

    function render() {
        const state = engine.snapshot();
        $('stop').disabled = !route.pontos.length;
        $('pause').disabled = !state.ready;
        $('reset').disabled = !state.ready;
        $('map-title').textContent = route.nome + ' · ' + route.regiao;
        $('state').textContent = !state.ready ? 'Sem simulação' : state.paused ? 'Pausada' : 'Em movimento';
        $('pause').textContent = state.paused ? 'Retomar simulação' : 'Pausar simulação';
        const empty = $('tracking-empty');
        empty.hidden = state.ready;
        empty.textContent = !route.pontos.length ? 'Cadastre pontos nesta rota para iniciar a simulação.' : 'Cadastre um ônibus nesta rota para simular as chegadas.';
        $('arrival').innerHTML = state.ready
            ? '<strong>' + state.eta + '</strong><p>Próxima chegada simulada<br>' + escape(route.pontos[state.selectedStop].nome) + '</p>'
            : '<p>Previsão indisponível nesta rota.</p>';
        $('buses').innerHTML = route.onibus.length ? route.onibus.map((bus, index) => '<div class="bus-row"><div><b>' + escape(bus.codigo) + '</b><small>Localização simulada</small></div><b>' + (state.ready ? state.predictions[index].eta : 'Sem previsão') + '</b></div>').join('') : '<p class="small">Nenhum ônibus cadastrado nesta rota.</p>';

        const road = '<path d="M0 250H800 M400 0V500" stroke="#dde8d7" stroke-width="45"/><rect x="145" y="130" width="510" height="240" fill="none" stroke="#c2d5ba" stroke-width="28"/><path d="M145 130H655V370H145Z" fill="none" stroke="#557e60" stroke-width="3" stroke-dasharray="8 8"/><text x="400" y="245" text-anchor="middle" fill="#52735b" font-size="18">Circuito fictício</text><text x="400" y="275" text-anchor="middle" fill="#52735b" font-size="16">Sem escala geográfica</text>';
        const points = route.pontos.map((point, index) => {
            const [x, y] = position(index / route.pontos.length);
            const selected = state.selectedStop === index;
            return '<g><title>' + escape(point.nome) + '</title><circle cx="' + x + '" cy="' + y + '" r="' + (selected ? 17 : 13) + '" fill="' + (selected ? '#174e3b' : '#fff') + '" stroke="#174e3b" stroke-width="3"/><text x="' + x + '" y="' + (y + 6) + '" text-anchor="middle" fill="' + (selected ? '#fff' : '#174e3b') + '" font-size="17">' + escape(point.ordem) + '</text></g>';
        }).join('');
        const buses = state.predictions.map((prediction, index) => {
            const [x, y] = position(prediction.phase);
            return '<g transform="translate(' + x + ',' + y + ')"><title>' + escape(prediction.bus.codigo) + '</title><rect x="-24" y="-40" width="48" height="30" rx="6" fill="#f6cd59" stroke="#735600" stroke-width="2"/><text text-anchor="middle" y="-19" font-size="16" fill="#483900">' + (index + 1) + '</text></g>';
        }).join('');
        $('map').innerHTML = road + points + buses;
        $('clock').textContent = 'Tempo demonstrativo: ' + Math.floor(state.time / 60) + ' min ' + state.time % 60 + ' s. Volta completa: ' + route.duracao + ' min fictícios.';
    }

    setInterval(() => { engine.tick(); render(); }, 1000);
    render();
})();
