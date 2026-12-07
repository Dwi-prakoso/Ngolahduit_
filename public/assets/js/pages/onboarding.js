import { state, uid, money, today } from '../core/state.js';
import { validate } from '../components/forms.js';
import { enter } from '../components/animations.js';
import { navigate } from '../core/navigation.js';
import { toast } from '../components/toast.js';
import { account } from '../core/account.js';

export function initSetup(render) {
    const main=document.querySelector('#main-content');
    const setup=main.querySelector('.setup-main');
    const panels=[...main.querySelectorAll('.setup-panel')];
    const welcome=main.querySelector('.welcome-stage');
    const steps=main.querySelector('.welcome-steps');
    const index=main.querySelector('.setup-index');
    const progress=document.createElement('div');progress.className='setup-progress';progress.setAttribute('role','progressbar');progress.setAttribute('aria-label','Kemajuan setup');progress.setAttribute('aria-valuemin','0');progress.setAttribute('aria-valuemax','7');
    progress.innerHTML='<span></span>'.repeat(7);index.before(progress);
    main.querySelectorAll('input,select').forEach(input=>{
        if(input.type==='radio')return;
        if(input.id in state.setupDraft)input.value=state.setupDraft[input.id];
        if (['setup-name', 'opening-balance', 'setup-monthly', 'setup-weekly',
            'setup-safe-percent', 'setup-warning-threshold'].includes(input.id)) {
            input.required = true;
        }
        if(input.type==='number')input.max=input.id==='setup-safe-percent'?'100':input.id==='installment-months'?'120':'999999999999';
    });
    const radio=main.querySelector(`input[name="has-paylater"][value="${state.setupDraft.hasPaylater || 'no'}"]`);radio.checked=true;
    const capture=()=>{main.querySelectorAll('input:not([type="radio"]),select').forEach(i=>state.setupDraft[i.id]=i.value);state.setupDraft.hasPaylater=main.querySelector('[name="has-paylater"]:checked').value;};
    const payFields=()=>{
        const yes=main.querySelector('[name="has-paylater"]:checked').value==='yes';
        ['installment-name','installment-amount','installment-months','installment-due'].forEach(id=>{const input=main.querySelector(`#${id}`);input.closest('.field').hidden=!yes;input.required=yes;});
        panels[4].querySelector('[data-action="installment"]').hidden=!yes;
    };
    main.querySelector('#setup-name').maxLength=35;
    main.querySelector('#setup-safe-percent').value ||= '10';
    main.querySelector('#setup-warning-threshold')
        .setAttribute('aria-describedby', 'setup-warning-help');
    main.querySelector('#installment-months').value ||= '3';
    main.querySelector('#installment-months').min='1';
    main.querySelector('#installment-due').value ||= today();
    main.querySelector('#setup-weekly').value ||= '0';
    const safeChoices=document.createElement('div');safeChoices.className='choice-row';safeChoices.innerHTML=[10,20,30].map(n=>`<button type="button" class="neo-button outline" data-safe="${n}">${n}%</button>`).join('');panels[5].querySelector('.setup-subtitle').after(safeChoices);
    main.addEventListener('input',e=>{if(e.target.id==='setup-monthly')main.querySelector('#setup-weekly').value=Math.round(Number(e.target.value)/4);capture();if(state.setupStep===6)panels[5].querySelector('h3').textContent=money(Number(state.setupDraft['opening-balance']||0)*Number(state.setupDraft['setup-safe-percent']||0)/100);});main.addEventListener('change',()=>{capture();payFields();});payFields();
    const show=step=>{
        state.setupStep=step;
        setup.hidden=step===0;welcome.hidden=step!==0;steps.hidden=step!==0;
        panels.forEach((panel,i)=>panel.hidden=i+1!==step);
        index.querySelectorAll('a').forEach((a,i)=>{a.setAttribute('aria-disabled',String(i+1>step));a.toggleAttribute('aria-current',i+1===step);});
        progress.setAttribute('aria-valuenow',String(step));progress.querySelectorAll('span').forEach((s,i)=>s.classList.toggle('done',i<step));
        if(step===6){const value=Number(state.setupDraft['opening-balance']||0)*Number(state.setupDraft['setup-safe-percent']||0)/100;panels[5].querySelector('h3').textContent=money(value);panels[5].querySelector('.setup-summary p').textContent='Perkiraan dana aman dari saldo awal.';}
        if (step === 7) {
            const opening = Number(state.setupDraft['opening-balance'] || 0);
            const installment = state.installments.reduce((sum, row) => sum + row.amount, 0);
            const fixed = state.fixed.reduce((sum, row) => sum + row.amount, 0);
            const safe = Number(state.setupDraft['setup-safe-percent'] || 0);
            const values = [
                money(opening), money(Number(state.setupDraft['setup-monthly'] || 0)),
                money(installment), `${safe}%`,
                money(Number(state.setupDraft['setup-warning-threshold'])),
                money(opening - installment - fixed - opening * safe / 100),
            ];
            panels[6].querySelectorAll('.summary-line strong')
                .forEach((element, i) => element.textContent = values[i]);
            panels[6].querySelector('h2').textContent =
                `You're set, ${state.setupDraft['setup-name']}!`;
            panels[6].querySelector('.info-note').textContent =
                'Periksa ringkasan, lalu klik Lihat Dashboard untuk menyimpan setup.';
        }
        const visible=step?panels[step-1]:welcome;enter(visible);
        const heading=visible.querySelector('h1,h2');heading.tabIndex=-1;heading.focus({preventScroll:true});window.scrollTo({top:0,behavior:'instant'});
    };
    function finishPending(panel) {
        const isFixed=panel.id==='setup-fixed';const isPay=panel.id==='setup-paylater';
        if(!isFixed&&!isPay)return true;
        if(isPay&&state.setupDraft.hasPaylater!=='yes')return true;
        const prefix=isFixed?'fixed':'installment';
        const name=main.querySelector(`#${prefix}-name`);const amount=main.querySelector(`#${prefix}-amount`);
        if(!name.value&&!amount.value)return true;
        name.required=true;amount.required=true;amount.min='1';
        if(!validate(panel))return false;
        const item={id:uid(),name:name.value.trim(),amount:Number(amount.value),paid:[]};
        if(isPay){item.months=Number(main.querySelector('#installment-months').value);item.due=main.querySelector('#installment-due').value;}
        state[isFixed?'fixed':'installments'].push(item);name.value='';amount.value='';capture();render();return true;
    }
    const saveStatus = document.createElement('p');
    saveStatus.className = 'info-note';
    saveStatus.setAttribute('role', 'status');
    saveStatus.setAttribute('aria-live', 'polite');
    saveStatus.hidden = true;
    panels[6].querySelector('.setup-footer').before(saveStatus);
    let saving = false;
    main.addEventListener('click',async e=>{
        const action=e.target.closest('[data-action]');
        if(action&&['fixed','installment'].includes(action.dataset.action)){
            e.preventDefault();e.stopPropagation();const panel=action.closest('.setup-panel');
            const prefix=action.dataset.action==='fixed'?'fixed':'installment';
            main.querySelector(`#${prefix}-name`).required=true;main.querySelector(`#${prefix}-amount`).required=true;
            if(!validate(panel))return;capture();if(finishPending(panel)){render();toast('Kewajiban demo ditambahkan.');}
            return;
        }
        const safe=e.target.closest('[data-safe]');if(safe){main.querySelector('#setup-safe-percent').value=safe.dataset.safe;capture();show(6);return;}
        const link=e.target.closest('a[href]');if(!link)return;
        if(link.closest('.setup-panel')&&link.getAttribute('href')==='index.php'){
            e.preventDefault();
            if (saving) return;
            capture();
            saving = true;
            const originalText = link.textContent;
            link.textContent = 'Menyimpan…';
            link.setAttribute('aria-disabled', 'true');
            main.setAttribute('aria-busy', 'true');
            main.querySelectorAll('a, button, input, select').forEach(control => {
                control.setAttribute('inert', '');
            });
            saveStatus.textContent = 'Menyimpan setup ke database…';
            saveStatus.hidden = false;
            try {
                if (state.setupComplete) await account.load();
                else await account.completeSetup();
                render();
                const opened = await navigate(link.href);
                if (!opened) throw new Error('Data tersimpan, tetapi dashboard belum bisa dibuka.');
                toast('Setup berhasil disimpan.');
            } catch (error) {
                const fields = Object.values(error.fields || {}).filter(v => typeof v === 'string');
                const prefix = state.setupComplete ? 'Data sudah tersimpan. ' : '';
                saveStatus.textContent = prefix + error.message + (fields.length
                    ? ' ' + fields.join(' ') : ' Klik lagi untuk mencoba kembali.');
            } finally {
                saving = false;
                link.textContent = originalText;
                link.removeAttribute('aria-disabled');
                main.removeAttribute('aria-busy');
                main.querySelectorAll('[inert]').forEach(control => {
                    control.removeAttribute('inert');
                });
            }
            return;
        }
        const href=link.getAttribute('href');if(!href.startsWith('#'))return;
        const target=href==='#main-content'?0:panels.findIndex(p=>`#${p.id}`===href)+1;
        if(target===0&&href!=='#main-content')return;e.preventDefault();
        if(link.closest('.setup-index')&&target>state.setupStep)return;
        if(target>state.setupStep&&state.setupStep){capture();const current=panels[state.setupStep-1];if(!finishPending(current))return;
            // Optional obligation fields can be empty when no new row is being added.
            if(['setup-fixed','setup-paylater'].includes(current.id)){current.querySelectorAll('input').forEach(i=>i.required=false);}
            if(!validate(current))return;
        }
        capture();show(target);
    });
    // Update obligation rows without losing the current setup step or draft inputs.
    document.addEventListener('demo:render',()=>{
        if(!main.isConnected)return;
        ['fixed','installments'].forEach((key,i)=>{const panel=panels[i===0?3:4];let list=panel.querySelector('[data-setup-items]');if(!list){list=document.createElement('div');list.dataset.setupItems='';panel.querySelector('.setup-subtitle').after(list);}list.replaceChildren(...state[key].map(item=>{const p=document.createElement('div');p.className='summary-line';const label=document.createElement('span');label.textContent=`${item.name} · ${money(item.amount)}`;const remove=document.createElement('button');remove.type='button';remove.className='neo-plain';remove.dataset.remove=key==='fixed'?'fixed':'installment';remove.dataset.id=item.id;remove.textContent='Hapus';remove.setAttribute('aria-label',`Hapus ${item.name}`);p.append(label,remove);return p;}));});
    },{signal: lifecycleSignal(main)});
    show(state.setupStep);
}
function lifecycleSignal(main) {
    const controller=new AbortController();
    const observer=new MutationObserver(()=>{if(!main.isConnected){controller.abort();observer.disconnect();}});
    observer.observe(document,{childList:true,subtree:true});return controller.signal;
}
