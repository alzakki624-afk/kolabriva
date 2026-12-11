mod matching;
mod routes;

use laravel::prelude::*;
use std::{env, process::ExitCode, sync::OnceLock};

static SERVICE_KEY: OnceLock<String> = OnceLock::new();

fn main() -> ExitCode {
    let key = env::var("MATCHER_API_KEY").unwrap_or_default();
    if key.len() < 32 {
        eprintln!("Set MATCHER_API_KEY to a secret of at least 32 bytes.");
        return ExitCode::FAILURE;
    }
    SERVICE_KEY
        .set(key)
        .expect("service key set only at startup");
    Application::configure()
        .with_routing(|routing, _| {
            routing.routes(routes::register).health("/health");
        })
        .run()
}
