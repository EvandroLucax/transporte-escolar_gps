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

const menuButton = document.querySelector('#menu-toggle');
if (menuButton) {
    const navigation = document.querySelector('#menu-principal');
    const narrow = matchMedia('(max-width:680px)');
    const container = menuButton.parentElement;
    function menu(open) {
        container.hidden = !narrow.matches;
        navigation.hidden = narrow.matches && !open;
        menuButton.setAttribute('aria-expanded', String(narrow.matches && open));
    }
    menuButton.addEventListener('click', () => menu(navigation.hidden));
    navigation.addEventListener('keydown', event => {
        if (event.key === 'Escape' && narrow.matches) {
            menu(false);
            menuButton.focus();
        }
    });
    narrow.addEventListener('change', () => menu(false));
    menu(false);
}
