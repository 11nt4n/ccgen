import './eal1-assurance';
import './st-ai-panel';
import './structured-editor';
import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-password-toggle]');
    const password = document.querySelector('#password');

    if (!toggle || !password) return;

    toggle.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
    });
});

let pendingInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    pendingInstallPrompt = event;
    const button = document.querySelector('[data-install-app]');
    if (button) button.style.display = 'inline-block';
});

window.addEventListener('appinstalled', () => {
    pendingInstallPrompt = null;
    const button = document.querySelector('[data-install-app]');
    if (button) button.style.display = 'none';
});

document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-install-app]');
    if (!button) return;
    if (pendingInstallPrompt) button.style.display = 'inline-block';
    button.addEventListener('click', async () => {
        if (!pendingInstallPrompt) return;
        const prompt = pendingInstallPrompt;
        pendingInstallPrompt = null;
        button.style.display = 'none';
        await prompt.prompt();
    });
});
function initializeWorkspace() {
    const shell=document.querySelector('.workspace-shell');
    const sidebar=document.querySelector('.workspace-sidebar');
    const toggle=document.querySelector('[data-sidebar-toggle]');
    if(shell&&sidebar&&toggle&&!toggle.dataset.initialized){
        toggle.dataset.initialized='true';
        const setSidebar=open=>{
            if(!open&&sidebar.contains(document.activeElement))toggle.focus();
            shell.classList.toggle('sidebar-collapsed',!open);
            sidebar.inert=!open;
            sidebar.setAttribute('aria-hidden',String(!open));
            toggle.setAttribute('aria-expanded',String(open));
            const label=open?'Sembunyikan sidebar':'Tampilkan sidebar';
            toggle.setAttribute('aria-label',label);toggle.title=label;
            try{sessionStorage.setItem('ccgen-sidebar-open',String(open));}catch{}
        };
        let open=false;
        try{open=sessionStorage.getItem('ccgen-sidebar-open')==='true';}catch{}
        setSidebar(open);
        toggle.addEventListener('click',()=>setSidebar(toggle.getAttribute('aria-expanded')!=='true'));
        document.addEventListener('keydown',event=>{
            if(shell.isConnected&&event.key==='Escape'&&toggle.getAttribute('aria-expanded')==='true'){
                setSidebar(false);toggle.focus();
            }
        });
    }
    const wizard=document.querySelector('[data-project-wizard]');
    if(wizard&&!wizard.dataset.initialized){
        wizard.dataset.initialized='true'; wizard.noValidate=true;
        const steps=[...wizard.querySelectorAll('[data-form-step]')];
        const tabs=[...wizard.querySelectorAll('[data-step-button]')];
        let current=0;
        const summary=()=>{
            const target=wizard.querySelector('[data-form-summary]'); target.replaceChildren();
            for(const [name,label] of Object.entries({name:'Nama proyek',developer_name:'Instansi / pengembang',contact_email:'Email kontak',toe_name:'Nama TOE',toe_version:'Versi TOE',scope:'Ruang lingkup',standard_id:'Standar',eal_package_id:'Target EAL'})){
                const field=wizard.elements.namedItem(name); const item=document.createElement('div');
                const dt=document.createElement('dt');dt.textContent=label;
                const dd=document.createElement('dd');dd.textContent=(field.tagName==='SELECT'?field.selectedOptions[0]?.textContent:field.value)||'Belum diisi';
                item.append(dt,dd); target.append(item);
            }
        };
        const show=index=>{
            current=index;steps.forEach((step,i)=>step.hidden=i!==current);
            tabs.forEach((tab,i)=>tab.setAttribute('aria-pressed',String(i===current)));
            wizard.querySelector('[data-step-back]').hidden=current===0;
            wizard.querySelector('[data-step-next]').hidden=current===steps.length-1;
            wizard.querySelector('[data-step-submit]').hidden=current!==steps.length-1;
            wizard.querySelector('[data-step-counter]').textContent='Langkah '+(current+1)+' dari '+steps.length;
            if(current===steps.length-1)summary();
        };
        const validate=()=>{
            const invalid=[...steps[current].querySelectorAll('input,textarea,select')].find(field=>!field.checkValidity());
            if(invalid){invalid.reportValidity();return false;}return true;
        };
        wizard.querySelector('[data-step-next]').addEventListener('click',()=>{if(validate())show(Math.min(current+1,steps.length-1));});
        wizard.querySelector('[data-step-back]').addEventListener('click',()=>show(Math.max(0,current-1)));
        tabs.forEach((tab,i)=>tab.addEventListener('click',()=>{if(i<current||validate())show(i);}));
        wizard.addEventListener('submit',event=>{
            if(current<steps.length-1){event.preventDefault();if(validate())show(current+1);return;}
            const invalid=[...wizard.querySelectorAll('input,textarea,select')].find(field=>!field.checkValidity());
            if(invalid){event.preventDefault();show(steps.indexOf(invalid.closest('[data-form-step]')));invalid.reportValidity();}
        });
        const standard=wizard.elements.namedItem('standard_id');const eal=wizard.elements.namedItem('eal_package_id');
        const filterEal=()=>{[...eal.options].forEach(option=>{const disabled=option.value!==''&&option.dataset.standard!==standard.value;option.hidden=disabled;option.disabled=disabled;if(disabled&&option.selected)eal.value='';});};
        standard.addEventListener('change',filterEal);filterEal();
        const error=wizard.querySelector('[data-form-error]')?.closest('[data-form-step]');show(error?steps.indexOf(error):0);
    }
    document.querySelectorAll('[data-chapter-group]').forEach(group=>{
        if(group.dataset.initialized)return;group.dataset.initialized='true';
        const buttons=[...group.querySelectorAll('[data-chapter-button]')];
        const panels=[...group.querySelectorAll('[data-chapter-panel]')];
        const choose=id=>{buttons.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.chapterButton===id)));panels.forEach(panel=>panel.hidden=panel.dataset.chapterPanel!==id);};
        buttons.forEach(button=>button.addEventListener('click',()=>{choose(button.dataset.chapterButton);history.replaceState(null,'','#'+button.dataset.chapterButton);}));
        const initial=location.hash.slice(1);choose(buttons.some(button=>button.dataset.chapterButton===initial)?initial:buttons[0]?.dataset.chapterButton);
    });
    document.querySelectorAll('[data-catalog-filter]').forEach(input=>input.addEventListener('input',()=>{
        const query=input.value.toLocaleLowerCase().trim();let count=0;
        document.querySelectorAll('[data-catalog-item]').forEach(card=>{card.hidden=!card.textContent.toLocaleLowerCase().includes(query);if(!card.hidden)count++;});
        const empty=document.querySelector('[data-catalog-empty]');if(empty)empty.hidden=count!==0;
    }));
}
document.addEventListener('DOMContentLoaded',initializeWorkspace);
document.addEventListener('livewire:navigated',initializeWorkspace);
import './st-assistant';

function preventRepeatedLogin() {
    const form = document.querySelector('.login-form');
    if (!form || form.dataset.submitGuard) return;
    form.dataset.submitGuard = 'yes';
    form.addEventListener('submit', event => {
        if (form.dataset.submitting === 'yes') { event.preventDefault(); return; }
        form.dataset.submitting = 'yes';
        const button = form.querySelector('[type="submit"]');
        if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); }
    });
}
document.addEventListener('DOMContentLoaded', preventRepeatedLogin);
document.addEventListener('livewire:navigated', preventRepeatedLogin);
window.addEventListener('pageshow', () => {
    const form = document.querySelector('.login-form');
    if (!form) return;
    delete form.dataset.submitting;
    const button = form.querySelector('[type="submit"]');
    if (button) { button.disabled = false; button.removeAttribute('aria-busy'); }
});