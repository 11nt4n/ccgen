import fs from 'node:fs/promises';
import path from 'node:path';
import assert from 'node:assert/strict';
export async function reviewFolderUpload(page,checks,origin){
 const root=process.env.CCGEN_PROJECT_ROOT,fixture=path.join(root,'.runtime/reports/source-folder-qa');
 for(const dir of ['src','docs','vendor','var'])await fs.mkdir(path.join(fixture,dir),{recursive:true});
 for(const [name,text] of Object.entries({'README.md':'Folder QA product source.','src/app.php':'<?php function product_name(){return "Folder QA";}','docs/guide-é.md':'Product documentation.','.env':'SECRET=must-not-upload','vendor/third.php':'<?php echo "excluded";','var/customer.json':'{"private":true}'}))await fs.writeFile(path.join(fixture,name),text);
 const wait=async(fn)=>{for(let i=0;i<180;i++){if(await fn())return;await new Promise(r=>setTimeout(r,300));}throw new Error('Folder browser QA timeout');};
 await page.command('Page.navigate',{url:origin+'/projects/create'});
 await wait(()=>page.evaluate("document.readyState==='complete'&&Boolean(document.querySelector('#name'))"));
 const id=await page.evaluate("(async()=>{document.querySelector('#name').value='Folder upload QA';document.querySelector('#toe_name').value='Folder TOE';const s=document.querySelector('#eal_package_id');s.value=[...s.options].find(o=>o.textContent.startsWith('EAL1 ')).value;const r=await fetch(document.querySelector('[data-project-wizard]').action,{method:'POST',body:new FormData(document.querySelector('[data-project-wizard]'))});if(!r.ok)throw new Error('Project '+r.status);return new URL(r.url).pathname.match(/\\d+/)[0];})()");
 await page.command('Page.navigate',{url:origin+'/projects/'+id+'/assurance'});
 await wait(()=>page.evaluate("Boolean(document.querySelector('[data-st-ai]')?.dataset.initialized)"));
 await page.evaluate("document.querySelector('[data-ai-open]').click();true");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-health]').textContent.length>0"));
 await page.evaluate("(()=>{window.qaBatchRequests=[];window.qaFailBatch=true;const original=window.fetch;window.fetch=async(url,options)=>{if(String(url).endsWith('/batches')&&options?.method==='POST'){window.qaBatchRequests.push(JSON.parse(options.body));const failed=window.qaFailBatch;window.qaFailBatch=false;return new Response(JSON.stringify(failed?{message:'QA model unavailable'}:{batch_id:null}),{status:failed?503:201,headers:{'Content-Type':'application/json'}});}return original(url,options);};const t=document.querySelector('[data-ai-input-type]');t.value='folder';t.dispatchEvent(new Event('change'));return true;})()");
 const doc=await page.command('DOM.getDocument');
 const input=await page.command('DOM.querySelector',{nodeId:doc.root.nodeId,selector:'[data-ai-folder-input]'});
 await page.command('DOM.setFileInputFiles',{nodeId:input.nodeId,files:[fixture]});
 await wait(()=>page.evaluate("!document.querySelector('[data-ai-send]').disabled"));
 assert.equal(await page.evaluate("document.querySelector('[data-ai-folder-input]').files.length"),6);
 assert.match(await page.evaluate("document.querySelector('[data-ai-source-summary]').textContent"),/3 file siap.*3 dilewati/s);
 await page.evaluate("document.querySelector('[data-ai-upload]').requestSubmit();true");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-documents]').textContent.includes('source-folder-qa.zip')"));
 const state=await page.evaluate("(async()=>{const r=await fetch('/projects/"+id+"/assistant/panel',{headers:{Accept:'application/json'}});return r.json();})()");
 const source=state.documents.find(d=>d.name==='source-folder-qa.zip');assert(source);const report=typeof source.analysis_report==='string'?JSON.parse(source.analysis_report):source.analysis_report;
 assert.equal(report.executed,false);assert.equal(report.indexed_files.length,3);
 assert.deepEqual(report.indexed_files.map(f=>f.path).sort(),['source-folder-qa/README.md','source-folder-qa/src/app.php','source-folder-qa/docs/guide-é.md'].sort());
 await wait(()=>page.evaluate("document.querySelector('[data-ai-send]').textContent==='Coba isi kolom kosong'&&!document.querySelector('[data-ai-send]').disabled"));
 assert.equal((await page.evaluate("window.qaBatchRequests"))[0].scope,'all');
 await page.evaluate("document.querySelector('[data-ai-upload]').requestSubmit();true");
 await wait(()=>page.evaluate("document.querySelector('[data-ai-message]').textContent.includes('AI sedang membantu')"));
 const retryState=await page.evaluate("(async()=>{return (await fetch('/projects/"+id+"/assistant/panel',{headers:{Accept:'application/json'}})).json();})()");
 assert.equal(retryState.documents.length,1,'Retry must not duplicate source');
 assert.equal(await page.evaluate("document.querySelector('[data-ai-execute-start]').disabled"),true);
 assert.equal(await page.evaluate("document.querySelector('[data-ai-folder-input]').files.length"),0);
 // Exercise the same Kirim control with TXT and ZIP, while mocking only inference enqueue.
 const {folderZip,inspectFolder}=await import('../../resources/js/source-folder.js');
 const sourceFile=new File(['<?php echo "ZIP QA";'],'app.php');Object.defineProperty(sourceFile,'webkitRelativePath',{value:'zip-qa/app.php'});
 const zip=await folderZip(inspectFolder([sourceFile]));
 for(const [name,content] of [['prd-qa.txt',Buffer.from('The product is Folder QA. Version 1.0. It manages documents.')],['zip-qa.zip',Buffer.from(await zip.arrayBuffer())]]){
  await page.evaluate("(()=>{const t=new DataTransfer();t.items.add(new File([Uint8Array.from(atob("+JSON.stringify(content.toString('base64'))+"),c=>c.charCodeAt(0))],"+JSON.stringify(name)+"));const input=document.querySelector('[data-ai-file-input]');input.files=t.files;input.dispatchEvent(new Event('change'));document.querySelector('[data-ai-upload]').requestSubmit();return true;})()");
  await wait(()=>page.evaluate("document.querySelector('[data-ai-documents]').textContent.includes("+JSON.stringify(name)+")&&document.querySelector('[data-ai-send]').textContent==='Kirim'"));
 }
 const requests=await page.evaluate('window.qaBatchRequests');assert.equal(requests.length,4);assert(requests.every(r=>r.scope==='all'));
 checks.push('One unified form uploads a real folder, ZIP and TXT; Kirim requests all empty fields; failed enqueue retries without duplicate upload (inference enqueue mocked)');
 await page.screenshot('folder-upload.png');
 await fs.writeFile(path.join(root,'.runtime/reports/folder-upload-qa.json'),JSON.stringify({passed:true,project_id:id,report,completed_at:new Date().toISOString()},null,2));
 await page.command('Page.navigate',{url:origin+'/dashboard'});
 await wait(()=>page.evaluate("location.pathname==='/dashboard'&&Boolean(document.querySelector('form[action$=\"/logout\"]'))"));
}