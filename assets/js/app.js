import { state, totals, month, today, uid, money, escape, reset, isPaid, financialStatus } from './state.js';
import { number, enter } from './animations.js';
import { initModal, confirm } from './modal.js';
import { toast } from './toast.js';
import { initNavigation, initMenu, navigate } from './navigation.js';
import { editor, validate, wishDetail } from './forms.js';
import { chart } from './charts.js';
import { initSetup } from './onboarding.js';
import { account } from './account.js';

const $ = selector => document.querySelector(selector);
const empty = (title, copy) => `<div class="empty-state"><h3>${escape(title)}</h3><p>${escape(copy)}</p></div>`;
const rowButtons = (kind,id) => `<div class="transaction-actions"><button type="button" class="neo-plain" data-edit="${kind}" data-id="${id}" aria-label="Edit">Edit</button><button type="button" class="neo-plain" data-remove="${kind}" data-id="${id}" aria-label="Hapus">Hapus</button></div>`;
let priority = 'All';

function transactions(host, rows, editable = true) {
    if (!rows.length) { host.innerHTML = empty('Nothing here yet.','Belum ada transaksi yang cocok. Tambahkan catatan demo atau ubah filter.'); return; }
    host.innerHTML = `<div class="transaction-list">${rows.map(t => `<article class="transaction-row"><span class="transaction-icon ${t.type === 'income' ? 'bg-lime' : 'bg-pink'}" aria-hidden="true">${t.type === 'income' ? '↙' : '↗'}</span><div class="transaction-description"><strong>${escape(t.note || t.subcategory || t.category)}</strong><small>${escape(t.category)} · ${escape(t.date)} · ${escape(t.payment)}</small></div><div><span class="transaction-amount">${t.type === 'income' ? '+' : '−'}${money(t.amount)}</span>${editable ? rowButtons('transaction',t.id) : ''}</div></article>`).join('')}</div>`;
}
function wishes(host, rows) {
    if (!rows.length) { host.innerHTML = empty("Nothing you're chasing yet.",'Tambahkan wishlist atau pilih prioritas lain.'); return; }
    host.innerHTML = `<div class="wish-grid">${rows.map(w => `<article class="wish-card neo-card"><span class="wish-emoji" aria-hidden="true">${escape(w.emoji)}</span><h3>${escape(w.name)}</h3><span class="wish-price">${money(w.amount)}</span><footer><span class="priority">${escape(w.status === 'Purchased' ? 'PURCHASED' : w.priority.toUpperCase())}</span><button class="neo-plain" type="button" data-detail="${w.id}" aria-label="Lihat ${escape(w.name)}">Lihat</button></footer>${rowButtons('wishlist',w.id)}</article>`).join('')}</div>`;
}
function obligations(host, key) {
    const rows = state[key];
    if (!rows.length) { host.innerHTML = empty('Clean slate.','Belum ada kewajiban demo.'); return; }
    host.innerHTML = `<div class="obligations-grid">${rows.map(row => {
        const paid = isPaid(row.id);
        const done=key==='installments'&&row.months===0;
        return `<article class="obligation-card neo-card"><div class="section-title"><h3>${escape(row.name)}</h3><span class="status-pill">${done?'Lunas ✓':paid ? 'Paid ✓' : totals().balance>=totals().installment+totals().fixed?'Covered':'Risk'}</span></div><div class="obligation-amount">${money(row.amount)} <small>/ bulan</small></div>${key === 'installments' ? `<p>${row.months} bulan · Jatuh tempo ${escape(row.due)}</p>` : ''}<footer><button type="button" class="neo-button outline" data-pay="${key}" data-id="${row.id}" ${paid||done ? 'disabled' : ''}>${done?'Lunas':paid ? 'Sudah dibayar' : 'Bayar bulan ini'}</button></footer>${rowButtons(key === 'fixed' ? 'fixed' : 'installment',row.id)}</article>`;
    }).join('')}</div>`;
}
function render() {
    const values = totals();
    const current = state.transactions.filter(t => t.date.startsWith(month()));
    const page = document.body.dataset.page;
    document.querySelectorAll('.profile-mini strong').forEach(el => el.textContent = state.profile.name || 'Profil kamu');
    document.querySelectorAll('.profile-mini small').forEach(el => el.textContent = state.profile.name ? state.profile.status : 'Belum diatur');
    document.querySelectorAll('.profile-mini .avatar').forEach(el => el.textContent = state.profile.name ? state.profile.name[0].toUpperCase() : '?');
    if (page === 'index.php') {
        if(!$('.date-badge')){const badge=document.createElement('span');badge.className='date-badge';badge.textContent=new Intl.DateTimeFormat('id-ID',{month:'long',year:'numeric'}).format(new Date());$('.page-top-right').prepend(badge);}
        if (state.profile.name) {const hour=new Date().getHours();$('.page-top h1').textContent = `${hour<12?'Good morning':hour<17?'Good afternoon':'Good evening'}, ${state.profile.name} 👋`;}
        number($('.hero-balance'),values.balance);
        number($('.hero-bottom strong'),values.available);
        $('.hero-bottom small').textContent = 'Available to spend';
        const status=financialStatus(values.available);
        $('.status-pill').textContent = status==='Safe'?"You're good":status==='Caution'?'Take it slow':'Hold up';
        const note=$('.financial-note');note.classList.toggle('caution',status==='Caution');note.classList.toggle('risk',status==='Risk');
        note.querySelector('strong').textContent=status==='Safe'?"You're good. Boleh bernapas lega.":status==='Caution'?'Watch your spending. Pelan-pelan dulu.':'Hold up. Kasih uang lo ruang.';
        note.querySelector('p').textContent=status==='Safe'?'Kewajiban utama & safe money sudah masuk perhitungan. Ruang spending lo masih aman.':status==='Caution'?'Ruang aman mulai menipis. Pertimbangkan pengeluaran baru bulan ini.':'Kewajiban atau safe money belum tertutup. Tahan dulu pengeluaran yang bisa ditunda.';
        const target = $('.target-number');
        if(!target.querySelector('[data-income-number]'))target.innerHTML='<span data-income-number></span> <span class="target-baseline"></span>';
        target.querySelector('.target-baseline').textContent=`/ ${money(state.settings.monthly)}`;
        number(target.querySelector('span'),values.income);
        const p = state.settings.monthly ? Math.min(100,Math.round(values.income / state.settings.monthly * 100)) : 0;
        $('.target-card progress').value = p;
        $('.target-card progress').setAttribute('aria-label',`Income target: ${p}%`);
        $('.progress-copy b').textContent = `${p}% reached`;
        $('.target-foot').textContent=state.settings.monthly>values.income?`${money(state.settings.monthly-values.income)} lagi menuju target lo.`:'Satu langkah lagi buat masa depan lo.';
        ['income','expense','installment'].forEach((key,i) => number(document.querySelectorAll('.stat-card strong')[i],values[key]));
        const sections = document.querySelectorAll('.dashboard-section');
        let host=sections[0].querySelector('[data-recent]');
        if(!host){sections[0].querySelector('.empty-state')?.remove();host=document.createElement('div');host.dataset.recent='';sections[0].append(host);}
        transactions(host,[...state.transactions].sort((a,b)=>b.date.localeCompare(a.date)).slice(0,4),false);
        let wishHost=sections[1].querySelector('[data-preview-wishes]');
        if(!wishHost){sections[1].querySelector('.empty-state')?.remove();wishHost=document.createElement('div');wishHost.dataset.previewWishes='';sections[1].append(wishHost);}
        wishes(wishHost,state.wishlist.slice(0,2));
    }
    if ($('[data-transaction-list]')) {
        const host=$('[data-transaction-list]');
        const query=$('[data-search]').value.trim().toLowerCase();
        const all=$('[data-period]').value === 'all';
        const rows=state.transactions.filter(t=>(!host.dataset.type||t.type===host.dataset.type)&&(all||t.date.startsWith(month()))&&`${t.note} ${t.category} ${t.amount} ${t.payment}`.toLowerCase().includes(query)).sort((a,b)=>b.date.localeCompare(a.date));
        transactions(host,rows);
        const summary=$('.wide-summary');
        if(summary) {
            const heading=summary.querySelector('h2');
            if(!heading.querySelector('[data-total]'))heading.innerHTML='<span data-total></span><span class="target-baseline"></span>';
            number(heading.querySelector('[data-total]'),values[host.dataset.type === 'income'?'income':'expense']);
            heading.querySelector('.target-baseline').textContent=host.dataset.type==='income'?` / ${money(state.settings.monthly)}`:'';
            const progress=summary.querySelector('progress');
            if(progress){const p=state.settings.monthly?Math.min(100,Math.round(values.income/state.settings.monthly*100)):0;progress.value=p;progress.setAttribute('aria-label',`Income target: ${p}%`);summary.querySelector('.progress-copy b').textContent=`${p}% of monthly target`;summary.querySelector('.progress-copy span').textContent=`This week: ${money(values.weekly)} / ${money(state.settings.weekly)}`;}
            else summary.querySelector('p').textContent=`Available to spend: ${money(values.available)}`;
        }
    }
    document.querySelectorAll('[data-chart]').forEach(host=>chart(host,current.filter(t=>t.type===host.dataset.chart)));
    if($('[data-wish-list]'))wishes($('[data-wish-list]'),state.wishlist.filter(w=>priority==='All'||w.priority===priority));
    if($('[data-installment-list]')){obligations($('[data-installment-list]'),'installments');number($('.wide-summary h2'),values.installment);$('.wide-summary p').textContent=`${state.installments.length} cicilan demo · Belum terhubung ke server`;}
    if($('[data-fixed-list]'))obligations($('[data-fixed-list]'),'fixed');
    document.dispatchEvent(new CustomEvent('demo:render'));
}
function keyFor(kind) { return {transaction:'transactions',wishlist:'wishlist',fixed:'fixed',installment:'installments'}[kind]; }
function init() {
    if (state.setupComplete && document.body.dataset.page === 'onboarding.php') {
        return navigate(new URL('index.php', location.href).href, true, true);
    }
    if (!state.setupComplete && document.body.dataset.page !== 'onboarding.php') {
        return navigate(new URL('onboarding.php', location.href).href, true, true);
    }
    priority='All';
    initModal(); initMenu();
    document.body.addEventListener('click', e => {
        const action=e.target.closest('[data-action]');
        if(action){
            if (action.dataset.action === 'reset') {
                confirm('Reset seluruh data?',
                    'Profil, transaksi, wishlist, dan kewajiban di database akan direset.',
                    async () => {
                        try {
                            await account.resetAccount();
                            reset();
                            await navigate(new URL('onboarding.php', location.href).href, true, true);
                            toast('Data berhasil direset.');
                        } catch (error) {
                            toast(error.message);
                        }
                    });
            }
            else editor(action.dataset.action,null,render);
        }
        const edit=e.target.closest('[data-edit]');
        if(edit){const kind=edit.dataset.edit;editor(kind,state[keyFor(kind)].find(row=>row.id===edit.dataset.id),render);}
        const remove=e.target.closest('[data-remove]');
        if(remove){const key=keyFor(remove.dataset.remove);confirm('Hapus catatan demo?','Catatan ini akan dihapus dari memori tab ini.',()=>{if(key==='transactions'){const next=state.transactions.filter(row=>row.id!==remove.dataset.id);const balance=state.opening+next.reduce((s,t)=>s+(t.type==='income'?t.amount:-t.amount),0);if(balance<0){toast('Income ini masih dipakai untuk pengeluaran. Ubah pengeluarannya dulu.');return;}}state[key]=state[key].filter(row=>row.id!==remove.dataset.id);render();toast('Catatan demo dihapus.');});}
        const detail=e.target.closest('[data-detail]');if(detail)wishDetail(state.wishlist.find(w=>w.id===detail.dataset.detail),render);
        const filter=e.target.closest('[data-priority]');
        if(filter){priority=filter.dataset.priority;document.querySelectorAll('[data-priority]').forEach(b=>{b.classList.toggle('selected',b===filter);b.setAttribute('aria-pressed',String(b===filter));});render();}
        const pay=e.target.closest('[data-pay]');
        if(pay){const row=state[pay.dataset.pay].find(r=>r.id===pay.dataset.id);confirm(`Bayar ${row.name}?`,`${money(row.amount)} dicatat sebagai pengeluaran demo. Tidak ada pembayaran sungguhan.`,()=>{if(totals().balance<row.amount){toast('Saldo lo nggak bisa di bawah Rp0.');return;}state.transactions.push({id:uid(),type:'expense',amount:row.amount,category:pay.dataset.pay==='installments'?'PayLater':'Other',payment:'Bank',date:today(),note:`Pembayaran ${row.name}`,obligationId:row.id});if(pay.dataset.pay==='installments'){row.months=Math.max(0,row.months-1);const date=new Date(`${row.due}T12:00:00`);const day=date.getDate();date.setDate(1);date.setMonth(date.getMonth()+1);date.setDate(Math.min(day,new Date(date.getFullYear(),date.getMonth()+1,0).getDate()));row.due=`${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;}render();toast('Pembayaran demo dicatat.');});}
    });
    $('[data-search]')?.addEventListener('input',render);
    $('[data-period]')?.addEventListener('change',render);
    initSettings();
    if(document.body.dataset.page==='onboarding.php')initSetup(render);
    render(); enter($('main'));
}
function initSettings() {
    const form=$('#settings-form');if(!form)return;
    const values={name:state.profile.name,status:state.profile.status,goal:state.profile.goal,'monthly-target':state.settings.monthly,'weekly-target':state.settings.weekly,'safe-percent':state.settings.safe,'warning-threshold':state.settings.warning};
    for(const [name,value]of Object.entries(values)){const input=form.elements.namedItem(name);input.value=value;if(!['goal','status'].includes(name))input.required=true;if(input.type==='number')input.max=name==='safe-percent'?'100':'999999999999';}
    if(form.dataset.bound)return;form.dataset.bound='true';
    const saveStatus = document.createElement('p');
    saveStatus.className = 'info-note';
    saveStatus.setAttribute('role', 'status');
    saveStatus.hidden = true;
    form.append(saveStatus);
    form.addEventListener('submit', async e => {
        e.preventDefault();
        const button = form.querySelector('[type="submit"]');
        if (button.disabled || !validate(form)) return;
        button.disabled = true;
        saveStatus.hidden = false;
        saveStatus.textContent = 'Menyimpan pengaturan…';
        try {
            await account.saveSettings(Object.fromEntries(new FormData(form)));
            render();
            saveStatus.textContent = 'Pengaturan berhasil disimpan.';
            toast('Pengaturan berhasil disimpan.');
        } catch (error) {
            saveStatus.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
}

async function start() {
    const main = $('main');
    const loading = document.createElement('section');
    loading.className = main.className || 'setup-main';
    loading.setAttribute('role', 'status');
    loading.setAttribute('aria-live', 'polite');
    const heading = document.createElement('h1');
    heading.textContent = 'Memuat data…';
    const message = document.createElement('p');
    message.textContent = 'Mengambil profil dan catatan dari server.';
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.className = 'neo-button';
    retry.textContent = 'Coba lagi';
    retry.hidden = true;
    loading.append(heading, message, retry);
    main.hidden = true;
    main.before(loading);

    async function load() {
        retry.disabled = true;
        heading.textContent = 'Memuat data…';
        try {
            await account.load();
            initNavigation(init);
            await init();
            main.hidden = false;
            loading.remove();
        } catch (error) {
            heading.textContent = 'Data belum bisa dimuat';
            message.textContent = error.message + ' Pastikan database sudah diimpor dan MySQL aktif.';
            retry.hidden = false;
            retry.disabled = false;
        }
    }
    retry.addEventListener('click', load);
    await load();
}

start();
