'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '..');
const core = require(path.join(root, 'assets/js/simulacao-core.js'));
const points = [{ nome: 'Praça <teste>', ordem: 2 }, { nome: 'Biblioteca', ordem: 7 }, { nome: 'Escola', ordem: 20 }, { nome: 'Centro', ordem: 25 }];
const buses = [{ codigo: 'Escolar <01>' }, { codigo: 'Escolar 02' }];
const route = { id: 1, nome: 'Circuito do banco', regiao: 'Norte', duracao: 8, pontos: points, onibus: buses };
let engine = core.create(route);
assert.equal(engine.snapshot().eta, 'No ponto');
assert.deepEqual(engine.snapshot().predictions.map(item => item.seconds), [0, 240]);
engine.selectStop(1);
assert.equal(engine.snapshot().next, 120);
assert.equal(engine.tick().next, 105);
assert.equal(engine.snapshot().eta, '2 min');
engine.togglePause();
assert.equal(engine.tick().time, 15);
engine.togglePause();
assert.equal(engine.tick().time, 30);
engine.reset();
assert.equal(engine.snapshot().selectedStop, 1);
assert.equal(engine.snapshot().paused, false);
engine.tick(120);
assert.equal(engine.snapshot().eta, 'No ponto');
engine.tick(15);
assert.equal(engine.snapshot().next, 225);
assert.equal(engine.snapshot().eta, '4 min');
engine.reset();
engine.tick(480);
assert.equal(engine.snapshot().next, 120);
assert.equal(core.eta(61), '2 min');
assert.equal(core.eta(60), '1 min');
const sixStops = core.create({ ...route, duracao: 6, pontos: Array.from({ length: 6 }, (_, i) => ({ nome: 'Ponto ' + i, ordem: i + 1 })), onibus: [buses[0]] });
sixStops.selectStop(1);
assert.equal(sixStops.snapshot().eta, '1 min');
sixStops.selectStop(2);
assert.equal(sixStops.snapshot().eta, '2 min');
assert.deepEqual(core.position(0), core.position(1));
assert.equal(core.position(.34)[0], 655);
assert(Math.abs(core.position(.34)[1] - 130) < 1e-8);
assert.deepEqual(core.position(.5), [655, 370]);
engine = core.create({ ...route, duracao: 10, onibus: [buses[0]] });
engine.selectStop(1);
assert.equal(engine.snapshot().next, 150);
for (const incomplete of [{ ...route, pontos: [] }, { ...route, onibus: [] }]) {
    const empty = core.create(incomplete);
    assert.equal(empty.snapshot().ready, false);
    assert.equal(empty.tick().time, 0);
    assert.equal(empty.snapshot().next, null);
}
assert.throws(() => core.create({ ...route, duracao: 0 }), /Duração/);

function page(currentRoute) {
    const elements = {};
    const el = id => elements[id] ??= { textContent: '', innerHTML: '', options: [], handlers: {}, add(option) { this.options.push(option); }, addEventListener(type, callback) { this.handlers[type] = callback; }, submit() { this.submitted = true; } };
    el('tracking-data').textContent = JSON.stringify({ selected: currentRoute.id, routes: [currentRoute] });
    let tick;
    vm.runInNewContext(fs.readFileSync(path.join(root, 'assets/js/simulacao.js'), 'utf8'), {
        document: { getElementById: el },
        TransporteEscolarSimulation: core,
        Option: function (text, value) { this.text = text; this.value = value; },
        setInterval(callback, interval) { assert.equal(interval, 1000); tick = callback; },
    });
    return { el, tick: () => tick() };
}
let p = page(route);
assert.equal(p.el('stop').options.length, 4);
assert(p.el('buses').innerHTML.includes('&lt;01&gt;'));
assert(p.el('arrival').innerHTML.includes('Praça &lt;teste&gt;'));
p.tick(); assert(p.el('clock').textContent.includes('0 min 15 s'));
p.el('pause').handlers.click();
const before = p.el('clock').textContent;
p.tick(); assert.equal(p.el('clock').textContent, before);
assert.equal(p.el('pause').textContent, 'Retomar simulação');
p.el('pause').handlers.click(); p.tick(); assert(p.el('clock').textContent.includes('30 s'));
p.el('stop').handlers.change({ target: { value: '1' } });
assert(p.el('arrival').innerHTML.includes('Biblioteca'));
p.el('reset').handlers.click(); assert(p.el('clock').textContent.includes('0 min 0 s'));
p.el('route').handlers.change(); assert(p.el('route-form').submitted);
const freshPage = page({ ...route, id: 8, duracao: 12 });
assert(freshPage.el('clock').textContent.includes('0 min 0 s'));
assert(freshPage.el('clock').textContent.includes('12 min fictícios'));
p = page({ ...route, pontos: [] });
assert(p.el('stop').disabled); assert(p.el('pause').disabled); assert(!p.el('tracking-empty').hidden);
p = page({ ...route, onibus: [] });
assert(p.el('pause').disabled); assert(p.el('arrival').innerHTML.includes('indisponível')); assert(!p.el('map').innerHTML.includes('NaN'));
console.log('OK: cálculo de chegada, passagem e volta, duração do banco, pausa/retomada, reinício, seleção, mudança de rota, vazios e escape HTML.');
