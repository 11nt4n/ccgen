const form = document.querySelector('#connection-form');
const input = document.querySelector('#server-url');
const button = document.querySelector('#connect');
const retry = document.querySelector('#retry');
const settingsPanel = document.querySelector('#server-settings');
const status = document.querySelector('#status');
const downloads = document.querySelector('#downloads');
const intro = document.querySelector('.intro');
const invoke = window.__TAURI__.core.invoke;
let connecting = false;

function report(message, error = false) {
    status.textContent = message;
    status.classList.toggle('error', error);
}

async function connect() {
    if (connecting) return;
    connecting = true;
    button.disabled = retry.disabled = true;
    report('Menghubungkan ke server...');
    try {
        await invoke('connect_server', { serverUrl: input.value.trim() });
        intro.textContent = 'Workspace tersedia. Klik tombol di bawah untuk membukanya kembali.';
        report('Halaman login telah dibuka.');
        retry.textContent = 'Buka halaman login';
    } catch (error) {
        intro.textContent = 'Halaman login belum dapat dibuka. Pastikan server aktif, lalu coba lagi.';
        report(String(error), true);
        retry.textContent = 'Coba lagi';
    } finally {
        connecting = false;
        button.disabled = retry.disabled = false;
        retry.hidden = false;
        settingsPanel.hidden = false;
    }
}

form.addEventListener('submit', event => { event.preventDefault(); connect(); });
retry.addEventListener('click', connect);
invoke('load_settings').then(settings => {
    input.value = settings.serverUrl || 'http://127.0.0.1:8088';
    downloads.textContent = settings.downloadsPath;
    return connect();
}).catch(error => {
    input.value = 'http://127.0.0.1:8088';
    report(String(error), true);
    intro.textContent = 'Periksa pengaturan server untuk membuka halaman login.';
    retry.hidden = settingsPanel.hidden = false;
});