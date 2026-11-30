'use strict';

// O servidor também verifica os vínculos para formulários enviados sem JavaScript.
const rota = document.querySelector('#rota_id');
if (rota) {
    const dependentes = document.querySelectorAll('#ponto_id, #motorista_id, #onibus_id');
    function filtrar() {
        for (const select of dependentes) {
            for (const option of select.options) {
                if (!option.dataset.rota) continue;
                option.hidden = option.dataset.rota !== rota.value;
                option.disabled = option.hidden;
                if (option.hidden && option.selected) select.value = '';
            }
        }
    }
    rota.addEventListener('change', filtrar);
    filtrar();
}

const modal = document.querySelector('[role="dialog"]');
if (modal) {
    const cancelar = modal.querySelector('[data-cancelar]');
    const confirmar = modal.querySelector('button[type="submit"]');
    for (const element of document.querySelectorAll('header, footer, .pular, main > :not(.modal-back)')) {
        element.inert = true;
    }
    cancelar.focus();
    modal.addEventListener('keydown', event => {
        if (event.key === 'Escape') location.assign(cancelar.href);
        if (event.key !== 'Tab') return;
        if (event.shiftKey && document.activeElement === cancelar) {
            event.preventDefault();
            confirmar.focus();
        } else if (!event.shiftKey && document.activeElement === confirmar) {
            event.preventDefault();
            cancelar.focus();
        }
    });
}
