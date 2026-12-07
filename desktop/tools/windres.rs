// GNU windres misquotes -I paths with spaces. CPATH preserves the same include directories.
use std::{env, process::{Command, Stdio}};
fn main() {
    let args: Vec<String> = env::args().skip(1).collect();
    let mut filtered = Vec::new();
    let mut includes = Vec::new();
    let mut index = 0;
    while index < args.len() {
        if args[index] == "--include-dir" && index + 1 < args.len() {
            includes.push(args[index + 1].clone()); index += 2;
        } else { filtered.push(args[index].clone()); index += 1; }
    }
    let executable = env::current_exe().expect("resource adapter path");
    let real = executable.parent().unwrap().parent().unwrap().join("mingw64").join("bin").join("windres.exe");
    let mut command = Command::new(real);
    if filtered.iter().any(|a| a == "--input") {
        command.args(["--preprocessor=gcc", "--preprocessor-arg=-E",
            "--preprocessor-arg=-xc", "--preprocessor-arg=-DRC_INVOKED"]);
        if let Some(existing) = env::var_os("CPATH") {
            includes.extend(env::split_paths(&existing).map(|p| p.to_string_lossy().to_string()));
        }
        if !includes.is_empty() {
            command.env("CPATH", env::join_paths(includes.iter()).expect("invalid include path"));
        }
    }
    let status = command.args(filtered).stdin(Stdio::inherit())
        .stdout(Stdio::inherit()).stderr(Stdio::inherit())
        .status().expect("D-local GNU windres not available");
    std::process::exit(status.code().unwrap_or(1));
}
