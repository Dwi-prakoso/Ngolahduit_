import { state, uid, today, escape, money, totals, financialStatus, purchaseImpact } from './state.js';
import { openModal, closeModal } from './modal.js';
import { toast } from './toast.js';
import { confirm } from './modal.js';

export function validate(root) {
    let first = null;
    root.querySelectorAll('.field-error').forEach(e => e.remove());
    root.querySelectorAll('input,select,textarea').forEach(input => {
        input.removeAttribute('aria-invalid'); input.removeAttribute('aria-describedby');
        if (input.disabled || input.type === 'radio' || input.type === 'hidden' || input.closest('[hidden]')) return;
        const blank = !input.value.trim();
        let message = '';
        if (input.required && blank) message = 'Bagian ini perlu diisi.';
        else if (input.type === 'number' && !blank && (!Number.isFinite(input.valueAsNumber) || !input.validity.valid)) message = `Isi angka bulat antara ${input.min || '0'} dan ${input.max || '999999999999'}.`;
        else if (!input.validity.valid) message = 'Periksa kembali nilai yang diisi.';
        if (message) {
            const error = document.createElement('p'); error.className = 'field-error'; error.id = `${input.id}-error`; error.textContent = message; error.setAttribute('role','alert');
            input.setAttribute('aria-invalid','true'); input.setAttribute('aria-describedby',error.id);
            input.closest('.field')?.append(error); first ||= input;
        }
    });
    if (first) { first.focus(); return false; }
    return true;
}

function field(name, label, type = 'text', value = '', min = null, max = null) {
    return `<div class="field"><label for="editor-${name}">${label}</label><input id="editor-${name}" name="${name}" type="${type}" value="${escape(value)}" required ${type === 'number' ? `min="${min ?? 1}" max="${max ?? 999999999999}" step="1"` : 'maxlength="100"'}></div>`;
}
function select(name, label, choices, value) {
    return `<div class="field"><label for="editor-${name}">${label}</label><select id="editor-${name}" name="${name}">${choices.map(option => `<option ${option === value ? 'selected' : ''}>${escape(option)}</option>`).join('')}</select></div>`;
}
const footer = '<div class="modal-footer"><button type="button" class="neo-button outline" data-close-modal>Cancel</button><button class="neo-button" type="submit">Save demo</button></div>';
function modeTabs(selected) {
    return `<div class="modal-tabs" role="group" aria-label="Transaction type">${[['income','Income'],['expense','Expense'],['installment','PayLater']].map(([value,label])=>`<button type="button" class="modal-tab ${value===selected?'selected':''}" data-mode="${value}" aria-pressed="${value===selected}">${label}</button>`).join('')}</div>`;
}
function bindTabs(dialog,onSave) {
    dialog.querySelectorAll('[data-mode]').forEach(button=>button.addEventListener('click',()=>editor(button.dataset.mode,null,onSave)));
}

