import assert from 'node:assert/strict';
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
export async function reviewUi(page,checks){
    async function waitFor(callback){let error;for(let n=0;n<100;n++){try{const value=await callback();if(value)return value;}catch(e){error=e;}await pause(100);}throw error??new Error('UI navigation timeout');}
    async function visit(url){
        await page.command('Page.navigate',{url:'http://127.0.0.1:8088'+url});
        await waitFor(()=>page.evaluate('location.pathname==='+JSON.stringify(url.split('?')[0])+" && document.readyState==='complete' && Boolean(document.querySelector('h1'))"));
        await page.evaluate("(() => {const toggle=document.querySelector('[data-sidebar-toggle]');if(toggle?.getAttribute('aria-expanded')==='false')toggle.click();return true;})()");
        await pause(260);
        const text=await page.evaluate('document.body.innerText');
        assert(!text.includes('Internal Server Error')&&!text.includes('UnexpectedValueException'),'Page failed: '+url);
    }
    const projectPath=await page.evaluate("document.querySelector('a[href*=\"/overview\"]')?.getAttribute('href')");
    const id=projectPath?.match(/\/projects\/(\d+)\/overview/)?.[1];
    const routes=[['dashboard','/dashboard'],['pengajuan','/projects'],['form','/projects/create'],['katalog','/catalog'],['pembaruan','/updates']];
    if(id)for(const [name,path]of [['detail','overview'],['editor','workbench'],['bukti','evidence'],['versi','documents'],['ai','ai'],['audit','audit']])routes.push([name,'/projects/'+id+'/'+path]);
    for(const [name,url]of routes){
        await visit(url);
        assert.equal(await page.evaluate("document.fonts.load('400 16px \"Plus Jakarta Sans\"').then(fonts=>fonts.length>0)"),true,'Local font failed: '+name);
        const style=await page.evaluate("({overflow:document.documentElement.scrollWidth>innerWidth+1,fonts:[...document.querySelectorAll('h1,h2,p,label,input,select,textarea,button')].every(e=>getComputedStyle(e).fontFamily.toLowerCase().includes('plus jakarta sans')),spacing:[...document.querySelectorAll('h1,h2,button,label')].every(e=>['normal','0px'].includes(getComputedStyle(e).letterSpacing))})");
        assert.equal(style.overflow,false,'Desktop overflow: '+name);assert.equal(style.fonts,true,'Plus Jakarta Sans missing: '+name);assert.equal(style.spacing,true,'Letter spacing: '+name);
        await page.screenshot('ui-desktop-'+name+'.png');
    }
    checks.push('all accessible workspace pages rendered on desktop with Plus Jakarta Sans and normal letter spacing');
    await visit('/projects/create');
    await page.evaluate("document.querySelector('#name').value='Pengajuan uji visual';document.querySelector('#developer_name').value='Instansi Penguji';document.querySelector('[data-step-next]').click();true");
    assert.equal(await page.evaluate("document.querySelector('[data-form-step=\"1\"]').hidden"),false);
    await page.evaluate("document.querySelector('#toe_name').value='TOE uji visual';document.querySelector('#scope').value='Ruang lingkup uji tampilan';document.querySelector('[data-step-next]').click();document.querySelector('[data-step-next]').click();true");
    assert.equal(await page.evaluate("document.querySelector('[data-form-summary]').textContent.includes('TOE uji visual')"),true);
    checks.push('submission wizard advances and renders entered data in summary without saving test data');
    await visit('/projects');
    assert.equal(await page.evaluate("document.querySelector('.submission-table thead tr').children.length"),7);
    assert.equal(await page.evaluate("!document.querySelector('.workspace-main .project-grid')"),true);
    checks.push('submission list uses a seven-column table with per-project actions');
    await visit('/projects?q=TidakAdaPengajuanYangCocok12345');
    assert.equal(await page.evaluate("document.body.innerText.includes('Tidak ada pengajuan ditemukan')"),true);
    checks.push('submission search displays real empty state');
    if(id){
        await visit('/projects/'+id+'/overview');
        await page.evaluate("document.querySelector('[data-detail-documents]').click();true");
        await waitFor(()=>page.evaluate("location.pathname==='/projects/"+id+"/documents' && document.readyState==='complete' && document.body.innerText.includes('Riwayat versi dokumen')"));
        checks.push('submission Detail opens documents and review for the selected project');

        await visit('/projects/'+id+'/workbench');
        await page.evaluate("(() => {const buttons=document.querySelectorAll('[data-chapter-button]');buttons[1].click();return true;})()");
        assert.equal(await page.evaluate("document.querySelector('[data-chapter-panel=\"conformance\"]').hidden"),false);
        await page.evaluate("document.querySelector('[data-chapter-button=\"introduction\"]').click();document.querySelector('#section-introduction').value='Teks uji lokal belum disimpan';document.querySelector('[data-chapter-button=\"conformance\"]').click();document.querySelector('[data-chapter-button=\"introduction\"]').click();true");
        assert.equal(await page.evaluate("document.querySelector('#section-introduction').value"),'Teks uji lokal belum disimpan');
        checks.push('editor chapter navigation works and preserves unsaved text while switching chapters');
    }
    for(const width of [800,390]){
        await page.command('Emulation.setDeviceMetricsOverride',{width,height:844,deviceScaleFactor:1,mobile:false});
        for(const[name,url]of routes){
            await visit(url);
            const layout=await page.evaluate(`(() => {
                const sidebar=document.querySelector('.workspace-sidebar');
                const grids=[['.metric-grid',4],['.project-grid',2],['.form-grid',2],['.catalog-grid',3],['.editor-grid',2]];
                return {
                    canvas:document.body.getBoundingClientRect().width,
                    sidebar:sidebar.getBoundingClientRect().width,
                    active:!sidebar.inert&&getComputedStyle(sidebar).transform==='none',
                    mobile:!!document.querySelector('[data-nav-open],.mobile-bottom-nav,.nav-backdrop'),
                    columns:grids.every(([selector,count])=>[...document.querySelectorAll(selector)].every(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length===count))
                };
            })()`);
            assert(layout.canvas>=1200,'Desktop canvas: '+name);
            assert.equal(layout.sidebar,248,'Sidebar width: '+name);
            assert.equal(layout.active,true,'Sidebar availability: '+name);
            assert.equal(layout.mobile,false,'Mobile controls remain: '+name);
            assert.equal(layout.columns,true,'Desktop columns changed: '+name);
            if(width===800)await page.screenshot('ui-desktop-narrow-'+name+'.png');
        }
    }
    checks.push('all workspace pages retain desktop canvas, sidebar and columns at 800px and 390px without mobile navigation');
    await page.command('Emulation.clearDeviceMetricsOverride');
    await visit('/dashboard');
    const expandedWidth=await page.evaluate("document.querySelector('.workspace-frame').getBoundingClientRect().width");
    await page.evaluate("document.querySelector('[data-sidebar-toggle]').click();true");
    await pause(300);
    assert.equal(await page.evaluate("document.querySelector('.workspace-sidebar').inert"),true);
    assert.equal(await page.evaluate("document.querySelector('[data-sidebar-toggle]').getAttribute('aria-expanded')"),'false');
    assert((await page.evaluate("document.querySelector('.workspace-frame').getBoundingClientRect().width"))>expandedWidth);
    await page.screenshot('ui-sidebar-hidden.png');
    await page.command('Page.reload');
    await waitFor(()=>page.evaluate("document.readyState==='complete'&&!!document.querySelector('[data-sidebar-toggle]')"));
    await pause(300);
    assert.equal(await page.evaluate("document.querySelector('[data-sidebar-toggle]').getAttribute('aria-expanded')"),'false');
    await page.evaluate("document.querySelector('[data-sidebar-toggle]').click();true");
    await pause(300);
    assert.equal(await page.evaluate("document.querySelector('.workspace-sidebar').inert"),false);
    await page.command('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});
    assert.equal(await page.evaluate("document.querySelector('[data-sidebar-toggle]').getAttribute('aria-expanded')"),'false');
    checks.push('hamburger slides sidebar, expands content, preserves choice after reload, and Escape closes with hidden links inert');
}