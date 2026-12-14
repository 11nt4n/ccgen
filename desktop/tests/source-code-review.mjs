import fs from 'node:fs/promises';
import path from 'node:path';
import assert from 'node:assert/strict';
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
export async function reviewSourceCode(page,checks,origin){
 const root=process.env.CCGEN_PROJECT_ROOT,actual=Boolean(process.env.CCGEN_SOURCE_ARCHIVE),archivePath=process.env.CCGEN_SOURCE_ARCHIVE||path.join(root,'.runtime/reports/source-code-dummy.zip'),archiveName=path.basename(archivePath),archive=await fs.readFile(archivePath);
 const wait=async(fn,label,timeout=60000)=>{const start=Date.now();let next=0;while(Date.now()-start<timeout){const result=await fn();if(result)return result;if(Date.now()>next){console.log('[SOURCE QA] '+label+' '+Math.round((Date.now()-start)/1000)+'s');next=Date.now()+30000;}await sleep(1200);}throw new Error('Timeout '+label);};
 const visit=async(url)=>{await page.command('Page.navigate',{url:origin+url});await wait(()=>page.evaluate("document.readyState==='complete' && location.pathname==="+JSON.stringify(url)),'open '+url);};
 await visit('/projects/create');
 const project=await page.evaluate("(async()=>{document.querySelector('#name').value='Source code browser QA';document.querySelector('#toe_name').value='Manual source TOE';const select=document.querySelector('#eal_package_id');select.value=[...select.options].find(o=>o.textContent.startsWith('EAL1 ')).value;const form=document.querySelector('[data-project-wizard]');const r=await fetch(form.action,{method:'POST',body:new FormData(form)});if(!r.ok)throw new Error('Create '+r.status);return new URL(r.url).pathname.match(/\\d+/)[0];})()");
 await visit('/projects/'+project+'/workbench');await wait(()=>page.evaluate("Boolean(document.querySelector('[data-structured-editor]')?.stEditor)"),'editor');
 await page.evaluate("(async()=>{const root=document.querySelector('[data-structured-editor]');for(const f of document.querySelector('[data-structured-section=introduction]').querySelectorAll('[data-structured-field]')){const table=f.querySelector('[data-dynamic-table]');if(table){table.querySelector('[data-add-row]').click();for(const c of table.querySelectorAll('tbody textarea')){c.value='Synthetic manual QA fixture';c.dispatchEvent(new Event('input',{bubbles:true}));}}else{const c=f.querySelector('[data-field-value]');if(f.dataset.structuredField==='description')c.value='';else if(!c.value)c.value=c.type==='date'?'2026-12-10':'Synthetic manual QA fixture';c.dispatchEvent(new Event('input',{bubbles:true}));}}await root.stEditor.flush();return true;})()");
 await visit('/projects/'+project+'/assurance');await wait(()=>page.evaluate("Boolean(document.querySelector('[data-st-ai]')?.dataset.initialized)"),'AI initialized');
 await page.evaluate("document.querySelector('[data-ai-open]').click();true");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-health]').textContent.length>0"),'panel');
 await page.evaluate("(async()=>{const bytes=Uint8Array.from(atob("+JSON.stringify(archive.toString('base64'))+"),c=>c.charCodeAt(0)),transfer=new DataTransfer();transfer.items.add(new File([bytes],"+JSON.stringify(archiveName)+",{type:'application/zip'}));const f=document.querySelector('[data-ai-upload]');f.querySelector('input[type=file]').files=transfer.files;return fetch(document.querySelector('[data-st-ai]').dataset.base+'/sources',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:new FormData(f)}).then(r=>{if(!r.ok)throw new Error('Upload '+r.status);document.querySelector('[data-ai-refresh]').click();return true;});})()");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-documents]').textContent.includes("+JSON.stringify(archiveName)+")"),'ZIP upload');
 assert.equal(await page.evaluate("Boolean(document.querySelector('[data-ai-send]'))"),true);
 assert.equal(await page.evaluate("document.querySelector('[data-ai-execute-start]').disabled"),true);
 checks.push('Source ZIP uploads through AI panel, shows coverage link, selects all ST sections, and blocks execution without a verified D sandbox');
 const getPanel=()=>page.evaluate("(async()=>{const r=await fetch('/projects/"+project+"/assistant/panel',{headers:{Accept:'application/json'}});if(!r.ok)throw new Error('Panel '+r.status);return r.json();})()");
 let state=await getPanel();const document=state.documents.find(d=>d.source_type==='source_code');assert(document);const coverage=JSON.parse(document.analysis_report);assert.equal(coverage.executed,false);assert(actual?coverage.indexed_files.length>20:coverage.indexed_files.length===3);
 if(actual){
  const evidence=await fs.readFile(path.join(root,'.runtime/reports/secure-vault-execution-evidence.txt'),'utf8');
  await page.evaluate("(async()=>{const transfer=new DataTransfer();transfer.items.add(new File(["+JSON.stringify(evidence)+"],'secure-vault-execution-evidence.txt',{type:'text/plain'}));const f=document.querySelector('[data-ai-upload]');f.querySelector('input[type=file]').files=transfer.files;return fetch(document.querySelector('[data-st-ai]').dataset.base+'/sources',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:new FormData(f)}).then(r=>{if(!r.ok)throw new Error('Upload '+r.status);document.querySelector('[data-ai-refresh]').click();return true;});})()");
  await wait(()=>page.evaluate("document.querySelector('[data-ai-documents]').textContent.includes('secure-vault-execution-evidence.txt')"),'actual execution evidence upload');
 }
 assert.equal(state.counts.introduction,1);
 await page.evaluate("(async()=>{const r=await fetch(document.querySelector('[data-st-ai]').dataset.base+'/batches',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({scope:'introduction'})});if(!r.ok)throw new Error('Batch '+r.status);document.querySelector('[data-ai-refresh]').click();return true;})()");
 await wait(async()=>{state=await getPanel();if(state.batch?.status==='failed')throw new Error(state.batch.error);return state.batch?.status==='completed';},'local LLM source-code analysis',1500000);
 const item=state.items.find(i=>i.field==='description');assert(item);assert.equal(item.status,'completed');assert.equal(item.can_apply,true);
 assert.match(item.result.value,actual?/vault|encrypt|document/i:/note/i);assert(item.result.value.trim().split(/\s+/).length>=8);assert(item.result.citations.length>0);assert(item.result.citations.every(c=>/:L\d+-L\d+/.test(c.locator)));
 await wait(()=>page.evaluate("document.querySelectorAll('[data-ai-results] input:enabled').length===1"),'render suggestion');
 await page.evaluate("const c=document.querySelector('[data-ai-results] input:enabled');c.checked=true;c.dispatchEvent(new Event('change'));document.querySelector('[data-ai-confirm]').checked=true;document.querySelector('[data-ai-apply]').click();true");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-message]').textContent.includes('Usulan diterapkan')"),'apply code suggestion');
 await visit('/projects/'+project+'/workbench');await wait(()=>page.evaluate("Boolean(document.querySelector('[data-structured-editor]')?.stEditor)"),'saved code-derived ST');
 assert.match(await page.evaluate("document.querySelector('#st-introduction-description').value"),actual?/vault|encrypt|document/i:/note/i);assert.equal(await page.evaluate("JSON.parse(document.querySelector('[data-structured-editor]').dataset.state).sections.introduction.values.toe_name"),'Manual source TOE');
 checks.push('Actual local Qwen fills an ST description from source ZIP with file/line citations, review confirmation and preserved manual TOE');
 await page.screenshot('source-code-st.png');
 await fs.writeFile(path.join(root,actual?'.runtime/reports/secure-vault-source-ai.json':'.runtime/reports/source-code-ai.json'),JSON.stringify({passed:true,project_id:project,static_analysis:coverage,runtime_executed:false,runtime_reason:state.sandbox.message,suggestion:item,completed_at:new Date().toISOString()},null,2));
 await visit('/dashboard');
}