export function editor(kind, item, onSave) {
    if (['transaction','income','expense'].includes(kind)) return transaction(kind, item, onSave);
    let content = '';
    let title = '';
    if (kind === 'wishlist') {
        title = item ? 'Edit wishlist' : 'What are you chasing?';
        content = field('name','Nama barang','text', item?.name) + field('amount','Harga · Rupiah','number',item?.amount) +
            `<div class="form-row">${select('priority','Priority',['High','Medium','Low'],item?.priority || 'Medium')}${select('emoji','Icon',['🎯','🪑','💻','🎧','👟','👕','📱','✈️','📚','🎮'],item?.emoji || '🎯')}</div>` + select('status','Status',['Wishlist','Purchased'],item?.status || 'Wishlist');
    } else {
        title = kind === 'fixed' ? 'Kebutuhan rutin' : 'Your PayLater';
        content = field('name','Nama','text',item?.name) + field('amount','Nominal per bulan · Rupiah','number',item?.amount);
        if (kind === 'installment') content += `<div class="form-row">${field('months','Sisa bulan','number',item?.months ?? 3,1,120)}${field('due','Jatuh tempo','date',item?.due || today())}</div>`;
    }
    const dialog = openModal(title,'Mode demo: perubahan sementara dan tidak dikirim ke server.',`<form data-editor="${kind}" novalidate>${kind==='installment'&&!item?modeTabs(kind):''}${content}${footer}</form>`);
    bindTabs(dialog,onSave);
    dialog.querySelector('form').addEventListener('submit', async e => {
        e.preventDefault();
        if (!validate(e.target)) return;
        e.target.querySelector('[type="submit"]').disabled=true;
        const fields = Object.fromEntries(new FormData(e.target));
        const value = { ...item, ...fields, id: item?.id || uid(), amount: Number(fields.amount) };
        if (kind === 'installment') { value.months = Number(fields.months); value.paid = item?.paid || []; }
        if (kind === 'fixed') value.paid = item?.paid || [];
        if (kind === 'wishlist') value.status = fields.status;
        value.name=value.name.trim();
        const key = {wishlist:'wishlist',fixed:'fixed',installment:'installments'}[kind];
        state[key] = [...state[key].filter(row => row.id !== value.id),value];
        onSave(); await closeModal(); toast('Perubahan demo diterapkan. Belum tersimpan ke server.');
    });
}
function transaction(kind, item, onSave) {
    const fragment = document.querySelector('#transaction-form-template').content.cloneNode(true);
    const dialog = openModal(item ? 'Edit transaction' : 'What happened?', 'Catat sekarang. Ini hanya demo sementara, tanpa penyimpanan.', fragment);
    const form = dialog.querySelector('form');
    form.elements.type.closest('.field').hidden=true;
    if(!item){form.insertAdjacentHTML('afterbegin',modeTabs(kind==='transaction'?'income':kind));bindTabs(dialog,onSave);}
    form.elements.type.value = item?.type || (kind === 'expense' ? 'expense' : 'income');
    form.elements.date.value = item?.date || today();
    if (item) ['amount','category','payment','note'].forEach(key => { form.elements[key].value = item[key] ?? ''; });
    else if (kind === 'expense') form.elements.category.value = 'Food';
    const categories=form.elements.type.value==='income'?['Freelance','Allowance','Salary','Gift','Other']:['Food','Transport','Shopping','Productivity','Internet','Entertainment','PayLater','Other'];
    if(item&&!categories.includes(item.category))categories.push(item.category);
    form.elements.category.replaceChildren(...categories.map(c=>new Option(c,c,false,c===(item?.category||(kind==='expense'?'Food':'Freelance')))));
    if(form.elements.type.value==='income')form.elements.category.closest('.field').insertAdjacentHTML('afterend','<div class="field"><label for="tx-subcategory">Subcategory (opsional)</label><input id="tx-subcategory" name="subcategory" maxlength="100" placeholder="Design / coding / lainnya"></div>');
    if(item&&form.elements.subcategory)form.elements.subcategory.value=item.subcategory||'';
    if(form.elements.type.value==='expense'&&[...state.fixed,...state.installments].length){
        form.elements.payment.closest('.form-row').insertAdjacentHTML('afterend',`<div class="field"><label for="tx-obligation">Bayar kewajiban (opsional)</label><select id="tx-obligation" name="obligationId"><option value="">Bukan pembayaran kewajiban</option>${[...state.fixed,...state.installments].map(o=>`<option value="${o.id}">${escape(o.name)} · ${money(o.amount)}</option>`).join('')}</select></div>`);
        form.elements.obligationId.value=item?.obligationId||'';
        form.elements.obligationId.addEventListener('change',()=>{const row=[...state.fixed,...state.installments].find(o=>o.id===form.elements.obligationId.value);if(row){form.elements.amount.value=row.amount;form.elements.note.value=`Pembayaran ${row.name}`;form.elements.category.value='Other';}});
    }
    form.elements.type.addEventListener('change', e => {
        if (e.target.value === 'installment') { editor('installment',null,onSave); return; }
        form.elements.category.value = e.target.value === 'income' ? 'Freelance' : 'Food';
    });
    form.addEventListener('submit', async e => {
        e.preventDefault(); if (!validate(form)) return;
        const fields = Object.fromEntries(new FormData(form));
        const value = {...item,...fields,id:item?.id || uid(),amount:Number(fields.amount)};
        const next=[...state.transactions.filter(t=>t.id!==value.id),value];
        const nextBalance=state.opening+next.reduce((s,t)=>s+(t.type==='income'?t.amount:-t.amount),0);
        if(nextBalance<0){form.querySelector('.error-note')?.remove();form.insertAdjacentHTML('beforeend','<p class="error-note" role="alert">Saldo lo nggak bisa di bawah Rp0. Catat saldo awal atau income dulu.</p>');return;}
        if(value.type==='expense'&&!value.obligationId){
            const current=totals();const original=state.transactions.find(t=>t.id===value.id);const after=current.available-(value.amount-(original?.amount||0))*(1-state.settings.safe/100);
            if(financialStatus(after)!=='Safe'||value.amount>=current.available*.3){
                confirmExpense(value,after,current.available,onSave,()=>transaction(kind,{...value},onSave));return;
            }
        }
        form.querySelector('[type="submit"]').disabled=true;
        state.transactions = [...state.transactions.filter(t => t.id !== value.id),value];
        onSave(); await closeModal(); toast('Transaksi demo diterapkan. Belum tersimpan ke server.');
    });
}
function confirmExpense(value,after,before,onSave,back) {
    const dialog=openModal('Hold up. Take a look.','Keputusan tetap di tangan lo. Cek dampaknya dulu.',`<div class="warning-box ${after<0?'risk':''}"><strong>${money(value.amount)}</strong><p>Pembelian ini mengurangi ruang spending lo bulan ini.</p><div class="summary-line"><span>Sebelum</span><b>${money(before)}</b></div><div class="summary-line"><span>Setelah transaksi</span><b>${money(after)}</b></div><p>Perhitungan demo. Validasi akhir akan dilakukan backend.</p></div><div class="modal-footer"><button type="button" class="neo-button outline" data-back>Back</button><button type="button" class="neo-button" data-save-anyway>Save anyway</button></div>`);
    dialog.querySelector('[data-back]').addEventListener('click',back);
    dialog.querySelector('[data-save-anyway]').addEventListener('click',async()=>{state.transactions=[...state.transactions.filter(t=>t.id!==value.id),value];onSave();await closeModal();toast('Pengeluaran demo diterapkan.');},{once:true});
}
export function wishDetail(wish, onSave) {
    const after=purchaseImpact(wish.amount);const status=financialStatus(after);
    const dialog = openModal(wish.name, `${wish.priority} priority · ${wish.status}`, `<div class="wish-detail"><span class="wish-emoji">${escape(wish.emoji)}</span><h3>${money(wish.amount)}</h3><div class="warning-box ${status==='Risk'?'risk':''}"><strong>${wish.status==='Purchased'?'Purchased ✓':status==='Safe'?'✓ Looks safe':status==='Caution'?'⚠ Consider':'⚠ Hold up'}</strong><p>Simulasi dampak pada dana demo, belum disimpan ke backend.</p><div class="summary-line"><span>Available sekarang</span><b>${money(totals().available)}</b></div><div class="summary-line"><span>Kalau beli sekarang</span><b>${money(after)}</b></div></div><div class="settings-actions"><button type="button" class="neo-button outline" data-edit-wish>Edit</button><button type="button" class="neo-button destructive" data-delete-wish>Hapus</button><button type="button" class="neo-button" data-purchase ${wish.status === 'Purchased' ? 'disabled' : ''}>${wish.status === 'Purchased' ? 'Purchased' : 'Buy now'}</button></div><button type="button" class="neo-plain" data-close-modal>Save for later</button></div>`);
    dialog.querySelector('[data-edit-wish]').addEventListener('click', () => editor('wishlist',wish,onSave));
    dialog.querySelector('[data-delete-wish]').addEventListener('click',()=>confirm('Hapus wishlist?','Barang ini dihapus dari daftar demo.',()=>{state.wishlist=state.wishlist.filter(w=>w.id!==wish.id);onSave();toast('Wishlist demo dihapus.');}));
    let buying=false;
    dialog.querySelector('[data-purchase]').addEventListener('click', async e => {
        if(!buying){buying=true;e.target.textContent='Confirm purchase';e.target.closest('.wish-detail').insertAdjacentHTML('beforeend','<p class="info-note">Pembelian dicatat sebagai pengeluaran demo. Klik Confirm purchase untuk lanjut.</p>');return;}
        if(totals().balance<wish.amount){dialog.querySelector('.error-note')?.remove();dialog.querySelector('.wish-detail').insertAdjacentHTML('beforeend','<p class="error-note" role="alert">Saldo lo nggak bisa di bawah Rp0.</p>');return;}
        state.transactions.push({id:uid(),type:'expense',amount:wish.amount,category:'Shopping',payment:'Bank',date:today(),note:wish.name});
        wish.status = 'Purchased'; onSave(); await closeModal();
        toast('Pembelian demo dicatat. Tidak ada pembayaran sungguhan.');
    });
}
