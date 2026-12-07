import { enter, leave } from './animations.js';
let trigger = null;
let closing = false;
export function openModal(title, description, content) {
    const dialog = document.querySelector('#app-modal');
    if (dialog.open) dialog.close();
    closing = false;
    trigger = document.activeElement;
    dialog.querySelector('#modal-title').textContent = title;
    dialog.querySelector('#modal-description').textContent = description;
    const host = dialog.querySelector('#modal-content');
    host.replaceChildren();
    if (typeof content === 'string') host.innerHTML = content;
    else host.append(content);
    dialog.showModal();
    document.body.classList.add('dialog-open');
    const firstControl = host.querySelector('input:not([type="hidden"]),select,button');
    (firstControl || dialog.querySelector('button')).focus();
    enter(dialog);
    return dialog;
}
export async function closeModal() {
    const dialog = document.querySelector('#app-modal');
    if (!dialog?.open || closing) return;
    closing = true;
    await leave(dialog);
    if (dialog.isConnected) dialog.close();
    document.body.classList.remove('dialog-open');
    closing = false;
    if (trigger?.isConnected) trigger.focus();
}
export function initModal() {
    const dialog = document.querySelector('#app-modal');
    dialog.addEventListener('cancel', e => {
        e.preventDefault();
        if (!dialog.dataset.saving) closeModal();
    });
    dialog.addEventListener('click', e => {
        if (dialog.dataset.saving) return;
        if (e.target.closest('[data-close-modal]')) closeModal();
        if (e.target === dialog) {
            const r = dialog.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right
                || e.clientY < r.top || e.clientY > r.bottom) closeModal();
        }
    });
}
export function confirm(title, description, action) {
    const dialog = openModal(title, description, `<div class="modal-footer">
        <button type="button" class="neo-button outline" data-close-modal>Cancel</button>
        <button type="button" class="neo-button destructive" data-confirm>Confirm</button>
    </div>`);
    dialog.querySelector('[data-confirm]').addEventListener('click', () => {
        runDialogAction(dialog, async () => { await action(); await closeModal(); });
    });
}

export async function runDialogAction(dialog, action) {
    if (dialog.dataset.saving) return;
    dialog.dataset.saving = 'true';
    dialog.setAttribute('aria-busy', 'true');
    dialog.querySelector('.error-note')?.remove();
    const controls = [...dialog.querySelectorAll('button,input,select,textarea')];
    const previous = controls.map(control => control.disabled);
    let uncertain = false;
    controls.forEach(control => { control.disabled = true; });
    try {
        await action();
    } catch (error) {
        uncertain = Boolean(error.uncertain);
        const note = document.createElement('p');
        note.className = 'error-note';
        note.setAttribute('role', 'alert');
        const details = Object.values(error.fields || {})
            .filter(value => typeof value === 'string');
        note.textContent = error.message + (details.length ? ' ' + details.join(' ') : '');
        if (uncertain) {
            const reload = document.createElement('button');
            reload.type = 'button';
            reload.className = 'neo-button outline';
            reload.textContent = 'Muat ulang halaman';
            reload.addEventListener('click', () => location.reload());
            note.append(document.createElement('br'), reload);
        }
        dialog.querySelector('#modal-content').append(note);
    } finally {
        controls.forEach((control, index) => {
            control.disabled = uncertain || previous[index];
        });
        delete dialog.dataset.saving;
        dialog.removeAttribute('aria-busy');
    }
}
