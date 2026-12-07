fn main() {
    tauri_build::try_build(
        tauri_build::Attributes::new().app_manifest(
            tauri_build::AppManifest::new().commands(&["load_settings", "connect_server"])
        )
    ).expect("failed to build desktop metadata");
}
