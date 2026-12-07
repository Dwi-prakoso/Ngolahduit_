import { reducedMotion } from '../components/animations.js';
import { toast } from '../components/toast.js';
import { state } from './state.js';
let pending;
let sequence = 0;
let initialize;
let menuController;
export function pageUrl(page) {
    const name = page.replace(/\.php$/, '');
    const url = new URL('index.php', location.href);
    if (!['index', 'dashboard'].includes(name)) url.searchParams.set('page', name);
    return url.href;
}
export async function navigate(url, push = true, replace = false) {
    // Match the original app shell: every app page requires completed setup.
    const target = new URL(url, location.href);
    if (!state.setupComplete && target.searchParams.get('page') !== 'onboarding') {
        url = pageUrl('onboarding');
        replace = true;
    }
    const id = ++sequence;
    pending?.abort(); pending = new AbortController();
    document.documentElement.classList.add('is-navigating');
    document.querySelector('main')?.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, { signal: pending.signal });
        if (!response.ok) throw new Error('Page unavailable');
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        if (!doc.querySelector('#main-content')) throw new Error('Invalid page');
        if (id !== sequence) return;
        const update = () => {
            if(id!==sequence)return;
            document.title = 'NgolahDuit';
            document.body.dataset.page = doc.body.dataset.page;
            document.body.className = '';
            document.body.replaceChildren(...Array.from(doc.body.childNodes).filter(n => n.nodeName !== 'SCRIPT'));
            if (replace) history.replaceState({}, '', url);
            else if (push) history.pushState({}, '', url);
            initialize();
            window.scrollTo({top: 0, behavior:'instant'});
            const title = document.querySelector('main h1') || document.querySelector('main');
            title?.setAttribute('tabindex','-1'); title?.focus({preventScroll:true});
        };
        if (document.startViewTransition && !reducedMotion()) {
            const transition = document.startViewTransition(update);
            await transition.finished.catch(() => {});
        } else update();
        return true;
    } catch (error) {
        if (error.name !== 'AbortError') {
            toast('Halaman belum bisa dimuat. Coba lagi.');
            // A failed history traversal must keep URL and visible page in agreement.
            if (!push) history.replaceState({}, '', pageUrl(document.body.dataset.page));
        }
        return false;
    } finally {
        if (id === sequence) {
            document.documentElement.classList.remove('is-navigating');
            document.querySelector('main')?.removeAttribute('aria-busy');
        }
    }
}
export function initNavigation(init) {
    initialize = init;
    history.replaceState({}, '', location.href);
    document.addEventListener('click', e => {
        const link = e.target.closest('a[href]');
        if (!link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || link.target || link.hasAttribute('download')) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || !url.pathname.endsWith('/index.php')
            || url.hash) return;
        e.preventDefault();
        if (url.href === location.href) return;
        navigate(url.href);
    });
    window.addEventListener('popstate', () => navigate(location.href, false));
}
export function initMenu() {
    menuController?.abort();menuController=new AbortController();
    const menu = document.querySelector('#mobile-menu');
    const button = document.querySelector('[data-open-menu]');
    if (!menu || !button) return;
    button.addEventListener('click', () => { menu.showModal(); button.setAttribute('aria-expanded','true'); document.body.classList.add('dialog-open'); });
    const close = () => { menu.close(); };
    menu.querySelector('[data-close-menu]').addEventListener('click', close);
    menu.addEventListener('close', () => { button.setAttribute('aria-expanded','false'); document.body.classList.remove('dialog-open'); button.focus(); });
    menu.addEventListener('click', e => {
        if (e.target === menu) { const r=menu.getBoundingClientRect(); if(e.clientX>r.right || e.clientX<r.left || e.clientY<r.top || e.clientY>r.bottom)close(); }
    });
    matchMedia('(min-width:761px)').addEventListener('change', e => { if (e.matches && menu.open) close(); }, { signal:menuController.signal });
}
