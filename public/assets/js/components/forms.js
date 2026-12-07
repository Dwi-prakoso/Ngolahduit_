import {
    state, today, escape, money, totals, financialStatus, purchaseImpact,
    expenseWarningRequired, acknowledgeExpenseWarning,
} from '../core/state.js';
import { openModal, closeModal, confirm, runDialogAction } from './modal.js';
import { toast } from './toast.js';
import { account } from '../core/account.js';

export function validate(root) {
    let first = null;
    root.querySelectorAll('.field-error').forEach(error => error.remove());
    root.querySelectorAll('input,select,textarea').forEach(input => {
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
        if (input.disabled || ['radio', 'hidden'].includes(input.type)
            || input.closest('[hidden]')) return;
        const blank = !input.value.trim();
        let message = '';
        if (input.required && blank) message = 'Bagian ini perlu diisi.';
        else if (input.type === 'number' && !blank
            && (!Number.isFinite(input.valueAsNumber) || !input.validity.valid)) {
            const range = `${input.min || '0'} dan ${input.max || '999999999999'}`;
            message = `Isi angka bulat antara ${range}.`;
        } else if (!input.validity.valid) message = 'Periksa kembali nilai yang diisi.';
        if (!message) return;
        const error = document.createElement('p');
        error.className = 'field-error';
        error.id = `${input.id}-error`;
        error.textContent = message;
        error.setAttribute('role', 'alert');
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', error.id);
        input.closest('.field')?.append(error);
        first ||= input;
    });
    first?.focus();
    return !first;
}

function field(name, label, type = 'text', value = '', min = 1, max = 999999999999) {
    const limits = type === 'number' ? `min="${min}" max="${max}" step="1"` : 'maxlength="100"';
    return `<div class="field"><label for="editor-${name}">${label}</label>
        <input id="editor-${name}" name="${name}" type="${type}"
            value="${escape(value)}" required ${limits}></div>`;
}

function select(name, label, choices, value) {
    return `<div class="field"><label for="editor-${name}">${label}</label>
        <select id="editor-${name}" name="${name}">${choices.map(option =>
            `<option ${option === value ? 'selected' : ''}>${escape(option)}</option>`
        ).join('')}</select></div>`;
}

const footer = `<div class="modal-footer">
    <button type="button" class="neo-button outline" data-close-modal>Cancel</button>
    <button class="neo-button" type="submit">Save</button></div>`;

function modeTabs(selected) {
    return `<div class="modal-tabs" role="group" aria-label="Transaction type">${[
        ['income', 'Income'], ['expense', 'Expense'], ['installment', 'PayLater'],
    ].map(([value, label]) => `<button type="button"
        class="modal-tab ${value === selected ? 'selected' : ''}" data-mode="${value}"
        aria-pressed="${value === selected}">${label}</button>`).join('')}</div>`;
}

function bindTabs(dialog, onSave) {
    dialog.querySelectorAll('[data-mode]').forEach(button => {
        button.addEventListener('click', () => editor(button.dataset.mode, null, onSave));
    });
}

export function savedMessage(result, message) {
    return result.refreshError
        ? 'Data tersimpan, tetapi daftar belum diperbarui. Muat ulang halaman sebelum lanjut.'
        : message;
}

async function finish(result, onSave, message) {
    onSave();
    await closeModal();
    toast(savedMessage(result, message));
}

export function editor(kind, item, onSave) {
    if (['transaction', 'income', 'expense'].includes(kind)) return transaction(kind, item, onSave);
    let content;
    let title;
    if (kind === 'wishlist') {
        title = item ? 'Edit wishlist' : 'What are you chasing?';
        content = field('name', 'Nama barang', 'text', item?.name)
            + field('amount', 'Harga · Rupiah', 'number', item?.amount)
            + `<div class="form-row">${select('priority', 'Priority',
                ['High', 'Medium', 'Low'], item?.priority || 'Medium')}${select('emoji', 'Icon',
                ['🎯', '🪑', '💻', '🎧', '👟', '👕', '📱', '✈️', '📚', '🎮'],
                item?.emoji || '🎯')}</div>`
            + select('status', 'Status', ['Wishlist', 'Purchased'], item?.status || 'Wishlist');
    } else {
        title = kind === 'fixed' ? 'Kebutuhan rutin' : 'Your PayLater';
        content = field('name', 'Nama', 'text', item?.name)
            + field('amount', 'Nominal per bulan · Rupiah', 'number', item?.amount);
        if (kind === 'installment') content += `<div class="form-row">${
            field('months', 'Sisa bulan', 'number', item?.months ?? 3, item?.id ? 0 : 1, 120)}${
            field('due', 'Jatuh tempo', 'date', item?.due || today())}</div>`;
    }
    const dialog = openModal(title, 'Perubahan disimpan ke database setelah berhasil divalidasi.',
        `<form data-editor="${kind}" novalidate>${kind === 'installment' && !item
            ? modeTabs(kind) : ''}${content}${footer}</form>`);
    bindTabs(dialog, onSave);
    const form = dialog.querySelector('form');
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!validate(form)) return;
        const fields = Object.fromEntries(new FormData(form));
        const value = { ...item, ...fields, amount: Number(fields.amount) };
        if (kind === 'installment') value.months = Number(fields.months);
        runDialogAction(dialog, async () => {
            const result = await account.saveRecord(kind, value);
            await finish(result, onSave, 'Catatan berhasil disimpan.');
        });
    });
}

