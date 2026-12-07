import fs from 'node:fs/promises';
import path from 'node:path';
import crypto from 'node:crypto';
import assert from 'node:assert/strict';

const project = process.env.CCGEN_PROJECT_ROOT;
const data = process.env.CCGEN_SMOKE_DATA;
assert(project && data, 'Run through scripts/smoke-desktop.ps1');
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));
const checks = [];
async function waitFor(callback, timeout = 60000) {
    const until = Date.now() + timeout;
    let lastError;
    while (Date.now() < until) {
        try { const value = await callback(); if (value) return value; }
        catch (error) { lastError = error; }
        await sleep(300);
    }
    throw new Error('Desktop smoke check timed out: ' + (lastError?.message ?? 'no result'));
}
async function findPort(directory, depth = 0) {
    if (depth > 3) return null;
    try {
        const entries = await fs.readdir(directory, { withFileTypes: true });
        for (const entry of entries) {
            const file = path.join(directory, entry.name);
            if (entry.name === 'DevToolsActivePort' && entry.isFile()) {
                return Number((await fs.readFile(file, 'utf8')).split(/\r?\n/)[0]);
            }
            if (entry.isDirectory()) {
                const value = await findPort(file, depth + 1);
                if (value) return value;
            }
        }
    } catch {}
    return null;
}
async function pageClient(profile) {
    const page = await waitFor(async () => {
        const port = await findPort(profile);
        if (!port) return null;
        const pages = await (await fetch('http://127.0.0.1:' + port + '/json/list')).json();
        return pages.find(item => item.type === 'page' && item.webSocketDebuggerUrl);
    });
    const socket = new WebSocket(page.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => {
        socket.addEventListener('open', resolve, { once: true });
        socket.addEventListener('error', reject, { once: true });
    });
    let counter = 0;
    const pending = new Map();
    socket.addEventListener('message', event => {
        const message = JSON.parse(String(event.data));
        if (!message.id) return;
        const request = pending.get(message.id);
        if (!request) return;
        pending.delete(message.id);
        if (message.error) request.reject(new Error(message.error.message));
        else request.resolve(message.result);
    });
    const send = (method, params = {}) => new Promise((resolve, reject) => {
        const id = ++counter;
        const timeout = setTimeout(() => {
            pending.delete(id);
            reject(new Error('CDP request timed out: ' + method));
        }, 20000);
        pending.set(id, {
            resolve: value => { clearTimeout(timeout); resolve(value); },
            reject: error => { clearTimeout(timeout); reject(error); },
        });
        socket.send(JSON.stringify({ id, method, params }));
    });
    return {
        async evaluate(expression) {
            const result = await send('Runtime.evaluate', {
                expression, awaitPromise: true, returnByValue: true,
            });
            if (result.exceptionDetails) throw new Error(result.exceptionDetails.text);
            return result.result.value;
        },
        async command(method, params = {}) { return send(method, params); },
        async screenshot(name) {
            const result = await send('Page.captureScreenshot', { format: 'png' });
            const reports = path.join(project, '.runtime', 'reports');
            await fs.mkdir(reports, { recursive: true });
            await fs.writeFile(path.join(reports, name), Buffer.from(result.data, 'base64'));
        },
        close() { socket.close(); },
    };
}
const launcher = await pageClient(path.join(data, 'launcher-profile'));
await waitFor(() => launcher.evaluate("Boolean(document.querySelector('#connection-form') && window.__TAURI__)"));
assert.equal(await launcher.evaluate("document.querySelector('h1').textContent"), 'ST Workspace');
checks.push('hidden connection controller initialized');
await launcher.screenshot('desktop-launcher.png');
const origin = process.env.CCGEN_SMOKE_SERVER_URL || 'http://127.0.0.1:8088/';
if (process.env.CCGEN_SMOKE_OFFLINE === '1') {
    await waitFor(() => launcher.evaluate("!document.querySelector('#retry').hidden && document.querySelector('#status').classList.contains('error')"));
    assert.equal(await launcher.evaluate("document.querySelector('#server-settings').hidden"), false);
    checks.push('unavailable server shows retry and server settings');
    await launcher.screenshot('desktop-offline.png');
    await launcher.evaluate("document.querySelector('#server-url').value='http://127.0.0.1:8088';document.querySelector('#retry').click();true");
}
const digest = crypto.createHash('sha256').update(origin).digest('hex').slice(0, 24);
const workspace = await pageClient(path.join(data, 'profiles', digest));
await waitFor(() => workspace.evaluate("Boolean(document.querySelector('#email'))"));
checks.push(process.env.CCGEN_SMOKE_OFFLINE === '1' ? 'retry reached Laravel login' : 'startup automatically reached Laravel login without clicking');
await workspace.screenshot('desktop-login.png');

