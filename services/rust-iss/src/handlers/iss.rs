use axum::extract::{Query, State};
use axum::Json;
use std::collections::HashMap;
use crate::domain::{ApiError, ApiResponse};
use crate::validation::IssValidator;

pub async fn last_iss(
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let service = &state.iss_service;
    match service.get_last().await? {
        Some(record) => Ok(Json(ApiResponse::success(serde_json::json!({
            "id": record.id,
            "fetched_at": record.fetched_at,
            "source_url": record.source_url,
            "payload": record.payload,
        })))),
        None => Ok(Json(ApiResponse::success(serde_json::json!({
            "message": "no data"
        })))),
    }
}

pub async fn trigger_iss(
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let service = &state.iss_service;
    service.fetch_and_store().await?;
    // Validate after fetch
    if let Some(record) = service.get_last().await? {
        IssValidator::validate_payload(&record.payload)?;
    }
    last_iss(State(state)).await
}

pub async fn iss_trend(
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<crate::domain::Trend>>, ApiError> {
    let service = &state.iss_service;
    let trend = service.get_trend().await?;
    Ok(Json(ApiResponse::success(trend)))
}

pub async fn iss_points(
    Query(params): Query<HashMap<String, String>>,
    State(state): State<crate::AppState>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let limit = params
        .get("limit")
        .and_then(|s| s.parse::<i64>().ok())
        .unwrap_or(240);
    
    let repo = state.iss_service.repo.clone();
    let points = repo.get_points(limit).await?;
    let result: Vec<serde_json::Value> = points
        .into_iter()
        .map(|(at, payload)| {
            serde_json::json!({
                "at": at,
                "latitude": payload.get("latitude"),
                "longitude": payload.get("longitude"),
                "altitude": payload.get("altitude"),
                "velocity": payload.get("velocity"),
            })
        })
        .collect();
    
    Ok(Json(ApiResponse::success(serde_json::json!({
        "points": result
    }))))
}

