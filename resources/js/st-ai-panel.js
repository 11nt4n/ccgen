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
  el('documents').replaceChildren(...data.documents.map(d=>node('li',d.name+' · '+d.chunk_count+' potongan'+(d.extraction_notice?' · '+d.extraction_notice:''))));
  el('health').textContent=data.health.message;
  const scope=el('scope'),previous=scope.value;scope.replaceChildren();
  for(const [key,label] of Object.entries({starter:'Isian awal produk',all:'Semua bagian',...data.scopes})){const opt=node('option',label+' ('+(data.counts[key]||0)+' kosong)');opt.value=key;scope.append(opt);}scope.value=previous;
  el('start').disabled=busy||!data.health.ready||data.batches.some(b=>['queued','processing'].includes(b.status));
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
 const poll=async()=>{if(panel.hidden||!root.isConnected||polling)return;polling=true;try{if(!busy&&!document.hidden)await refresh();}catch(e){message(e.message);}finally{polling=false;}if(!panel.hidden&&root.isConnected)timer=setTimeout(poll,data?.batches.some(b=>['queued','processing'].includes(b.status))?6000:30000);};
 open.addEventListener('click',()=>{if(!panel.hidden){close();return;}panel.hidden=false;open.setAttribute('aria-expanded','true');el('close').focus();poll();});
 el('close').addEventListener('click',close);root.addEventListener('keydown',e=>{if(e.key==='Escape')close();});
 el('upload').addEventListener('submit',e=>{e.preventDefault();task(async()=>{await api('/sources',{method:'POST',body:new FormData(e.target)});e.target.reset();await refresh();message('Dokumen siap. Pilih bagian lalu mulai bantuan AI.');});});
 el('start').addEventListener('click',()=>task(async()=>{await editor?.stEditor?.flush();const result=await post('/batches',{scope:el('scope').value});batch=result.batch_id;selected.clear();await refresh();message('AI sedang membaca sumber. Isian Anda tidak berubah sebelum usulan diterapkan.');}));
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