const nativeDenied = await workspace.evaluate("typeof window.__TAURI__ === 'undefined' ? true : window.__TAURI__.core.invoke('load_settings').then(()=>false,()=>true)");
assert.equal(nativeDenied, true);
checks.push('remote workspace denied native launcher command');

if (process.env.CCGEN_UI_SMOKE === '1') {
    assert((await workspace.evaluate("parseInt(getComputedStyle(document.querySelector('#email')).paddingLeft,10)"))>=40);
    await workspace.evaluate("document.querySelector('[data-password-toggle]').click();true");
    assert.equal(await workspace.evaluate("document.querySelector('#password').type"),'text');
    await workspace.evaluate("document.querySelector('[data-password-toggle]').click();true");
    await workspace.command('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
    assert.equal(await workspace.evaluate('document.body.getBoundingClientRect().width>=1200'),true);
    await workspace.screenshot('ui-desktop-narrow-login.png');
    await workspace.command('Emulation.clearDeviceMetricsOverride');
    checks.push('login icons have correct spacing, password visibility works, and login retains the desktop canvas in a narrow window');
}
const envText = await fs.readFile(path.join(project, '.env'), 'utf8');
function env(name) {
    const line = envText.split(/\r?\n/).find(item => item.startsWith(name + '='));
    if (!line) return '';
    return line.slice(name.length + 1).replace(/^(['"])(.*)\1$/, '$2');
}
const email = env('DEMO_ADMIN_EMAIL');
const password = env('DEMO_SEED_PASSWORD');
assert(email && password, 'Local demo credentials are needed for the desktop smoke test');
await workspace.evaluate("(() => { document.querySelector('#email').value=" + JSON.stringify(email)
    + ";document.querySelector('#password').value=" + JSON.stringify(password)
    + ";document.querySelector('.login-form').requestSubmit();return true;})()");
await waitFor(() => workspace.evaluate("location.pathname === '/dashboard'"));
checks.push('desktop login reached dashboard');
if (process.env.CCGEN_UI_SMOKE === '1') { const { reviewUi } = await import('./ui-review.mjs'); await reviewUi(workspace, checks); }
if (process.env.CCGEN_STRUCTURED_SMOKE === '1') { const { reviewStructured } = await import('./structured-review.mjs'); await reviewStructured(workspace, checks, origin); }
if (process.env.CCGEN_AI_SMOKE === '1') { const { reviewAi } = await import('./ai-review.mjs'); await reviewAi(workspace, checks, origin); }
await workspace.screenshot('desktop-dashboard.png');

try { await workspace.evaluate("location.href='https://example.org/';true"); } catch {}
await sleep(700);
assert.equal(await workspace.evaluate('location.origin'), new URL(origin).origin);
checks.push('cross-origin navigation blocked');

const noStore = await workspace.evaluate("fetch('/dashboard',{cache:'no-store'}).then(r=>r.headers.get('cache-control'))");
assert(noStore.includes('no-store'));
checks.push('workspace response prevents HTTP cache storage');

await workspace.evaluate("(() => { const form=document.querySelector('form[action$=\"/logout\"]'); if(!form) throw new Error('Logout form missing');form.requestSubmit();return true;})()");
await waitFor(() => workspace.evaluate("location.pathname === '/login'"));
checks.push('desktop logout returned to login');
workspace.close();
launcher.close();
await fs.mkdir(path.join(project, '.runtime', 'reports'), { recursive: true });
await fs.writeFile(path.join(project, '.runtime', 'reports', process.env.CCGEN_AI_SMOKE === '1' ? 'local-ai-desktop-smoke.json' : process.env.CCGEN_STRUCTURED_SMOKE === '1' ? 'structured-smoke.json' : (process.env.CCGEN_SMOKE_OFFLINE === '1' ? 'desktop-smoke-offline.json' : 'desktop-smoke.json')),
    JSON.stringify({ passed: checks.length, checks }, null, 2));
console.log(JSON.stringify({ passed: checks.length, checks }, null, 2));
