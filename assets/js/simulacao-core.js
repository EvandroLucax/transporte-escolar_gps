'use strict';
(function (root, factory) {
    const api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.TransporteEscolarSimulation = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    const normalize = value => ((value % 1) + 1) % 1;
    // Frações do circuito podem produzir 60.00000000000003 em vez de 60.
    const eta = seconds => seconds < 1 ? 'No ponto' : Math.ceil(seconds / 60 - 1e-10) + ' min';

    // A fração acompanha a distância percorrida, não o número de lados do desenho.
    function position(fraction) {
        const distance = normalize(fraction) * 1500;
        if (distance < 510) return [145 + distance, 130];
        if (distance < 750) return [655, 130 + distance - 510];
        if (distance < 1260) return [655 - (distance - 750), 370];
        return [145, 370 - (distance - 1260)];
    }

    function create(route) {
        const cycle = Number(route.duracao) * 60;
        if (!Number.isFinite(cycle) || cycle <= 0) throw new Error('Duração inválida da rota.');
        const points = route.pontos;
        const buses = route.onibus;
        let time = 0;
        let selectedStop = 0;
        let paused = false;
        const ready = points.length > 0 && buses.length > 0;

        function snapshot() {
            const predictions = ready ? buses.map((bus, index) => {
                const phase = normalize(time / cycle + index / buses.length);
                const remaining = normalize(selectedStop / points.length - phase);
                // Remove apenas o erro numérico na volta completa.
                const seconds = (remaining > 1 - 1e-10 ? 0 : remaining) * cycle;
                return { bus, phase, seconds, eta: eta(seconds) };
            }) : [];
            const next = ready ? Math.min(...predictions.map(item => item.seconds)) : null;
            return { time, paused, selectedStop, ready, predictions, next, eta: ready ? eta(next) : null };
        }

        return {
            snapshot,
            tick(seconds = 15) {
                if (!Number.isFinite(seconds) || seconds < 0) throw new Error('Intervalo inválido.');
                if (ready && !paused) time += seconds;
                return snapshot();
            },
            selectStop(index) {
                if (!Number.isInteger(index) || index < 0 || index >= points.length) return snapshot();
                selectedStop = index;
                return snapshot();
            },
            togglePause() { if (ready) paused = !paused; return snapshot(); },
            reset() { time = 0; paused = false; return snapshot(); },
        };
    }
    return { create, position, eta };
});
