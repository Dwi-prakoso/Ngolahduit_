import { state } from './state.js';

// Translate the existing PHP API contract into the frontend's display state.
// All updates happen after a successful response; no SQL or browser storage is used.
export function createAccountData(target, options = {}) {
    const endpoint = options.endpoint || new URL('../../api.php', import.meta.url);
    const send = options.fetch || globalThis.fetch.bind(globalThis);
    const timeout = options.timeout ?? 15000;

    async function request(route, method = 'GET', body) {
        const url = new URL(endpoint);
        url.searchParams.set('route', route);
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeout);
        try {
            const response = await send(url, {
                method,
                signal: controller.signal,
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
                },
                ...(body === undefined ? {} : { body: JSON.stringify(body) }),
            });
            let payload;
            try {
                payload = await response.json();
            } catch {
                throw new Error('Respons API bukan JSON. Periksa alamat aplikasi dan server PHP.');
            }
            if (!response.ok || payload?.success !== true) {
                const error = new Error(
                    payload?.message || 'Permintaan belum berhasil. Coba lagi.',
                );
                error.fields = response.status === 422 ? payload?.errors || {} : {};
                throw error;
            }
            return payload.data;
        } catch (error) {
            if (error.name === 'AbortError') {
                throw new Error('Server terlalu lama merespons. Periksa MySQL dan coba lagi.');
            }
            if (error instanceof TypeError) {
                throw new Error('Server tidak dapat dihubungi. Periksa Apache dan MySQL.');
            }
            throw error;
        } finally {
            clearTimeout(timer);
        }
    }

    function profileState(profile) {
        if (!profile || typeof profile.onboarding_completed !== 'boolean') {
            throw new Error('Data profil dari API tidak lengkap.');
        }
        return {
            profile: { name: profile.name, status: profile.status, goal: profile.goal },
            settings: {
                monthly: Number(profile.monthly_target),
                weekly: Number(profile.weekly_target),
                safe: Number(profile.safe_percentage),
                warning: Number(profile.warning_threshold),
            },
            opening: Number(profile.opening_balance),
            setupComplete: profile.onboarding_completed,
        };
    }

    function list(value, label) {
        if (!Array.isArray(value)) throw new Error(`Data ${label} dari API tidak lengkap.`);
        return value;
    }

    const fixedRows = rows => list(rows, 'kebutuhan rutin')
        .filter(row => row.is_active)
        .map(row => ({ ...row, id: `fixed:${row.id}`, amount: Number(row.amount) }));

    async function load() {
        const [setup, transactions, installments, wishlist] = await Promise.all([
            request('/onboarding'),
            request('/transactions'),
            request('/installments'),
            request('/wishlists'),
        ]);
        const next = {
            ...profileState(setup?.profile),
            fixed: fixedRows(setup.fixed_expenses),
            transactions: list(transactions, 'transaksi').map(row => ({
                ...row,
                id: String(row.id),
                amount: Number(row.amount),
                date: row.transaction_date,
                payment: row.payment_method || '',
                obligationId: row.obligation_type && row.obligation_id !== null
                    ? `${row.obligation_type}:${row.obligation_id}` : '',
            })),
            installments: list(installments?.items, 'cicilan').map(row => ({
                ...row,
                id: `installment:${row.id}`,
                amount: Number(row.amount),
                months: Number(row.remaining_months),
                due: row.due_date,
            })),
            wishlist: list(wishlist?.items, 'wishlist').map(row => ({
                ...row, id: String(row.id), amount: Number(row.amount),
            })),
        };
        Object.assign(target, next);
        return next;
    }

    async function completeSetup() {
        const draft = target.setupDraft;
        const saved = await request('/onboarding', 'POST', {
            name: (draft['setup-name'] || '').trim(),
            status: draft['setup-status'],
            goal: (draft['setup-goal-name'] || '').trim(),
            opening_balance: Number(draft['opening-balance']),
            monthly_target: Number(draft['setup-monthly']),
            weekly_target: Number(draft['setup-weekly']),
            safe_percentage: Number(draft['setup-safe-percent']),
            fixed: target.fixed.map(({ name, amount }) => ({ name, amount })),
            installments: target.installments.map(({ name, amount, months, due }) => ({
                name, amount, months, due,
            })),
        });
        const next = profileState(saved?.profile);
        if (!next.setupComplete) throw new Error('Server belum menandai setup sebagai selesai.');
        Object.assign(target, next, { fixed: fixedRows(saved.fixed_expenses) });
        // Keep the committed state even if a follow-up read fails. A retry only reads,
        // so a successful onboarding POST is never repeated after a navigation failure.
        await load();
    }

    async function saveSettings(values) {
        const profile = await request('/settings', 'PUT', {
            name: values.name.trim(),
            status: values.status,
            goal: values.goal.trim(),
            monthly_target: Number(values['monthly-target']),
            weekly_target: Number(values['weekly-target']),
            safe_percentage: Number(values['safe-percent']),
            warning_threshold: Number(values['warning-threshold']),
        });
        Object.assign(target, profileState(profile));
    }

    async function resetAccount() {
        await request('/settings/reset', 'POST', {});
    }

    return { load, completeSetup, saveSettings, resetAccount };
}

export const account = createAccountData(state);
