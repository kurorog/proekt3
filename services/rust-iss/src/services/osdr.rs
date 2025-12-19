use chrono::{DateTime, NaiveDateTime, TimeZone, Utc};
use serde_json::Value;
use crate::clients::NasaClient;
use crate::domain::ApiError;
use crate::repo::OsdrRepo;

#[derive(Clone)]
pub struct OsdrService {
    pub repo: OsdrRepo,
    client: NasaClient,
}

impl OsdrService {
    pub fn new(repo: OsdrRepo, client: NasaClient) -> Self {
        Self { repo, client }
    }

    pub async fn sync(&self) -> Result<usize, ApiError> {
        let json = self.client.fetch_osdr().await?;
        let items = if let Some(a) = json.as_array() {
            a.clone()
        } else if let Some(v) = json.get("items").and_then(|x| x.as_array()) {
            v.clone()
        } else if let Some(v) = json.get("results").and_then(|x| x.as_array()) {
            v.clone()
        } else {
            vec![json.clone()]
        };

        let mut written = 0usize;
        for item in items {
            crate::validation::OsdrValidator::validate_item(&item)?;
            
            let id = s_pick(&item, &["dataset_id", "id", "uuid", "studyId", "accession", "osdr_id"]);
            let title = s_pick(&item, &["title", "name", "label"]);
            let status = s_pick(&item, &["status", "state", "lifecycle"]);
            let updated = t_pick(&item, &["updated", "updated_at", "modified", "lastUpdated", "timestamp"]);
            
            self.repo
                .upsert(id, title, status, updated, item)
                .await?;
            written += 1;
        }
        Ok(written)
    }
}

fn s_pick(v: &Value, keys: &[&str]) -> Option<String> {
    for k in keys {
        if let Some(x) = v.get(*k) {
            if let Some(s) = x.as_str() {
                if !s.is_empty() {
                    return Some(s.to_string());
                }
            } else if x.is_number() {
                return Some(x.to_string());
            }
        }
    }
    None
}

fn t_pick(v: &Value, keys: &[&str]) -> Option<DateTime<Utc>> {
    for k in keys {
        if let Some(x) = v.get(*k) {
            if let Some(s) = x.as_str() {
                if let Ok(dt) = s.parse::<DateTime<Utc>>() {
                    return Some(dt);
                }
                if let Ok(ndt) = NaiveDateTime::parse_from_str(s, "%Y-%m-%d %H:%M:%S") {
                    return Some(Utc.from_utc_datetime(&ndt));
                }
            } else if let Some(n) = x.as_i64() {
                return Some(Utc.timestamp_opt(n, 0).single().unwrap_or_else(Utc::now));
            }
        }
    }
    None
}

