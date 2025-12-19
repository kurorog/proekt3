use crate::clients::IssClient;
use crate::domain::ApiError;
use crate::repo::IssRepo;

#[derive(Clone)]
pub struct IssService {
    pub repo: IssRepo,
    client: IssClient,
}

impl IssService {
    pub fn new(repo: IssRepo, client: IssClient) -> Self {
        Self { repo, client }
    }

    pub async fn fetch_and_store(&self) -> Result<(), ApiError> {
        let json = self.client.fetch().await?;
        crate::validation::IssValidator::validate_payload(&json)?;
        self.repo.insert(&self.client.url, json).await?;
        Ok(())
    }

    pub async fn get_last(&self) -> Result<Option<crate::domain::IssRecord>, ApiError> {
        self.repo.get_last().await
    }

    pub async fn get_trend(&self) -> Result<crate::domain::Trend, ApiError> {
        self.repo.get_trend().await
    }
}