function transaction(kind, item, onSave) {
    const editing = Boolean(item?.id);
    const fragment = document.querySelector('#transaction-form-template').content.cloneNode(true);
    const dialog = openModal(editing ? 'Edit transaction' : 'What happened?',
        'Catat pemasukan atau pengeluaran. Data disimpan ke database.', fragment);
    const form = dialog.querySelector('form');
    form.elements.type.closest('.field').hidden = true;
    if (!editing) {
        form.insertAdjacentHTML('afterbegin', modeTabs(item?.type ||
            (kind === 'transaction' ? 'income' : kind)));
        bindTabs(dialog, onSave);
    }
    form.elements.type.value = item?.type || (kind === 'expense' ? 'expense' : 'income');
    form.elements.date.value = item?.date || today();
    if (item) ['amount', 'payment', 'note'].forEach(key => {
        form.elements[key].value = item[key] ?? '';
    });
    const type = form.elements.type.value;
    const categories = state.categories.filter(category => category.type === type)
        .map(category => category.name);
    if (item?.category && !categories.includes(item.category)) categories.push(item.category);
    form.elements.category.replaceChildren(...categories.map(category => new Option(
        category, category, false, category === (item?.category ||
            (type === 'expense' ? 'Food' : 'Freelance')),
    )));
    if (type === 'income') {
        form.elements.category.closest('.field').insertAdjacentHTML('afterend',
            `<div class="field"><label for="tx-subcategory">Subcategory (opsional)</label>
                <input id="tx-subcategory" name="subcategory" maxlength="100"
                    placeholder="Design / coding / lainnya"></div>`);
        form.elements.subcategory.value = item?.subcategory || '';
    }
    const obligations = [...state.fixed, ...state.installments];
    if (type === 'expense' && (obligations.length || item?.obligationId)) {
        const options = obligations.map(row => new Option(
            `${row.name} · ${money(row.amount)}`, row.id,
        ));
        if (item?.obligationId && !obligations.some(row => row.id === item.obligationId)) {
            options.push(new Option('Tautan catatan sebelumnya', item.obligationId));
        }
        form.elements.payment.closest('.form-row').insertAdjacentHTML('afterend',
            `<div class="field"><label for="tx-obligation">Bayar kewajiban (opsional)</label>
                <select id="tx-obligation" name="obligationId">
                    <option value="">Bukan pembayaran kewajiban</option></select></div>`);
        form.elements.obligationId.append(...options);
        form.elements.obligationId.value = item?.obligationId || '';
        form.elements.obligationId.addEventListener('change', () => {
            const row = obligations.find(value => value.id === form.elements.obligationId.value);
            if (row) {
                form.elements.amount.value = row.amount;
                form.elements.note.value = `Pembayaran ${row.name}`;
                form.elements.category.value = row.id.startsWith('installment:')
                    ? 'PayLater' : 'Other';
            }
        });
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!validate(form)) return;
        const fields = Object.fromEntries(new FormData(form));
        const value = { ...item, ...fields, amount: Number(fields.amount) };
        const current = totals();
        const original = state.transactions.find(row => row.id === value.id);
        const originalDelta = original
            ? (original.type === 'income' ? original.amount : -original.amount) : 0;
        const projected = current.balance - originalDelta
            + (value.type === 'income' ? value.amount : -value.amount);
        if (projected < 0) {
            showFormError(form, 'Saldo tidak cukup. Catat saldo awal atau pemasukan dulu.');
            return;
        }
        if (value.type === 'expense' && !value.obligationId) {
            const after = current.available
                + (projected - current.balance) * (1 - state.settings.safe / 100);
            if (expenseWarningRequired(current.available, after)) {
                confirmExpense(value, after, current.available, onSave,
                    () => transaction(kind, value, onSave));
                return;
            }
        }
        runDialogAction(dialog, async () => {
            const result = await account.saveRecord('transaction', value);
            await finish(result, onSave, 'Transaksi berhasil disimpan.');
        });
    });
}

