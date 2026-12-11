use crate::{SERVICE_KEY, matching};
use laravel::{http::middleware::LimitBody, prelude::*};
use serde_json::json;
use subtle::ConstantTimeEq;

pub fn register(route: &mut Router) {
    route.get("/", landing);
    route
        .post("/v1/match", candidates)
        .middleware(LimitBody::bytes(65_536));
}

async fn landing() -> impl IntoResponse {
    let page = concat!(
        include_str!("../resources/landing-head.html"),
        include_str!("../../server/resources/views/public/landing.blade.php"),
        include_str!("../../server/resources/views/shared/dialog.blade.php"),
        "</body></html>"
    );
    (
        [
            ("content-type", "text/html; charset=utf-8"),
            ("cache-control", "no-cache"),
            ("x-content-type-options", "nosniff"),
            ("x-frame-options", "DENY"),
            ("referrer-policy", "strict-origin-when-cross-origin"),
            (
                "content-security-policy",
                "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'",
            ),
        ],
        page,
    )
}

async fn candidates(request: Request) -> Response {
    let supplied = request.header("x-service-key").unwrap_or_default();
    let Some(expected) = SERVICE_KEY.get() else {
        return StatusCode::SERVICE_UNAVAILABLE.into_response();
    };
    if !bool::from(expected.as_bytes().ct_eq(supplied.as_bytes())) {
        return StatusCode::UNAUTHORIZED.into_response();
    }
    if request
        .header("content-type")
        .and_then(|value| value.split(';').next())
        != Some("application/json")
    {
        return StatusCode::UNSUPPORTED_MEDIA_TYPE.into_response();
    }
    let Some(body) = request.content() else {
        return StatusCode::BAD_REQUEST.into_response();
    };
    let Ok(payload) = serde_json::from_slice(body) else {
        return StatusCode::BAD_REQUEST.into_response();
    };
    match matching::rank(payload) {
        Ok(matches) => Json(json!({ "matches": matches })).into_response(),
        Err(message) => (
            StatusCode::UNPROCESSABLE_ENTITY,
            Json(json!({ "message": message })),
        )
            .into_response(),
    }
}
