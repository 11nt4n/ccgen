#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

mod policy;

use serde::{Deserialize, Serialize};
use sha2::{Digest, Sha256};
use std::{fs, path::PathBuf, sync::Mutex, time::Duration};
use tauri::{Manager, WebviewUrl, WebviewWindowBuilder};
use tauri::webview::{DownloadEvent, NewWindowResponse, PermissionResponse};

struct DesktopState {
    data_root: PathBuf,
    connecting: Mutex<bool>,
}

#[derive(Default, Deserialize, Serialize)]
#[serde(rename_all = "camelCase")]
struct Settings {
    server_url: String,
    downloads_path: String,
}

fn data_root() -> Result<PathBuf, String> {
    let root = match std::env::var_os("CCGEN_DATA_DIR") {
        Some(value) => PathBuf::from(value),
        None => std::env::current_exe().map_err(|e| e.to_string())?
            .parent().ok_or("Lokasi aplikasi tidak ditemukan.")?.join("data"),
    };
    if !policy::is_d_drive(&root) {
        return Err("CCGen dan folder datanya wajib berada di drive D.".into());
    }
    fs::create_dir_all(&root).map_err(|e| format!("Folder data tidak dapat ditulis: {e}"))?;
    Ok(root)
}

#[tauri::command]
fn load_settings(app: tauri::AppHandle, state: tauri::State<'_, DesktopState>) -> Result<Settings, String> {
    let result: Result<Settings, String> = (|| {
    let file = state.data_root.join("server.json");
    let mut settings = if file.exists() {
        let bytes = fs::read(&file).map_err(|e| e.to_string())?;
        serde_json::from_slice::<Settings>(&bytes).map_err(|_| "Konfigurasi server rusak.".to_string())?
    } else {
        Settings { server_url: "http://127.0.0.1:8088".into(), downloads_path: String::new() }
    };
    settings.downloads_path = state.data_root.join("downloads").to_string_lossy().to_string();
    Ok(settings)
    })();
    if result.is_err() {
        if let Some(window) = app.get_webview_window("launcher") { let _ = window.show(); }
    }
    result
}

async fn open_workspace(app: &tauri::AppHandle, root: PathBuf, value: &str) -> Result<(), String> {
    if app.get_webview_window("workspace").is_some() {
        return Err("Workspace sudah terbuka. Tutup workspace untuk mengganti server.".into());
    }
    let server = policy::server_origin(value)?;
    let client = reqwest::Client::builder().timeout(Duration::from_secs(12))
        .redirect(reqwest::redirect::Policy::none()).build().map_err(|e| e.to_string())?;
    let response = client.get(server.join("up").map_err(|e| e.to_string())?)
        .send().await.map_err(|_| "Server tidak dapat dihubungi. Periksa alamat, koneksi, dan sertifikat HTTPS.".to_string())?;
    if !response.status().is_success() {
        return Err(format!("Server belum siap (HTTP {}).", response.status().as_u16()));
    }

    let digest = format!("{:x}", Sha256::digest(server.as_str().as_bytes()));
    let profile = root.join("profiles").join(&digest[..24]);
    let downloads = root.join("downloads");
    fs::create_dir_all(&profile).map_err(|e| e.to_string())?;
    fs::create_dir_all(&downloads).map_err(|e| e.to_string())?;
    let navigation_server = server.clone();
    let download_server = server.clone();
    let settings = Settings {
        server_url: server.origin().ascii_serialization(),
        downloads_path: downloads.to_string_lossy().to_string(),
    };

    let workspace = WebviewWindowBuilder::new(app, "workspace",
            WebviewUrl::External(server.join("login").map_err(|e| e.to_string())?))
        .title("CCGen - ST Workspace")
        .inner_size(1280.0, 860.0).min_inner_size(800.0, 600.0)
        .data_directory(profile)
        .devtools(cfg!(debug_assertions))
        .general_autofill_enabled(false)
        .on_navigation(move |url| policy::same_server(&navigation_server, url))
        .on_new_window(|_, _| NewWindowResponse::Deny)
        .on_permission_request(|_, _| PermissionResponse::Deny)
        .on_download(move |_, event| {
            if let DownloadEvent::Requested { url, destination } = event {
                if !policy::same_server(&download_server, &url) { return false; }
                let filename = destination.file_name().and_then(|s| s.to_str()).unwrap_or("document");
                let clean: String = filename.chars().filter(|c| c.is_ascii_alphanumeric()
                    || matches!(c, '.' | '-' | '_')).take(120).collect();
                let stamp = std::time::SystemTime::now().duration_since(std::time::UNIX_EPOCH)
                    .map(|d| d.as_nanos()).unwrap_or(0);
                *destination = downloads.join(format!("{stamp}-{clean}"));
            }
            true
        })
        .build().map_err(|e| format!("Workspace gagal dibuka: {e}"))?;

    if let Err(error) = fs::write(root.join("server.json"), serde_json::to_vec_pretty(&settings)
        .map_err(|e| e.to_string())?) {
        let _ = workspace.close();
        return Err(format!("Alamat server gagal disimpan: {error}"));
    }

    let handle = app.clone();
    workspace.on_window_event(move |event| {
        if matches!(event, tauri::WindowEvent::Destroyed) {
            handle.exit(0);
        }
    });
    if let Some(launcher) = app.get_webview_window("launcher") {
        let _ = launcher.hide();
    }
    Ok(())
}

#[tauri::command]
async fn connect_server(app: tauri::AppHandle, state: tauri::State<'_, DesktopState>, server_url: String) -> Result<(), String> {
    {
        let mut connecting = state.connecting.lock().map_err(|_| "Launcher sedang sibuk.")?;
        if *connecting { return Err("Koneksi sedang diperiksa.".into()); }
        *connecting = true;
    }
    let result = open_workspace(&app, state.data_root.clone(), &server_url).await;
    if result.is_err() {
        if let Some(window) = app.get_webview_window("launcher") {
            let _ = window.show();
            let _ = window.set_focus();
        }
    }
    if let Ok(mut connecting) = state.connecting.lock() { *connecting = false; }
    result
}

fn main() {
    tauri::Builder::default()
        .invoke_handler(tauri::generate_handler![load_settings, connect_server])
        .setup(|app| {
            let root = data_root().map_err(std::io::Error::other)?;
            let local_profile = root.join("launcher-profile");
            fs::create_dir_all(&local_profile)?;
            app.manage(DesktopState { data_root: root, connecting: Mutex::new(false) });
            WebviewWindowBuilder::new(app, "launcher", WebviewUrl::App("index.html".into()))
                .title("CCGen Desktop - Koneksi server")
                .visible(false)
                .inner_size(720.0, 680.0).min_inner_size(620.0, 620.0)
                .data_directory(local_profile)
                .devtools(cfg!(debug_assertions))
                .on_navigation(|url| matches!(url.scheme(), "tauri" | "http") &&
                    matches!(url.host_str(), Some("localhost") | Some("tauri.localhost")))
                .on_new_window(|_, _| NewWindowResponse::Deny)
                .on_permission_request(|_, _| PermissionResponse::Deny)
                .build()?;
            Ok(())
        })
        .run(tauri::generate_context!())
        .expect("CCGen tidak dapat dimulai; periksa lokasi D dan WebView2.");
}
