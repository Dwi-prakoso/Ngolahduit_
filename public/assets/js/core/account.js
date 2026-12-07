import { state, today } from './state.js';

// Translate the existing PHP API contract into the frontend's display state.
// All updates happen after a successful response; no SQL or browser storage is used.
export function createAccountData(target, options = {}) {
    const endpoint = options.endpoint || new URL('../../../api.php', import.meta.url);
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
                const failure = new Error(method === 'GET'
                    ? 'Server terlalu lama merespons. Periksa MySQL dan coba lagi.'
                    : 'Waktu tunggu habis. Muat ulang untuk memastikan apakah data tersimpan.');
                failure.uncertain = method !== 'GET';
                throw failure;
            }
            if (error instanceof TypeError) {
                const failure = new Error(method === 'GET'
                    ? 'Server tidak dapat dihubungi. Periksa Apache dan MySQL.'
                    : 'Koneksi terputus saat menyimpan. Muat ulang sebelum mencoba lagi.');
                failure.uncertain = method !== 'GET';
                throw failure;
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
        const [setup, transactions, installments, wishlist, categories] = await Promise.all([
            request('/onboarding'),
            request('/transactions'),
            request('/installments'),
            request('/wishlists'),
            request('/categories'),
        ]);
        const next = {
            syncError: '',
            categories: list(categories, 'kategori'),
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
        const warning = draft['setup-warning-threshold'];
        if (warning === undefined || String(warning).trim() === ''
            || !Number.isSafeInteger(Number(warning)) || Number(warning) < 0
            || Number(warning) > 999999999999) {
            throw new Error('Isi Warning threshold dengan angka bulat minimal 0.');
        }
        // The onboarding endpoint keeps the existing threshold. Save it first through
        // Settings so setup is only marked complete after this preference is stored.
        await request('/settings', 'PUT', { warning_threshold: Number(warning) });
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

    function databaseId(value) {
        const id = String(value).split(':').pop();
        if (!/^[1-9]\d*$/.test(id)) throw new Error('ID catatan tidak valid. Muat ulang data.');
        return id;
    }

    const resources = {
        transaction: '/transactions', wishlist: '/wishlists',
        fixed: '/fixed-expenses', installment: '/installments',
    };

    async function mutate(route, method, payload) {
        if (target.syncError) await load();
        const data = await request(route, method, payload);
        try {
            await load();
            return { data, refreshError: '' };
        } catch (error) {
            // The write succeeded. Never ask the caller to submit the same write again.
            target.syncError = error.message;
            return { data, refreshError: error.message };
        }
    }

    async function saveRecord(kind, value) {
        const resource = resources[kind];
        if (!resource) throw new Error('Jenis catatan tidak dikenal.');
        let payload;
        if (kind === 'transaction') {
            const match = /^(fixed|installment|wishlist):([1-9]\d*)$/.exec(value.obligationId || '');
            if (!value.id && ['fixed', 'installment'].includes(match?.[1])) {
                const paymentKind = match[1] === 'installment' ? 'installments' : 'fixed';
                const row = target[paymentKind].find(item => item.id === value.obligationId);
                if (!row || Number(value.amount) !== row.amount) {
                    throw new Error('Nominal pembayaran harus sama dengan kewajiban per bulan.');
                }
                return payObligation(paymentKind, row, value);
            }
            payload = {
                type: value.type, amount: Number(value.amount), category: value.category,
                subcategory: value.subcategory || null, note: value.note || null,
                transaction_date: value.date, payment_method: value.payment || 'Bank',
                obligation_type: match?.[1] || null,
                obligation_id: match ? Number(match[2]) : null,
            };
        } else {
            payload = { name: value.name.trim(), amount: Number(value.amount) };
            if (kind === 'installment') Object.assign(payload, {
                remaining_months: Number(value.months), due_date: value.due,
            });
            if (kind === 'wishlist') Object.assign(payload, {
                priority: value.priority, emoji: value.emoji, status: value.status,
            });
        }
        const route = value.id ? `${resource}/${databaseId(value.id)}` : resource;
        return mutate(route, value.id ? 'PUT' : 'POST', payload);
    }

    async function deleteRecord(kind, id) {
        if (!resources[kind]) throw new Error('Jenis catatan tidak dikenal.');
        return mutate(`${resources[kind]}/${databaseId(id)}`, 'DELETE');
    }

    async function payObligation(kind, row, values = {}) {
        const payload = {
            transaction_date: values.date || today(),
            payment_method: values.payment || 'Bank',
            note: values.note || `Pembayaran ${row.name}`,
        };
        if (kind === 'installments') {
            return mutate(`/installments/${databaseId(row.id)}/pay`, 'POST', payload);
        }
        return mutate('/transactions', 'POST', {
            ...payload, type: 'expense', amount: row.amount, category: 'Other',
            obligation_type: 'fixed', obligation_id: Number(databaseId(row.id)),
        });
    }

    async function purchaseWishlist(wish, date) {
        return mutate(`/wishlists/${databaseId(wish.id)}/purchase`, 'POST', {
            transaction_date: date, payment_method: 'Bank', category: 'Shopping',
        });
    }

    return {
        load, completeSetup, saveSettings, resetAccount,
        saveRecord, deleteRecord, payObligation, purchaseWishlist,
    };
}

export const account = createAccountData(state);
