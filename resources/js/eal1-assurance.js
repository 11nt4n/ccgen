document.addEventListener('DOMContentLoaded', () => {
 const forms=[...document.querySelectorAll('[data-assurance-form]')];
 if(!forms.length)return;
 const dirty=new Set();
 forms.forEach(form=>{
  const mark=()=>dirty.add(form);
  form.addEventListener('input',mark); form.addEventListener('change',mark);
  form.querySelectorAll('[data-assurance-table]').forEach(container=>{
   const body=container.querySelector('tbody');
   const renumber=()=>[...body.rows].forEach((row,index)=>row.querySelectorAll('textarea').forEach(cell=>{
    const key=cell.dataset.cell || cell.name.match(/\[([^\]]+)\]$/)?.[1];
    if(key)cell.name='values['+container.dataset.assuranceTable+']['+index+']['+key+']';
   }));
   container.querySelector('[data-assurance-add]')?.addEventListener('click',()=>{
    if(body.rows.length>=100)return;
    body.append(container.querySelector('template').content.cloneNode(true));renumber();mark();
   });
   container.addEventListener('click',event=>{
    const remove=event.target.closest('[data-assurance-remove]');
    if(remove){remove.closest('tr').remove();renumber();mark();}
   });
  });
  form.dataset.initialized='yes';
  form.addEventListener('submit',async event=>{
   event.preventDefault();
   const message=form.querySelector('[data-assurance-message]');
   const button=form.querySelector('button[type=submit]');
   button.disabled=true; message.textContent='Menyimpan...';
   try{
    const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},credentials:'same-origin'});
    const result=await response.json();
    if(!response.ok)throw new Error(response.status===409?'Revisi berubah. Isian Anda tetap di halaman ini; salin sebelum memuat ulang.':Object.values(result.errors||{}).flat().join(' ')||result.message||'Gagal menyimpan.');
    forms.forEach(other=>other.querySelector('[name=revision]').value=result.revision);
    const row=[...document.querySelectorAll('[data-assurance-progress]')].find(item=>item.dataset.assuranceProgress===result.component);
    if(row&&result.progress)for(const lane of ['developer','review'])row.querySelector('[data-'+lane+'-count]').textContent=result.progress[lane].completed+'/'+result.progress[lane].total;
    dirty.delete(form); message.textContent='Tersimpan — revisi '+result.revision+'.';
   }catch(error){message.textContent=error.message;}
   finally{button.disabled=false;}
  });
 });
 window.addEventListener('beforeunload',event=>{if(dirty.size){event.preventDefault();event.returnValue='';}});
});