function showFormError(form, message) {
    form.querySelector('.error-note')?.remove();
    const note = document.createElement('p');
    note.className = 'error-note';
    note.setAttribute('role', 'alert');
    note.textContent = message;
    form.append(note);
}

function confirmExpense(value, after, before, onSave, back) {
    const dialog = openModal('Hold up. Take a look.',
        'Keputusan tetap di tangan lo. Cek dampaknya dulu.',
        `<div class="warning-box ${after < 0 ? 'risk' : ''}">
            <strong>${money(value.amount)}</strong>
            <p>Pengeluaran ini mengurangi ruang spending lo bulan ini.</p>
            <div class="summary-line"><span>Sebelum</span><b>${money(before)}</b></div>
            <div class="summary-line"><span>Setelah transaksi</span><b>${money(after)}</b></div>
            <p>Angka ini perkiraan. Server memvalidasi saldo sebelum menyimpan.</p></div>
            <div class="modal-footer">
                <button type="button" class="neo-button outline" data-back>Back</button>
                <button type="button" class="neo-button" data-save-anyway>Save anyway</button>
            </div>`);
    dialog.querySelector('[data-back]').addEventListener('click', back);
    dialog.querySelector('[data-save-anyway]').addEventListener('click', () => {
        runDialogAction(dialog, async () => {
            const result = await account.saveRecord('transaction', value);
            acknowledgeExpenseWarning(after);
            await finish(result, onSave, 'Pengeluaran berhasil disimpan.');
        });
    });
}

export function wishDetail(wish, onSave) {
    const after = purchaseImpact(wish.amount);
    const status = financialStatus(after);
    const dialog = openModal(wish.name, `${wish.priority} priority · ${wish.status}`,
        `<div class="wish-detail"><span class="wish-emoji">${escape(wish.emoji)}</span>
            <h3>${money(wish.amount)}</h3>
            <div class="warning-box ${status === 'Risk' ? 'risk' : ''}">
                <strong>${wish.status === 'Purchased' ? 'Purchased ✓' : status === 'Safe'
                    ? '✓ Looks safe' : status === 'Caution' ? '⚠ Consider' : '⚠ Hold up'}</strong>
                <p>Pembelian dicatat sebagai pengeluaran.
                    Tidak ada pembayaran sungguhan.</p>
                <div class="summary-line"><span>Available sekarang</span>
                    <b>${money(totals().available)}</b></div>
                <div class="summary-line"><span>Kalau beli sekarang</span>
                    <b>${money(after)}</b></div></div>
            <div class="settings-actions">
                <button type="button" class="neo-button outline" data-edit-wish>Edit</button>
                <button type="button" class="neo-button destructive" data-delete-wish>Hapus</button>
                <button type="button" class="neo-button" data-purchase
                    ${wish.status === 'Purchased' ? 'disabled' : ''}>${wish.status === 'Purchased'
                        ? 'Purchased' : 'Buy now'}</button></div>
            <button type="button" class="neo-plain" data-close-modal>Save for later</button></div>`);
    dialog.querySelector('[data-edit-wish]').addEventListener('click', () => {
        editor('wishlist', wish, onSave);
    });
    dialog.querySelector('[data-delete-wish]').addEventListener('click', () => {
        confirm('Hapus wishlist?', 'Barang ini akan dihapus dari database.', async () => {
            const result = await account.deleteRecord('wishlist', wish.id);
            onSave();
            toast(savedMessage(result, 'Wishlist berhasil dihapus.'));
        });
    });
    let buying = false;
    dialog.querySelector('[data-purchase]').addEventListener('click', event => {
        if (!buying) {
            buying = true;
            event.target.textContent = 'Confirm purchase';
            const note = document.createElement('p');
            note.className = 'info-note';
            note.textContent = 'Klik Confirm purchase untuk mencatat pengeluaran di database.';
            dialog.querySelector('.wish-detail').append(note);
            return;
        }
        runDialogAction(dialog, async () => {
            const result = await account.purchaseWishlist(wish, today());
            await finish(result, onSave, 'Pembelian dicatat. Tidak ada pembayaran sungguhan.');
        });
    });
}
