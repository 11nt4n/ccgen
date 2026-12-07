function initializeAssistant(){
 const form=document.querySelector('[data-ai-request]');
 if(form&&!form.dataset.initialized){
  form.dataset.initialized='yes';
  const section=form.querySelector('[name=section]'),field=form.querySelector('[name=field]');
  const options=[...field.options].map(o=>o.cloneNode(true));
  const requested=new URLSearchParams(location.search).get('field');
  const update=()=>{const previous=field.value;field.replaceChildren(...options.filter(o=>o.dataset.section===section.value).map(o=>o.cloneNode(true)));if([...field.options].some(o=>o.value===previous))field.value=previous;};
  update();if(requested&&[...field.options].some(o=>o.value===requested))field.value=requested;
  section.addEventListener('change',update);
 }
 const runs=document.querySelector('[data-ai-pending=yes]');
 if(runs&&!runs.dataset.polling){runs.dataset.polling='yes';let touched=false;document.querySelectorAll('form').forEach(f=>f.addEventListener('change',()=>touched=true));setInterval(()=>{if(!touched&&document.visibilityState==='visible')location.reload();},15000);}
}
document.addEventListener('DOMContentLoaded',initializeAssistant);
document.addEventListener('livewire:navigated',initializeAssistant);
initializeAssistant();
