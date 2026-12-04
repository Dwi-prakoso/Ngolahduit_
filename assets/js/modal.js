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
    (host.querySelector('input:not([type="hidden"]),select,button') || dialog.querySelector('button')).focus();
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
    dialog.addEventListener('cancel', e => { e.preventDefault(); closeModal(); });
    dialog.addEventListener('click', e => {
        if (e.target.closest('[data-close-modal]')) closeModal();
        if (e.target === dialog) {
            const r = dialog.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) closeModal();
        }
    });
}
export function confirm(title, description, action) {
    const dialog = openModal(title, description, '<div class="modal-footer"><button type="button" class="neo-button outline" data-close-modal>Cancel</button><button type="button" class="neo-button destructive" data-confirm>Confirm</button></div>');
    dialog.querySelector('[data-confirm]').addEventListener('click', () => { action(); closeModal(); }, { once: true });
}
