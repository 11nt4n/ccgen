import {inspectFolder,folderZip} from './source-folder.js';
function initializeAiPanel(){
 const root=document.querySelector('[data-st-ai]');if(!root||root.dataset.initialized)return;root.dataset.initialized='true';
 const panel=root.querySelector('#st-ai-panel'),open=root.querySelector('[data-ai-open]'),base=root.dataset.base;
 const el=name=>root.querySelector('[data-ai-'+name+']'),editor=document.querySelector('[data-structured-editor]');
 let data=null,batch=null,busy=false,polling=false,timer,selected=new Set(),signature='';
 const message=text=>el('message').textContent=text;
 const api=async(path,options={})=>{
  const headers={'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,...options.headers};
  const response=await fetch(base+path,{credentials:'same-origin',...options,headers});
  const result=response.status===204?null:await response.json().catch(()=>null);
  if(!response.ok)throw new Error(Object.values(result?.errors||{}).flat().join(' ')||result?.message||'Permintaan gagal. Simpan isian dan periksa koneksi / sesi login.');
  return result;
 };
 const post=(path,payload)=>api(path,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
 const node=(tag,text,cls)=>{const n=document.createElement(tag);n.textContent=text;if(cls)n.className=cls;return n;};
 const render=()=>{
  el('documents').replaceChildren(...data.documents.map(d=>{
   const li=node('li',''),a=node('a',d.name);a.href=base+'/sources/'+d.id;a.className='ui-link';li.append(a,node('span',' · '+d.chunk_count+' potongan'));
   if(d.extraction_notice)li.append(node('p',d.extraction_notice,'ui-muted text-xs'));
   return li;
  }));
  el('sandbox-health').textContent=data.sandbox.message;
  const sourceSelect=el('execute-document'),oldSource=sourceSelect.value;
  sourceSelect.replaceChildren(...data.documents.filter(d=>d.source_type==='source_code').map(d=>{const o=node('option',d.name);o.value=d.id;return o;}));
  if([...sourceSelect.options].some(o=>o.value===oldSource))sourceSelect.value=oldSource;
  el('execute-start').disabled=busy||!data.sandbox.ready||!sourceSelect.options.length||data.executions.some(r=>['queued','running'].includes(r.status));
  el('execution-results').replaceChildren(...data.executions.map(r=>{const li=node('li','#'+r.id+' · '+r.runtime+' · '+r.status+(r.exit_code!==null?' · exit '+r.exit_code:'')+(r.error?' · '+r.error:''));if(r.evidence_document_id){const a=node('a',' Lihat log eksekusi');a.href=base+'/sources/'+r.evidence_document_id;a.className='ui-link';li.append(a);}return li;}));
  el('health').textContent=data.health.message;
  updateSend();
  el('progress').textContent=data.batch?data.batch.status+' · '+data.batch.processed+'/'+data.batch.total+' kolom':'Belum ada bantuan AI';
  el('cancel').hidden=!data.batch||!['queued','processing'].includes(data.batch.status);
  const history=el('history'),old=history.value;history.replaceChildren(node('option','Terbaru'));history.firstChild.value='';
  for(const b of data.batches){const opt=node('option','#'+b.id+' · '+b.status);opt.value=b.id;history.append(opt);}history.value=old;
  const next=JSON.stringify(data.items);
  if(signature!==next){signature=next;el('results').replaceChildren();
   for(const item of data.items){
    const card=node('article','','st-ai-result'),label=node('label',''),check=document.createElement('input');check.type='checkbox';check.disabled=!item.can_apply;check.checked=item.can_apply&&selected.has(item.id);
    check.addEventListener('change',()=>check.checked?selected.add(item.id):selected.delete(item.id));label.append(check,document.createTextNode(' '+item.label));card.append(label,node('small',item.section_title+' · '+(item.applied?'Sudah diterapkan':item.status)));
    if(item.result){card.append(node('pre',typeof item.result.value==='string'?item.result.value:JSON.stringify(item.result.value,null,2)),node('p',item.result.explanation||''));
     for(const c of item.result.citations||[])card.append(node('blockquote',(c.document_name||c.document||'Sumber')+' · '+(c.locator||'')+'\n“'+c.quote+'”'));
     for(const q of item.result.missing_questions||[])card.append(node('p','Perlu dilengkapi: '+q,'ui-muted'));
     if(!item.can_apply&&!item.applied)card.append(node('p','Tidak dapat diterapkan: bukti belum cukup atau kolom / sumber sudah berubah. Isian manual dipertahankan.','ui-muted'));
    }
    if(item.error)card.append(node('p',item.error));el('results').append(card);
   }
  }
  if(data.batch?.error)message(data.batch.error);
 };
 const refresh=async()=>{data=await api('/panel'+(batch?'?batch='+batch:''));render();};
 const task=async action=>{if(busy)return;busy=true;try{message('Memproses…');await action();if(el('message').textContent==='Memproses…')message('');}catch(e){message(e.message);}finally{busy=false;if(data)render();}};
 const close=()=>{panel.hidden=true;open.setAttribute('aria-expanded','false');clearTimeout(timer);open.focus();};
 const poll=async()=>{if(panel.hidden||!root.isConnected||polling)return;polling=true;try{if(!busy&&!document.hidden)await refresh();}catch(e){message(e.message);}finally{polling=false;}if(!panel.hidden&&root.isConnected)timer=setTimeout(poll,(data?.batches.some(b=>['queued','processing'].includes(b.status))||data?.executions.some(r=>['queued','running'].includes(r.status)))?6000:30000);};
 open.addEventListener('click',()=>{if(!panel.hidden){close();return;}panel.hidden=false;open.setAttribute('aria-expanded','true');el('close').focus();poll();});
 el('execute-start').addEventListener('click',()=>task(async()=>{
  if(!el('execute-confirm').checked)throw new Error('Konfirmasikan kewenangan dan cakupan source dahulu.');
  const command=JSON.parse(el('execute-command').value);
  await post('/execute',{document_id:Number(el('execute-document').value),runtime:el('execute-runtime').value,command,confirm:true});
  await refresh();message('Eksekusi masuk antrean sandbox. Setelah selesai, log menjadi sumber tambahan untuk bantuan AI.');
 }));
 el('close').addEventListener('click',close);root.addEventListener('keydown',e=>{if(e.key==='Escape')close();});
 const uploadForm=el('upload'),inputType=el('input-type'),fileInput=el('file-input'),folderInput=el('folder-input'),summary=el('source-summary'),send=el('send');
 let folderSelection=null,uploaded=false,selectionError=false;
 const activeBatch=()=>data?.batches.some(b=>['queued','processing'].includes(b.status));
 function updateSend(){send.disabled=busy||selectionError||activeBatch()||(!uploaded&&!(inputType.value==='folder'?folderSelection:fileInput.files.length));send.textContent=busy?'Memproses…':uploaded?'Coba isi kolom kosong':'Kirim';}
 const resetSelection=()=>{uploaded=false;folderSelection=null;selectionError=false;summary.replaceChildren();};
 inputType.addEventListener('change',()=>{
  resetSelection();uploadForm.querySelectorAll('input[type=file]').forEach(i=>{i.value='';});
  const folder=inputType.value==='folder';el('file-label').hidden=folder;el('folder-label').hidden=!folder;
  fileInput.disabled=folder;fileInput.required=!folder;folderInput.disabled=!folder;folderInput.required=folder;updateSend();
 });
 fileInput.addEventListener('change',()=>{resetSelection();const f=fileInput.files[0];if(f){selectionError=f.size>20480*1024;summary.append(node('p',selectionError?'File melebihi 20 MB.':f.name+' · '+f.size.toLocaleString('id-ID')+' byte'));}updateSend();});
 folderInput.addEventListener('change',()=>{
  resetSelection();
  try{
   folderSelection=inspectFolder([...folderInput.files]);
   summary.append(node('p',folderSelection.included.length+' file siap · '+folderSelection.bytes.toLocaleString('id-ID')+' byte · '+folderSelection.skipped.length+' dilewati.'));
   if(folderSelection.skipped.length){const details=node('details',''),heading=node('summary','Lihat file yang dilewati'),list=node('ul','');for(const f of folderSelection.skipped.slice(0,100))list.append(node('li',f.path+' — '+f.reason));if(folderSelection.skipped.length>100)list.append(node('li','Dan '+(folderSelection.skipped.length-100)+' file lain.'));details.append(heading,list);summary.append(details);}
  }catch(e){selectionError=true;summary.append(node('p',e.message));}
  updateSend();
 });
 uploadForm.addEventListener('submit',e=>{
  e.preventDefault();if(send.disabled)return;
  task(async()=>{
   updateSend();inputType.disabled=true;fileInput.disabled=true;folderInput.disabled=true;
   try{
    await editor?.stEditor?.flush();
    if(!uploaded){
     const source=inputType.value==='folder'?await folderZip(folderSelection,(done,total)=>message('Menyiapkan folder: '+done+'/'+total+' file…')):fileInput.files[0];
     if(!source)throw new Error('Pilih folder, ZIP, atau dokumen terlebih dahulu.');
     const body=new FormData();body.append('file',source);body.append('kind','product');
     message('Mengunggah dan mengindeks sumber…');await api('/sources',{method:'POST',body});uploaded=true;
     summary.replaceChildren(node('p','Sumber sudah diindeks. Menyiapkan bantuan untuk semua kolom kosong.'));
    }
    message('Memulai bantuan AI untuk semua kolom kosong…');
    const result=await post('/batches',{scope:'all'});batch=result.batch_id;selected.clear();
    uploadForm.reset();resetSelection();el('file-label').hidden=false;el('folder-label').hidden=true;
    await refresh();message('AI sedang membantu semua kolom kosong. Tinjau usulan sebelum diterapkan; informasi tanpa bukti tetap perlu dilengkapi.');
   }catch(error){
    if(uploaded)summary.replaceChildren(node('p','Sumber tersimpan. Klik Coba isi kolom kosong untuk melanjutkan tanpa unggah ulang.'));
    throw error;
   }finally{inputType.disabled=false;fileInput.disabled=inputType.value==='folder';fileInput.required=inputType.value!=='folder';folderInput.disabled=inputType.value!=='folder';folderInput.required=inputType.value==='folder';}
  }).finally(updateSend);
 });
 el('refresh').addEventListener('click',()=>task(refresh));
 el('history').addEventListener('change',()=>{batch=el('history').value||null;selected.clear();signature='';task(refresh);});
 el('cancel').addEventListener('click',()=>task(async()=>{await post('/batches/'+data.batch.id+'/cancel',{});await refresh();message('Antrean dihentikan. Kelompok yang sedang diproses dapat menyelesaikan hasilnya.');}));
 el('apply').addEventListener('click',()=>task(async()=>{
  if(!el('confirm').checked)throw new Error('Periksa usulan dan centang konfirmasi terlebih dahulu.');
  const ids=data.items.filter(i=>i.can_apply&&selected.has(i.id)).map(i=>i.id);if(!ids.length)throw new Error('Pilih usulan yang ingin diterapkan.');
  const stEditor=editor?.stEditor;
  await stEditor?.flush();if(editor)editor.inert=true;
  try{await refresh();const result=await post('/batches/'+data.batch.id+'/apply',{confirm_review:true,suggestions:ids,revisions:data.revisions});stEditor?.acceptState(result.state);selected.clear();el('confirm').checked=false;await refresh();message('Usulan diterapkan. Silakan lengkapi atau perbaiki isian langsung pada editor.');}finally{if(editor)editor.inert=false;}
 }));
 if(new URLSearchParams(location.search).get('ai')==='open')open.click();
}
document.addEventListener('DOMContentLoaded',initializeAiPanel);
document.addEventListener('livewire:navigated',initializeAiPanel);
