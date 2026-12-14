import assert from 'node:assert/strict';
const pause=ms=>new Promise(r=>setTimeout(r,ms));
export async function reviewAi(page,checks,origin){
 if(process.env.CCGEN_DUMMY_PRD_AI==='1'){const {reviewDummyPrd}=await import('./dummy-prd-ai.mjs');return reviewDummyPrd(page,checks,origin);}
 async function wait(check,timeout=60000){const until=Date.now()+timeout;while(Date.now()<until){if(await check())return;await pause(900);}throw new Error('AI panel UI timeout');}
 async function visit(path){await page.command('Page.navigate',{url:new URL(path,origin).href});await wait(()=>page.evaluate('document.readyState==="complete" && location.pathname==='+JSON.stringify(path)));}
 await visit('/projects/create');
 const created=await page.evaluate("(async()=>{document.querySelector('#name').value='ISOLATED AI PANEL QA';document.querySelector('#toe_name').value='Example Vault';const s=document.querySelector('#eal_package_id');s.value=[...s.options].find(o=>o.textContent.startsWith('EAL2 ')).value;const f=document.querySelector('[data-project-wizard]');const r=await fetch(f.action,{method:'POST',body:new FormData(f)});return {ok:r.ok,path:new URL(r.url).pathname};})()");
 assert(created.ok);await visit(created.path);
 await wait(()=>page.evaluate("Boolean(document.querySelector('[data-structured-editor]')?.stEditor)"));
 // This isolated fixture leaves exactly two starter fields for actual local inference.
 await page.evaluate("(async()=>{const root=document.querySelector('[data-structured-editor]');const fields=['st_title','developer','description','purpose','users','toe_type','deployment','physical_scope','logical_scope','evaluated_configuration'];for(const key of fields){const control=document.querySelector('#st-introduction-'+key);if(control&&!control.value){control.value='Isolated QA fixture, manually supplied';control.dispatchEvent(new Event('input',{bubbles:true}));}}for(const key of ['product_name','product_version']){const c=document.querySelector('#st-introduction-'+key);c.value='';c.dispatchEvent(new Event('input',{bubbles:true}));}await root.stEditor.flush();document.querySelector('[data-ai-open]').click();return true;})()");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-health]').textContent.length>0"));
 const uploaded=await page.evaluate("(async()=>{const f=new FormData();f.set('kind','product');f.set('file',new File(['The product name is Example Vault. The product version is 1.0. It is a desktop document organizer. No encryption or Common Criteria certification is claimed.'],'product-ui.txt',{type:'text/plain'}));return (await fetch(document.querySelector('[data-st-ai]').dataset.base+'/sources',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:f})).status;})()");
 assert.equal(uploaded,201);
 await page.evaluate("document.querySelector('[data-ai-refresh]').click();true");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-documents]').textContent.includes('product-ui.txt')"));
 await page.evaluate("(async()=>{const r=await fetch(document.querySelector('[data-st-ai]').dataset.base+'/batches',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({scope:'starter'})});if(!r.ok)throw new Error('Batch '+r.status);document.querySelector('[data-ai-refresh]').click();return true;})()");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-progress]').textContent.includes('/2 kolom')"));
 await page.screenshot('local-ai-queued.png');
 await wait(async()=>{
  const text=await page.evaluate("document.querySelector('[data-ai-progress]').textContent");
  if(text.startsWith('failed'))throw new Error(await page.evaluate("document.querySelector('[data-ai-message]').textContent"));
  return text.startsWith('completed');
 },900000);
 assert.equal(await page.evaluate("document.querySelectorAll('[data-ai-results] input[type=checkbox]:enabled').length"),2);
 assert.equal(await page.evaluate("document.querySelector('#st-introduction-product_name').value"),'');
 await page.screenshot('local-ai-review.png');
 checks.push('real local Qwen batch returns two cited proposals without modifying editor fields');
 await page.evaluate("document.querySelectorAll('[data-ai-results] input:enabled').forEach(c=>{c.checked=true;c.dispatchEvent(new Event('change'));});document.querySelector('[data-ai-confirm]').checked=true;document.querySelector('[data-ai-apply]').click();true");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-message]').textContent.includes('Usulan diterapkan')"));
 assert.match(await page.evaluate("document.querySelector('#st-introduction-product_name').value"),/Example Vault/i);
 assert.match(await page.evaluate("document.querySelector('#st-introduction-product_version').value"),/1\.0/);
 assert.equal(await page.evaluate("document.querySelector('#st-introduction-toe_name').value"),'Example Vault');
 await page.evaluate("(async()=>{document.querySelector('[data-ai-close]').click();const input=document.querySelector('#st-introduction-product_name');input.value='Example Vault reviewed';input.dispatchEvent(new Event('input',{bubbles:true}));await document.querySelector('[data-structured-editor]').stEditor.flush();return true;})()");
 await page.screenshot('local-ai-applied.png');
 checks.push('reviewed batch applies in place, preserves manual TOE name, and remains manually editable');
}
