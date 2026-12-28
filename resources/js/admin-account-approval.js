import {openModal, closeModal, showToast, hideToast} from './admin';

function bind() {
    document.querySelectorAll('[data-ac-account]').forEach(card => {
        const rejection = card.querySelector('[data-ac-rejection]');
        const toggle = card.querySelector('[data-ac-reject]');
        toggle.addEventListener('click', () => {
            rejection.hidden = !rejection.hidden;
            toggle.setAttribute('aria-expanded', String(!rejection.hidden));
            hideToast('ac-toast');
            if (!rejection.hidden) rejection.querySelector('select').focus();
        });
        card.querySelector('[data-ac-cancel]').addEventListener('click', () => {
            rejection.reset();
            rejection.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            card.querySelector('[data-ac-error]').hidden = true;
            toggle.focus();
        });
    });

    const dialog = document.getElementById('ac-override-dialog');
    let pendingForm;
    document.querySelectorAll('[data-ac-override]').forEach(button => {
        button.addEventListener('click', () => {
            pendingForm = button.form;
            dialog.querySelector('[data-ac-target]').textContent = button.dataset.acOverride;
            openModal(dialog.id);
        });
    });
    dialog.querySelector('[data-ac-confirm]').onclick = () => {
        closeModal(dialog.id);
        if (pendingForm?.isConnected) pendingForm.requestSubmit();
        pendingForm = null;
    };

    document.querySelectorAll('[data-ac-account], [data-ac-staff]').forEach(card => {
        const error = card.querySelector('[data-ac-error]');
        card.querySelectorAll('[data-ac-review]').forEach(form => form.addEventListener('submit', async event => {
            event.preventDefault();
            if (card.dataset.busy) return;
            card.dataset.busy = 'true';
            const enabled = card.querySelectorAll('button:enabled');
            enabled.forEach(button => button.disabled = true);
            hideToast('ac-toast');
            error.hidden = true;
            let committed = false;
            try {
                const response = await fetch(form.action, {
                    method: 'POST', headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body: new FormData(form),
                });
                const data = await response.json();
                if (!response.ok) throw new Error(Object.values(data.errors ?? {}).flat().join(' ') || data.message || response.statusText);
                committed = true;
                const updated = await fetch(location.href, {headers: {Accept: 'text/html'}});
                if (!updated.ok || updated.redirected) throw new Error(updated.statusText);
                const next = new DOMParser().parseFromString(await updated.text(), 'text/html').querySelector('[data-account-approval]');
                if (!next) throw new Error(updated.statusText);
                document.querySelector('[data-account-approval]').replaceWith(next);
                bind();
                if (data.message) {
                    document.querySelector('[data-ac-toast-message]').textContent = data.message;
                    showToast('ac-toast');
                }
            } catch (exception) {
                if (committed) location.reload();
                else {error.textContent = exception.message; error.hidden = false;}
            } finally {
                if (!committed) {
                    delete card.dataset.busy;
                    enabled.forEach(button => button.disabled = false);
                }
            }
        }));
    });
}
if (document.querySelector('[data-account-approval]')) bind();
