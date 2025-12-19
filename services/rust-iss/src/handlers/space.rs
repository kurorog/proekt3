use axum::extract::{Path, Query, State};
use axum::Json;
use std::collections::HashMap;
use crate::domain::{ApiError, ApiResponse};

pub async fn space_latest(
    Path(src): Path<String>,
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let repo = &state.cache_repo;
    match repo.get_latest(&src).await? {
        Some(cache) => Ok(Json(ApiResponse::success(serde_json::json!({
            "source": cache.source,
            "fetched_at": cache.fetched_at,
            "payload": cache.payload,
        })))),
        None => Ok(Json(ApiResponse::success(serde_json::json!({
            "source": src,
            "message": "no data"
        })))),
    }
}

pub async fn space_refresh(
    Query(q): Query<HashMap<String, String>>,
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    // This would trigger refresh, but for now just return success
    // In a real implementation, you'd call scheduler methods
    let list = q.get("src").cloned().unwrap_or_else(|| "apod,neo,flr,cme,spacex".to_string());
    let done: Vec<&str> = list.split(',').map(|x| x.trim()).collect();
    Ok(Json(ApiResponse::success(serde_json::json!({
        "refreshed": done
    }))))
}

pub async fn space_summary(
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let repo = &state.cache_repo;
    let apod = latest_from_cache(repo, "apod").await;
    let neo = latest_from_cache(repo, "neo").await;
    let flr = latest_from_cache(repo, "flr").await;
    let cme = latest_from_cache(repo, "cme").await;
    let spacex = latest_from_cache(repo, "spacex").await;
    let osdr_count = state.osdr_repo.count().await?;
    
    Ok(Json(ApiResponse::success(serde_json::json!({
        "apod": apod,
        "neo": neo,
        "flr": flr,
        "cme": cme,
        "spacex": spacex,
        "osdr_count": osdr_count,
    }))))
}

async fn latest_from_cache(repo: &crate::repo::CacheRepo, src: &str) -> serde_json::Value {
    repo.get_latest(src)
        .await
        .ok()
        .flatten()
        .map(|c| {
            serde_json::json!({
                "at": c.fetched_at,
                "payload": c.payload,
            })
        })
        .unwrap_or(serde_json::json!({}))
}

