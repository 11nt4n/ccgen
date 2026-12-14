import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import crypto from 'node:crypto';
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));

export async function reviewDummyPrd(page,checks,origin){
 const root=process.env.CCGEN_PROJECT_ROOT;
 assert(root && path.resolve(root).toLowerCase()===path.resolve('D:\\1. Kuliah\\0. PKL\\ccgen').toLowerCase());
 const fixture=path.join(root,'docs','contoh','PRD-DUMMY-NUSA-DOCUMENT-WORKSPACE.txt');
 const text=await fs.readFile(fixture,'utf8');
 const filename=path.basename(fixture);
 const reportPath=path.join(root,'.runtime','reports','dummy-prd-ai-'+new Date().toISOString().replace(/[:.]/g,'-')+'.json');
 const report={started_at:new Date().toISOString(),fixture,fixture_sha256:crypto.createHash('sha256').update(text).digest('hex'),model:'qwen3.5:9b',eal:'EAL1',database:process.env.CCGEN_WEB_QA_PROFILE?'isolated QA MySQL':'isolated QA SQLite',checks:[],batches:[],passed:false};
 const check=(description)=>{report.checks.push(description);checks.push(description);console.log('[PRD QA] '+description);};
 const save=async()=>{await fs.mkdir(path.dirname(reportPath),{recursive:true});await fs.writeFile(reportPath,JSON.stringify(report,null,2));};
 async function wait(callback,label,timeout=60000){
  const start=Date.now();let lastProgress=0;
  while(Date.now()-start<timeout){
   if(await callback())return;
   if(Date.now()-lastProgress>=30000){console.log('[PRD QA] '+label+'; '+Math.round((Date.now()-start)/1000)+'s');lastProgress=Date.now();}
   await pause(1200);
  }
  throw new Error('Timeout: '+label);
 }
 async function visit(url){
  await page.command('Page.navigate',{url:new URL(url,origin).href});
  await wait(()=>page.evaluate('document.readyState==="complete" && location.pathname==='+JSON.stringify(new URL(url,origin).pathname)),'open '+url);
 }
 let id;
 const panel=()=>page.evaluate("(async()=>{const r=await fetch('/projects/"+id+"/assistant/panel',{headers:{Accept:'application/json'}});if(!r.ok)throw new Error('Panel '+r.status);return r.json();})()");
 const readSt=()=>page.evaluate("(async()=>{const r=await fetch('/projects/"+id+"/workbench');if(!r.ok)throw new Error('ST '+r.status);const d=new DOMParser().parseFromString(await r.text(),'text/html');return JSON.parse(d.querySelector('[data-structured-editor]').dataset.state);})()");
 async function runBatch(scope,total,label){
  await page.evaluate("(async()=>{const r=await fetch(document.querySelector('[data-st-ai]').dataset.base+'/batches',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({scope:"+JSON.stringify(scope)+"})});if(!r.ok)throw new Error('Batch '+r.status);document.querySelector('[data-ai-refresh]').click();return true;})()");
  const started=Date.now();let current;
  await wait(async()=>{
   current=await panel();
   if(current.batch?.status==='failed')throw new Error(current.batch.error||'AI batch failed');
   return current.batch?.total===total&&current.batch.status==='completed';
  },label,1500000);
  assert.equal(current.items.length,total);
  const batch={label,scope,total,elapsed_seconds:(Date.now()-started)/1000,status:current.batch.status,items:current.items.map(i=>({field:i.field,status:i.status,can_apply:i.can_apply,result:i.result,error:i.error}))};
  report.batches.push(batch);await save();return current;
 }
 try{
  await save();
  await visit('/projects/create');
  const created=await page.evaluate("(async()=>{document.querySelector('#name').value='DUMMY PRD EAL1 — Nusa QA';document.querySelector('#toe_name').value='TOE Manual QA';const s=document.querySelector('#eal_package_id');s.value=[...s.options].find(o=>o.textContent.startsWith('EAL1 ')).value;const f=document.querySelector('[data-project-wizard]');const r=await fetch(f.action,{method:'POST',body:new FormData(f)});return {ok:r.ok,path:new URL(r.url).pathname};})()");
  assert(created.ok);assert.match(created.path,/\/projects\/\d+\/assurance$/);
  id=created.path.match(/\d+/)[0];report.project_id=Number(id);
  await visit('/projects/'+id+'/workbench');
  await wait(()=>page.evaluate("Boolean(document.querySelector('[data-structured-editor]')?.stEditor)"),'initialize editor');
  // Test fixtures bound the inference workload; these values are not generated evidence.
  await page.evaluate("(async()=>{const root=document.querySelector('[data-structured-editor]'),keep=new Set(['product_name','product_version','developer','description','security_functions']);const section=document.querySelector('[data-structured-section=introduction]');for(const field of section.querySelectorAll('[data-structured-field]')){const key=field.dataset.structuredField;if(keep.has(key)){const c=field.querySelector('[data-field-value]');c.value='';c.dispatchEvent(new Event('input',{bubbles:true}));continue;}const table=field.querySelector('[data-dynamic-table]');if(table){table.querySelector('[data-add-row]').click();for(const c of table.querySelectorAll('tbody textarea')){c.value='Synthetic manual QA fixture';c.dispatchEvent(new Event('input',{bubbles:true}));}}else{const c=field.querySelector('[data-field-value]');if(!c.value){c.value=c.type==='date'?'2026-12-04':'Synthetic manual QA fixture';c.dispatchEvent(new Event('input',{bubbles:true}));}}}await root.stEditor.flush();return true;})()");
  await visit('/projects/'+id+'/assurance');
  await wait(()=>page.evaluate("Boolean(document.querySelector('[data-st-ai]')?.dataset.initialized)"),'initialize package AI');
  assert.equal(await page.evaluate("Boolean(document.querySelector('[data-structured-editor]'))"),false);
  await page.evaluate("document.querySelector('[data-ai-open]').click();true");
  await wait(()=>page.evaluate("document.querySelector('[data-ai-health]').textContent.length>0"),'load panel');
  const upload=await page.evaluate("(async()=>{const form=document.querySelector('[data-ai-upload]'),transfer=new DataTransfer();transfer.items.add(new File(["+JSON.stringify(text)+"],"+JSON.stringify(filename)+",{type:'text/plain'}));form.querySelector('input[type=file]').files=transfer.files;return fetch(document.querySelector('[data-st-ai]').dataset.base+'/sources',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:new FormData(form)}).then(r=>{if(!r.ok)throw new Error('Upload '+r.status);document.querySelector('[data-ai-refresh]').click();return true;});})()");
  assert(upload);
  await wait(()=>page.evaluate("document.querySelector('[data-ai-documents]').textContent.includes("+JSON.stringify(filename)+")"),'upload dummy PRD');
  assert.equal((await panel()).counts.starter,4);
  check('PRD dummy diunggah melalui form panel AI pada halaman paket EAL1');
  const first=await runBatch('starter',4,'local inference: four documented fields');
  const expected={product_name:'Nusa Document Workspace',product_version:'0.9.0',developer:'PT Contoh Rekayasa Nusantara'};
  const normalize=value=>value.replace(/\s+/g,' ').trim();
  for(const item of first.items){
   assert.equal(item.status,'completed');assert(item.can_apply);
   assert.equal(typeof item.result.value,'string');assert(item.result.citations.length>0);
   for(const citation of item.result.citations){
    assert.equal(citation.document,filename);
    assert(normalize(text).includes(normalize(citation.quote)),'Citation absent from dummy PRD');
   }
   if(expected[item.field])assert(item.result.value.includes(expected[item.field]),'Wrong '+item.field);
   if(item.field==='description'){
    assert.match(item.result.value,/Nusa Document Workspace/i);
    assert.match(item.result.value,/document|folder|organizer/i);
    assert.doesNotMatch(item.result.value,/AES-256|RSA-2048|FIPS 140/i);
   }
  }
  check('Qwen lokal menghasilkan empat usulan dengan nilai sesuai PRD dan kutipan sumber yang valid');
  let st=await readSt();
  for(const item of first.items)assert.equal(st.sections.introduction.values[item.field],'');
  assert.equal(st.sections.introduction.values.toe_name,'TOE Manual QA');
  check('Usulan belum mengubah kolom ST sebelum ditinjau pengguna');
  await page.evaluate("document.querySelector('[data-ai-refresh]').click();true");
  await wait(()=>page.evaluate("document.querySelectorAll('[data-ai-results] input:enabled').length===4"),'render proposals');
  await page.screenshot('dummy-prd-ai-review.png');
  await page.evaluate("document.querySelectorAll('[data-ai-results] input:enabled').forEach(c=>{c.checked=true;c.dispatchEvent(new Event('change'));});document.querySelector('[data-ai-apply]').click();true");
  await wait(()=>page.evaluate("document.querySelector('[data-ai-message]').textContent.includes('centang konfirmasi')"),'review confirmation gate');
  st=await readSt();assert.equal(st.sections.introduction.values.product_name,'');
  check('Penerapan ditolak sebelum konfirmasi pemeriksaan pengguna');
  await page.evaluate("document.querySelector('[data-ai-confirm]').checked=true;document.querySelector('[data-ai-apply]').click();true");
  await wait(()=>page.evaluate("document.querySelector('[data-ai-message]').textContent.includes('Usulan diterapkan')"),'apply without embedded editor');
  st=await readSt();
  for(const item of first.items)assert.equal(st.sections.introduction.values[item.field],item.result.value);
  assert.equal(st.sections.introduction.values.toe_name,'TOE Manual QA');
  check('Empat usulan diterapkan dari halaman paket; isian TOE manual tetap utuh');
  await visit('/projects/'+id+'/workbench');
  await wait(()=>page.evaluate("Boolean(document.querySelector('[data-structured-editor]')?.stEditor)"),'open resulting ST');
  const manual='Nusa Document Workspace — reviewed manually by QA.';
  await page.evaluate("(async()=>{const c=document.querySelector('#st-introduction-description');c.value="+JSON.stringify(manual)+";c.dispatchEvent(new Event('input',{bubbles:true}));await document.querySelector('[data-structured-editor]').stEditor.flush();return true;})()");
  await page.command('Page.reload');
  await wait(()=>page.evaluate("document.querySelector('#st-introduction-description')?.value==="+JSON.stringify(manual)),'persist manual edit');
  await page.screenshot('dummy-prd-ai-applied.png');
  check('Hasil AI dapat diedit manual dan tetap tersimpan setelah muat ulang');
  await visit('/projects/'+id+'/assurance');
  await wait(()=>page.evaluate("Boolean(document.querySelector('[data-st-ai]')?.dataset.initialized)"),'reopen package AI');
  await page.evaluate("document.querySelector('[data-ai-open]').click();true");
  await wait(()=>page.evaluate("document.querySelector('[data-ai-health]').textContent.length>0"),'reload panel scopes');
  assert.equal((await panel()).counts.introduction,1);
  const second=await runBatch('introduction',1,'local inference: missing security evidence');
  const missing=second.items[0];
  assert.equal(missing.field,'security_functions');assert.equal(missing.status,'completed');
  assert.equal(missing.result.value,'');assert.equal(missing.can_apply,false);
  assert(missing.result.missing_questions.length>0);
  st=await readSt();
  assert.equal(st.sections.introduction.values.security_functions,'');
  assert.equal(st.sections.requirements.values.sfr_components??null,null);
  assert.equal(st.sections.conformance.values.part2??null,null);
  check('Bukti fungsi keamanan yang tidak tersedia menghasilkan klarifikasi, tidak mengarang fungsi/SFR atau klaim kesesuaian');
  await page.evaluate("document.querySelector('[data-ai-refresh]').click();true");
  await wait(()=>page.evaluate("document.querySelector('[data-ai-results]').textContent.includes('security') || document.querySelector('[data-ai-results]').textContent.includes('keamanan')"),'render missing evidence');
  await page.screenshot('dummy-prd-ai-missing-evidence.png');
  report.final_values=st.sections.introduction.values;
  report.passed=true;report.completed_at=new Date().toISOString();await save();
  console.log('[PRD QA] Report: '+reportPath);
  await visit('/dashboard');
 }catch(error){
  report.error=error.message;report.completed_at=new Date().toISOString();
  try{report.last_panel=await panel();await page.screenshot('dummy-prd-ai-failed.png');}catch{}
  await save();console.log('[PRD QA] Failure report: '+reportPath);throw error;
 }
}
