import { enter, leave } from './animations.js';
export function toast(message) {
    const region = document.querySelector('#toast-region');
    if (!region) return;
    const card = document.createElement('div'); card.className = 'money-toast';
    const text = document.createElement('span'); text.textContent = message;
    const close = document.createElement('button'); close.type = 'button'; close.className = 'neo-plain';
    close.textContent = '×'; close.setAttribute('aria-label', 'Tutup notifikasi');
    card.append(text, close); region.replaceChildren(card); enter(card);
    let timer;
    const dismiss = async () => { clearTimeout(timer); await leave(card); card.remove(); };
    const resume = () => { clearTimeout(timer); timer = setTimeout(dismiss, 5000); };
    card.addEventListener('mouseenter', () => clearTimeout(timer));
    card.addEventListener('focusin', () => clearTimeout(timer));
    card.addEventListener('mouseleave', resume); card.addEventListener('focusout', resume);
    close.addEventListener('click', dismiss); resume();
}
