use std::path::{Component, Path};
use url::Url;

pub fn server_origin(value: &str) -> Result<Url, String> {
    let mut url = Url::parse(value.trim()).map_err(|_| "Alamat server tidak valid.".to_string())?;
    if url.host_str().is_none() || !url.username().is_empty() || url.password().is_some()
        || url.query().is_some() || url.fragment().is_some() || url.path() != "/" {
        return Err("Gunakan alamat dasar server tanpa path, parameter, atau kredensial.".into());
    }
    let loopback = matches!(url.host_str(), Some("localhost") | Some("127.0.0.1") | Some("[::1]"));
    if url.scheme() != "https" && !(url.scheme() == "http" && loopback) {
        return Err("Server wajib menggunakan HTTPS. HTTP hanya diizinkan untuk localhost.".into());
    }
    url.set_path("/");
    Ok(url)
}

pub fn same_server(server: &Url, destination: &Url) -> bool {
    matches!(destination.scheme(), "https" | "http") && server.origin() == destination.origin()
        && destination.username().is_empty() && destination.password().is_none()
}

pub fn is_d_drive(path: &Path) -> bool {
    let text = path.to_string_lossy().replace('/', "\\");
    text.to_ascii_lowercase().starts_with("d:\\")
        && !path.components().any(|part| matches!(part, Component::ParentDir))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn enforces_transport_and_rejects_credentials_and_paths() {
        for value in ["http://example.com", "https://user:secret@example.com", "file:///D:/x",
            "javascript:alert(1)", "https://example.com/api", "https://example.com/?token=x",
            "https://example.com/#x"] {
            assert!(server_origin(value).is_err(), "{value}");
        }
        assert!(server_origin("https://cert.example.org").is_ok());
        assert!(server_origin("http://127.0.0.1:8088").is_ok());
    }

    #[test]
    fn navigation_cannot_escape_origin() {
        let server = server_origin("https://cert.example.org").unwrap();
        assert!(same_server(&server, &Url::parse("https://cert.example.org/projects/1").unwrap()));
        for value in ["https://cert.example.org.evil.test", "http://cert.example.org",
            "https://cert.example.org:444", "https://other.example.org", "file:///D:/x"] {
            assert!(!same_server(&server, &Url::parse(value).unwrap()), "{value}");
        }
    }

    #[test]
    fn profile_paths_stay_on_d() {
        assert!(is_d_drive(Path::new("D:\\CCGen\\data")));
        assert!(!is_d_drive(Path::new("C:\\CCGen\\data")));
        assert!(!is_d_drive(Path::new("D:\\CCGen\\..\\other")));
        assert!(!is_d_drive(Path::new("relative")));
    }
}
