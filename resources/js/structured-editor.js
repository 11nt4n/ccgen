function initializeStructuredEditor() {
    const root=document.querySelector('[data-structured-editor]');
    if(!root||root.dataset.initialized)return;
    root.dataset.initialized='true';
    let state=JSON.parse(root.dataset.state);
    const editable=root.dataset.canEdit==='yes';
    const sections=[...root.querySelectorAll('[data-structured-section]')];
    const keys=sections.map(s=>s.dataset.structuredSection);
    const dirty=new Set(), generations=new Map(), timers=new Map();
    let queue=Promise.resolve(), active=keys[0], zoom='page-width', previewTimer;
    const status=root.querySelector('[data-save-status]'), retry=root.querySelector('[data-retry]');
    const csrf=document.querySelector('meta[name="csrf-token"]').content;
    const request=async(url,values)=>{
        const response=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(values)});
        if(!response.ok){
            let message='Penyimpanan gagal. Isian belum tersimpan tetap berada di halaman ini.';
            if(response.status===409)message='Konflik revisi: draf berubah di tab/perangkat lain. Salin isian Anda lalu muat ulang; data tidak ditimpa.';
            else if(response.status===401||response.status===419)message='Sesi berakhir. Salin isian belum tersimpan sebelum login kembali.';
            else {try{const data=await response.json();message=data.message||message;}catch{}}
            throw new Error(message);
        }
        return response.status===204?null:response.json();
    };
    const sectionEl=key=>sections.find(s=>s.dataset.structuredSection===key);
    const collect=key=>{
        const values={};
        sectionEl(key).querySelectorAll('[data-structured-field]').forEach(field=>{
            const table=field.querySelector('[data-dynamic-table]');
            values[field.dataset.structuredField]=table?[...table.querySelectorAll('tbody tr')].map(row=>Object.fromEntries([...row.querySelectorAll('[data-column]')].map(cell=>[cell.dataset.column,cell.value]))):field.querySelector('[data-field-value]').value;
        });
        return values;
    };
    const conditions=key=>{
        const values=collect(key);
        sectionEl(key).querySelectorAll('[data-when]').forEach(field=>{const [name,value]=JSON.parse(field.dataset.when);field.hidden=values[name]!==value;});
    };
    const refreshPreview=()=>{
        root.querySelector('[data-pdf-frame]').src=root.dataset.previewUrl+'?revision='+Date.now()+'#toolbar=1&zoom='+zoom;
        root.querySelector('[data-preview-status]').textContent='Preview diperbarui dari data terakhir yang berhasil disimpan. Gunakan toolbar PDF untuk halaman dan navigasi.';
    };
    const show=key=>{
        if(!keys.includes(key))key=keys[0];active=key;
        sections.forEach(s=>s.hidden=s.dataset.structuredSection!==key);
        root.querySelectorAll('[data-structured-nav]').forEach(button=>button.setAttribute('aria-current',button.dataset.structuredNav===key?'step':'false'));
        const index=keys.indexOf(key);
        sectionEl(key).querySelector('[data-previous-section]').disabled=index===0;
        sectionEl(key).querySelector('[data-next-section]').disabled=index===keys.length-1;
        history.replaceState(null,'','#'+key);
        request(root.dataset.positionUrl,{section:key}).catch(()=>{});
    };
    const renderProgress=()=>{
        root.querySelector('[data-overall-progress]').textContent=`${state.completed}/${state.total} field awal · ${state.progress}%`;
        const issues=root.querySelector('[data-missing-fields]');issues.replaceChildren();
        for(const [key,section]of Object.entries(state.sections)){
            const indicator=root.querySelector(`[data-section-progress="${key}"]`);
            indicator.textContent=`${section.completed}/${section.total} · ${section.progress}% field awal`;
            const button=indicator.closest('button');button.dataset.completion=section.status;
            root.querySelector(`[data-section-check="${key}"]`).textContent=section.status==='fields_complete'?'✓':'';
            section.missing.forEach(issue=>{
                const li=document.createElement('li'),button=document.createElement('button');
                button.type='button';button.className='ui-link';button.textContent=state.schema.sections[key].title+' — '+issue.label;
                button.addEventListener('click',()=>{show(key);const field=sectionEl(key).querySelector(`[data-structured-field="${issue.field}"]`);field.scrollIntoView({block:'center'});field.querySelector('input,textarea,select,button')?.focus();});
                li.append(button);issues.append(li);
            });
        }
        if(!issues.children.length){const li=document.createElement('li');li.textContent='Field awal terisi. Validasi normatif lanjutan masih memblokir PDF final.';issues.append(li);}
    };
    const save=key=>{
        clearTimeout(timers.get(key));
        queue=queue.catch(()=>{}).then(async()=>{
            if(!editable||!dirty.has(key))return;
            const generation=generations.get(key);
            status.textContent='Menyimpan…';retry.hidden=true;
            try{
                const result=await request(root.dataset.saveUrl,{section:key,revision:state.sections[key].revision,values:collect(key)});
                state=result;
                if(generations.get(key)===generation)dirty.delete(key);
                renderProgress();clearTimeout(previewTimer);previewTimer=setTimeout(refreshPreview,8000);
                status.textContent=dirty.size?'Masih ada perubahan belum tersimpan':'Semua perubahan tersimpan · '+new Date().toLocaleTimeString('id-ID');
            }catch(error){status.textContent=error.message;retry.hidden=false;throw error;}
        });
        return queue;
    };
    const mark=section=>{
        if(!editable)return;
        const key=section.dataset.structuredSection;
        dirty.add(key);generations.set(key,(generations.get(key)||0)+1);
        conditions(key);status.textContent='Perubahan belum tersimpan…';
        clearTimeout(timers.get(key));timers.set(key,setTimeout(()=>save(key).catch(()=>{}),1000));
    };
    const flush=async()=>{
        for(const key of [...dirty])await save(key);
        if(dirty.size)throw new Error('Masih ada perubahan yang belum tersimpan.');
    };
    root.stEditor={flush,getState:()=>state,acceptState:next=>{
        state=next;
        for(const key of keys){
            clearTimeout(timers.get(key));
            sectionEl(key).querySelectorAll('[data-structured-field]').forEach(field=>{
                const value=state.sections[key].values[field.dataset.structuredField];
                const table=field.querySelector('[data-dynamic-table]');
                if(table){
                    const body=table.querySelector('tbody');body.replaceChildren();
                    for(const row of value||[]){const fragment=table.querySelector('template').content.cloneNode(true);fragment.querySelectorAll('[data-column]').forEach(cell=>cell.value=row[cell.dataset.column]||'');body.append(fragment);}
                }else field.querySelector('[data-field-value]').value=value??'';
            });
            conditions(key);
        }
        dirty.clear();renderProgress();refreshPreview();status.textContent='Usulan AI tersimpan. Semua isian tetap dapat diedit.';
    }};
    root.addEventListener('input',event=>{const section=event.target.closest('[data-structured-section]');if(section)mark(section);});
    root.addEventListener('change',event=>{const section=event.target.closest('[data-structured-section]');if(section)mark(section);});
    root.addEventListener('click',event=>{
        const button=event.target.closest('button');if(!button)return;
        const section=button.closest('[data-structured-section]');
        if(button.hasAttribute('data-structured-nav'))show(button.dataset.structuredNav);
        if(button.hasAttribute('data-add-row')){
            const table=button.closest('[data-dynamic-table]');
            if(table.querySelectorAll('tbody tr').length>=100){status.textContent='Maksimal 100 baris per tabel.';return;}
            table.querySelector('tbody').append(table.querySelector('template').content.cloneNode(true));mark(section);
        }
        if(button.hasAttribute('data-remove-row')){
            const row=button.closest('tr');
            if([...row.querySelectorAll('textarea')].some(input=>input.value.trim())&&!confirm('Hapus baris ini? Riwayat revisi yang tersimpan tetap dipertahankan.'))return;
            row.remove();mark(section);
        }
        if(button.hasAttribute('data-save-section')){dirty.add(active);save(active).catch(()=>{});}
        if(button.hasAttribute('data-save-exit'))flush().then(()=>location.assign(root.dataset.exitUrl)).catch(error=>{status.textContent=error.message;});
        if(button.hasAttribute('data-previous-section'))show(keys[keys.indexOf(active)-1]);
        if(button.hasAttribute('data-next-section'))show(keys[keys.indexOf(active)+1]);
        if(button.hasAttribute('data-refresh-preview'))refreshPreview();
        if(button.hasAttribute('data-preview-zoom')){zoom=Math.max(30,Math.min(200,(parseInt(zoom)||100)+Number(button.dataset.previewZoom)));refreshPreview();}
        if(button.hasAttribute('data-preview-fit')){zoom='page-width';refreshPreview();}
        if(button.hasAttribute('data-preview-fullscreen'))root.querySelector('[data-pdf-frame]').requestFullscreen?.().catch(()=>{});
    });
    retry.addEventListener('click',()=>flush().catch(()=>{}));
    document.addEventListener('click',event=>{
        if(!root.isConnected||!dirty.size||event.defaultPrevented||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||event.button!==0)return;
        const link=event.target.closest('a[href]');if(!link||link.target==='_blank'||link.hash&&link.pathname===location.pathname)return;
        event.preventDefault();flush().then(()=>location.assign(link.href)).catch(()=>{});
    });
    window.addEventListener('beforeunload',event=>{if(root.isConnected&&dirty.size){event.preventDefault();event.returnValue='';}});
    root.querySelector('[data-pdf-frame]').addEventListener('error',()=>{root.querySelector('[data-preview-status]').textContent='Preview gagal dimuat. Gunakan Refresh untuk mencoba lagi.';});
    keys.forEach(conditions);renderProgress();
    show(keys.includes(location.hash.slice(1))?location.hash.slice(1):(root.dataset.position||keys[0]));
}
document.addEventListener('DOMContentLoaded',initializeStructuredEditor);
document.addEventListener('livewire:navigated',initializeStructuredEditor);