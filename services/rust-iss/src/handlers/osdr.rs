use axum::extract::{Query, State};
use axum::Json;
use std::collections::HashMap;
use crate::domain::{ApiError, ApiResponse};

pub async fn osdr_sync(
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let service = &state.osdr_service;
    let written = service.sync().await?;
    Ok(Json(ApiResponse::success(serde_json::json!({
        "written": written
    }))))
}

pub async fn osdr_list(
    Query(params): Query<HashMap<String, String>>,
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let repo = &state.osdr_repo;
    let limit = params
        .get("limit")
        .and_then(|s| s.parse::<i64>().ok())
        .unwrap_or(20);
    
    let items = repo.list(limit).await?;
    let out: Vec<serde_json::Value> = items
        .into_iter()
        .map(|item| {
            serde_json::json!({
                "id": item.id,
                "dataset_id": item.dataset_id,
                "title": item.title,
                "status": item.status,
                "updated_at": item.updated_at,
                "inserted_at": item.inserted_at,
                "raw": item.raw,
            })
        })
        .collect();
    
    Ok(Json(ApiResponse::success(serde_json::json!({
        "items": out
    }))))
}

