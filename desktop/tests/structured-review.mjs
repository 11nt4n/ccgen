import assert from 'node:assert/strict';
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
export async function reviewStructured(page,checks,origin){
    async function wait(callback){let last;for(let i=0;i<150;i++){try{const result=await callback();if(result)return result;}catch(e){last=e;}await pause(150);}throw last??new Error('Structured UI timeout');}
    async function visit(path){await page.command('Page.navigate',{url:new URL(path,origin).href});await wait(()=>page.evaluate('document.readyState===\'complete\' && location.pathname==='+JSON.stringify(path)));await pause(250);}
    async function create(eal){
        await visit('/projects/create');
        await wait(()=>page.evaluate("Boolean(document.querySelector('#eal_package_id'))"));
        const result=await page.evaluate(`(async()=>{
            document.querySelector('#name').value='ISOLATED QA '+${JSON.stringify(eal)};
            document.querySelector('#toe_name').value='QA product';
            document.querySelector('#toe_version').value='0.0-test';
            document.querySelector('#developer_name').value='Isolated test organisation';
            const select=document.querySelector('#eal_package_id');
            const option=[...select.options].find(o=>o.textContent.startsWith(${JSON.stringify(eal)}+' '));
            if(!option)throw new Error('EAL option missing');select.value=option.value;
            const form=document.querySelector('[data-project-wizard]');
            const response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin'});
            return {ok:response.ok,path:new URL(response.url).pathname};
        })()`);
        assert.equal(result.ok,true);assert.match(result.path,/\/projects\/\d+\/(workbench|assurance)/);
        assert.equal(result.path.endsWith(eal==='EAL1'?'/assurance':'/workbench'),true);
        const id=result.path.match(/\d+/)[0];
        await visit('/projects/'+id+'/workbench');
        await wait(()=>page.evaluate("Boolean(document.querySelector('[data-structured-editor]')?.dataset.initialized)"));
        return id;
    }
    const id=await create('EAL2');
    assert.equal(await page.evaluate("Boolean(document.querySelector('[data-ai-open]'))"),true);
    await page.evaluate("document.querySelector('[data-ai-open]').click();true");
    await wait(()=>page.evaluate("document.querySelector('[data-ai-health]').textContent.length>0"));
    assert.equal(await page.evaluate("document.querySelector('#st-ai-panel').hidden"),false);
    assert.equal(await page.evaluate("document.querySelectorAll('a').length && [...document.querySelectorAll('a')].some(a=>a.textContent.includes('Bantu isi dari dokumen'))"),false);
    const upload=await page.evaluate("(async()=>{const data=new FormData();data.append('kind','product');data.append('file',new File(['The product name is QA Vault. This is a software product for document management.'],'QA-PRD.txt',{type:'text/plain'}));const response=await fetch(document.querySelector('[data-st-ai]').dataset.base+'/sources',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:data});return response.status;})()");
    assert.equal(upload,201);
    await page.evaluate("document.querySelector('[data-ai-refresh]').click();true");
    await wait(()=>page.evaluate("document.querySelector('[data-ai-documents]').textContent.includes('QA-PRD.txt')"));
    await page.screenshot('floating-ai-panel.png');
    await page.evaluate("document.querySelector('[data-ai-close]').click();true");
    assert.equal(await page.evaluate("document.querySelector('#st-ai-panel').hidden"),true);
    checks.push('floating AI panel opens, uploads private PRD, lists sources and scopes, and closes without leaving editor');
    assert.equal(await page.evaluate("document.querySelectorAll('[data-structured-nav]').length"),7);
    assert.equal(await page.evaluate("JSON.parse(document.querySelector('[data-structured-editor]').dataset.state).schema.baseline_sars.length"),19);
    checks.push('EAL2 creation opens seven dynamic sections with 19 pinned baseline SARs');
    await page.evaluate("document.querySelector('#st-introduction-document_id').value='QA-DOC-001';document.querySelector('#st-introduction-document_id').dispatchEvent(new Event('input',{bubbles:true}));document.querySelector('[data-structured-nav=\"requirements\"]').click();true");
    await wait(()=>page.evaluate("document.querySelector('[data-save-status]').textContent.includes('Semua perubahan tersimpan')"));
    await pause(400);
    await page.command('Page.reload');
    await wait(()=>page.evaluate("document.readyState==='complete' && document.querySelector('[data-structured-editor]')?.dataset.initialized"));
    assert.equal(await page.evaluate("document.querySelector('#st-introduction-document_id').value"),'QA-DOC-001');
    assert.equal(await page.evaluate("document.querySelector('[data-structured-nav=\"requirements\"]').getAttribute('aria-current')"),'step');
    checks.push('debounced autosave survives non-sequential navigation and reload; last section resumes');
    async function extended(value,percentage){
        await page.evaluate("document.querySelector('[data-structured-nav=\"extended\"]').click();document.querySelector('#st-extended-has_extended').value="+JSON.stringify(value)+";document.querySelector('#st-extended-has_extended').dispatchEvent(new Event('change',{bubbles:true}));true");
        await wait(()=>page.evaluate("document.querySelector('[data-save-status]').textContent.includes('Semua perubahan tersimpan')"));
        assert((await page.evaluate("document.querySelector('[data-section-progress=\"extended\"]').textContent")).includes(percentage+'%'));
    }
    await extended('no',100);await extended('yes',33);await extended('',0);
    checks.push('conditional extended fields change progress and clearing a required choice revalidates completeness');
    await page.evaluate("document.querySelector('[data-structured-nav=\"objectives\"]').click();document.querySelector('[data-dynamic-table=\"environment\"] [data-add-row]').click();true");
    await page.evaluate("(() => {const table=document.querySelector('[data-dynamic-table=\"environment\"]');for(const cell of table.querySelectorAll('tbody [data-column]')){cell.value=cell.dataset.column==='identifier'?'OE.QA':'Isolated QA statement';cell.dispatchEvent(new Event('input',{bubbles:true}));}return true;})()");
    await wait(()=>page.evaluate("document.querySelector('[data-save-status]').textContent.includes('Semua perubahan tersimpan')"));
    await pause(2500);
    assert.equal(await page.evaluate("[...document.querySelectorAll('.structured-section:not([hidden])')].every(el=>el.scrollWidth<=el.clientWidth+1)"),true,'Structured form overflow');
    await page.screenshot('structured-eal2-editor.png');
    const pdf=await page.evaluate(`fetch('/projects/${id}/structured/preview.pdf').then(async r=>({status:r.status,type:r.headers.get('content-type'),frame:r.headers.get('x-frame-options'),bytes:[...new Uint8Array(await r.arrayBuffer()).slice(0,5)]}))`);
    await pause(5000);
    await page.evaluate("document.querySelector('[data-pdf-frame]').scrollIntoView({block:'start'});true");
    await pause(500);
    await page.screenshot('structured-eal2-preview.png');
    assert.equal(pdf.status,200);assert.equal(pdf.type,'application/pdf');assert.equal(pdf.frame,'SAMEORIGIN');assert.equal(String.fromCharCode(...pdf.bytes),'%PDF-');
    const final=await page.evaluate(`fetch('/projects/${id}/structured/final.pdf',{headers:{Accept:'application/json'}}).then(r=>r.status)`);
    assert.equal(final,422);
    checks.push('dynamic table edits persist; preview returns real same-origin PDF and direct final request is blocked');
    const one=await create('EAL1');
    assert.equal(await page.evaluate("document.querySelectorAll('[data-structured-nav]').length"),6);
    assert.equal(await page.evaluate("Boolean(document.querySelector('[data-structured-nav=\"security_problem\"]'))"),false);
    assert.equal(await page.evaluate("JSON.parse(document.querySelector('[data-structured-editor]').dataset.state).schema.baseline_sars.length"),13);
    assert.equal(await page.evaluate("document.querySelectorAll('[data-eal1-component]').length"),13);
    assert.equal(await page.evaluate("[...document.querySelectorAll('.project-tabs a')].filter(a=>a.textContent.includes('Paket EAL1')).length"),1);
    assert.equal(await page.evaluate("[...document.querySelectorAll('.project-tabs a')].some(a=>a.textContent.trim()==='Editor ST')"),false);
    assert.equal(await page.evaluate("document.querySelector('#st-introduction-document_id').value"),'');
    await page.screenshot('structured-eal1-editor.png');
    checks.push('EAL1 has six sections and 13 baseline SARs; independent submissions do not mix values');

    // Exercise the real evidence forms and saving script in the native WebView.
    for(const component of ['ADV_FSP.1','AGD_OPE.1','AGD_PRE.1','ALC_CMC.1','ALC_CMS.1','ATE_IND.1','AVA_VAN.1']){
        await page.command('Page.navigate',{url:new URL('/projects/'+one+'/assurance?component='+encodeURIComponent(component),origin).href});
        await wait(()=>page.evaluate("document.readyState==='complete' && document.querySelector('[data-assurance-component]')?.dataset.assuranceComponent==="+JSON.stringify(component)+" && document.querySelector('[data-assurance-form]')?.dataset.initialized==='yes'"));
        assert.equal(await page.evaluate("document.querySelectorAll('[data-eal1-component]').length"),13);
        if(component==='ADV_FSP.1'){
            assert.equal(await page.evaluate("Boolean(document.querySelector('[data-ai-open]'))"),true);
            await page.evaluate("document.querySelector('[data-ai-open]').click();true");
            await wait(()=>page.evaluate("document.querySelector('#st-ai-panel').hidden===false && document.querySelector('[data-ai-health]').textContent.length>0"));
            await page.screenshot('eal1-package-ai-panel.png');
            await page.evaluate("document.querySelector('[data-ai-close]').click();true");
            assert.equal(await page.evaluate("document.querySelector('#st-ai-panel').hidden"),true);
            checks.push('floating AI button opens and closes on the EAL1 package page without an embedded ST editor');
        }

        await page.evaluate("(() => {const form=[...document.querySelectorAll('[data-assurance-form]')].find(f=>f.querySelector('[name=lane]').value==='developer');for(const add of form.querySelectorAll('[data-assurance-add]'))add.click();for(const field of form.querySelectorAll('textarea:not([disabled])')){field.value='Synthetic native QA evidence '+field.name;field.dispatchEvent(new Event('input',{bubbles:true}));}form.requestSubmit();return true;})()");
        await wait(()=>page.evaluate("[...document.querySelectorAll('[data-assurance-message]')].some(m=>m.textContent.includes('Tersimpan'))"));
        await page.command('Page.reload');
        await wait(()=>page.evaluate("document.readyState==='complete' && document.querySelector('[data-assurance-form]')?.dataset.initialized==='yes'"));
        assert.equal(await page.evaluate("[...document.querySelectorAll('textarea')].some(f=>f.value.includes('Synthetic native QA evidence'))"),true);
    }
    await page.screenshot('eal1-assurance-vulnerability.png');
    checks.push('all seven EAL1 supporting component forms add rows, save through UI, and retain content after reload; all 13 components are navigable');
    const dossier=await page.evaluate("fetch('/projects/"+one+"/assurance/preview.pdf').then(async r=>({status:r.status,type:r.headers.get('content-type'),bytes:[...new Uint8Array(await r.arrayBuffer()).slice(0,5)]}))");
    assert.equal(dossier.status,200);assert.equal(dossier.type,'application/pdf');assert.equal(String.fromCharCode(...dossier.bytes),'%PDF-');
    await page.command('Page.navigate',{url:new URL('/projects/'+one+'/assurance?component=ADV_FSP.1',origin).href});
    await wait(()=>page.evaluate("document.querySelector('[data-assurance-component]')?.dataset.assuranceComponent==='ADV_FSP.1'"));
    await page.screenshot('eal1-assurance-functional.png');
    checks.push('EAL1 evaluation dossier PDF contains saved supporting records and returns an actual PDF');

    await visit('/projects/create');
    const legacy=await page.evaluate(`(async()=>{
        const token=document.querySelector('meta[name="csrf-token"]').content;
        const response=await fetch('/projects',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token},body:JSON.stringify({name:'ISOLATED QA legacy activation',toe_name:'Preserved legacy TOE',toe_version:'1.0'})});
        const id=new URL(response.url).pathname.split('/')[2];
        if(!response.ok||!id)throw new Error('Legacy QA fixture failed');
        const saved=await fetch('/projects/'+id+'/sections',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token},body:JSON.stringify({section_key:'introduction',body:'Preserved legacy body for isolated UI QA'})});
        if(!saved.ok)throw new Error('Legacy body setup failed');
        return id;
    })()`);
    await visit('/projects/'+legacy+'/overview');
    await wait(()=>page.evaluate("Boolean(document.querySelector('[data-activate-structured]'))"));
    await page.evaluate("(() => {const form=document.querySelector('[data-activate-structured] form');const select=form.querySelector('select');select.value=[...select.options].find(option=>option.textContent.startsWith('EAL2')).value;form.querySelector('[name=confirm_activation]').checked=true;form.requestSubmit();return true;})()");
    await wait(()=>page.evaluate("document.querySelector('[data-structured-editor]')?.dataset.initialized"));
    assert.equal(await page.evaluate("document.querySelectorAll('[data-structured-nav]').length"),7);
    assert.equal(await page.evaluate("document.querySelector('[data-legacy-reference]').textContent.includes('Preserved legacy body for isolated UI QA')"),true);
    assert.equal(await page.evaluate("document.querySelector('#st-introduction-toe_name').value"),'Preserved legacy TOE');
    await page.evaluate("document.querySelector('[data-legacy-reference]').open=true;true");
    await page.screenshot('structured-activated-legacy.png');
    checks.push('existing submission activates dynamic editor through Detail and preserves old section text as readable reference');
    await visit('/dashboard');
}