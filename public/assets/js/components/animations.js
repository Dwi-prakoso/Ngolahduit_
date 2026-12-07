import { money } from '../core/state.js';
const frames = new WeakMap();
export const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
export function number(element, value) {
    if (!element) return;
    if (frames.has(element)) cancelAnimationFrame(frames.get(element));
    const from = Number(element.dataset.value ?? value);
    element.dataset.value = value;
    element.setAttribute('aria-label', money(value));
    if (reducedMotion() || from === value) { element.textContent = money(value); return; }
    const start = performance.now();
    const tick = now => {
        const t = Math.min((now - start) / 500, 1);
        element.textContent = money(from + (value - from) * (1 - (1 - t) ** 3));
        if (t < 1 && element.isConnected) frames.set(element, requestAnimationFrame(tick));
    };
    frames.set(element, requestAnimationFrame(tick));
}
export function enter(element) {
    if (!element || reducedMotion()) return;
    element.animate([{ opacity: 0, transform: 'translateY(12px)', filter: 'blur(4px)' }, { opacity: 1, transform: 'translateY(0)', filter: 'blur(0)' }], { duration: 320, easing: 'ease' });
}
export async function leave(element) {
    if (!element || reducedMotion()) return;
    await element.animate([{ opacity: 1, transform: 'scale(1)' }, { opacity: 0, transform: 'scale(.98)' }], { duration: 140, easing: 'ease-in' }).finished.catch(() => {});
}
