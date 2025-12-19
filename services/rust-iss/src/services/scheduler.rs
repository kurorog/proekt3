use std::time::Duration;
use tokio::time::sleep;
use tracing::{error, info};
use crate::clients::{NasaClient, SpaceXClient};
use crate::config::Config;
use crate::domain::ApiError;
use crate::repo::{CacheRepo, IssRepo, OsdrRepo};
use crate::services::{IssService, OsdrService};

#[derive(Clone)]
pub struct SchedulerService {
    config: Config,
    iss_service: IssService,
    osdr_service: OsdrService,
    cache_repo: CacheRepo,
    nasa_client: NasaClient,
    spacex_client: SpaceXClient,
}

impl SchedulerService {
    pub fn new(
        config: Config,
        iss_service: IssService,
        osdr_service: OsdrService,
        cache_repo: CacheRepo,
        nasa_client: NasaClient,
        spacex_client: SpaceXClient,
    ) -> Self {
        Self {
            config,
            iss_service,
            osdr_service,
            cache_repo,
            nasa_client,
            spacex_client,
        }
    }

    pub fn start(&self) {
        let config = self.config.clone();
        let iss_service = self.iss_service.clone();
        let osdr_service = self.osdr_service.clone();
        let cache_repo = self.cache_repo.clone();
        let nasa_client = self.nasa_client.clone();
        let spacex_client = self.spacex_client.clone();

        // OSDR
        {
            let osdr = osdr_service.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = osdr.sync().await {
                        error!("osdr err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_osdr)).await;
                }
            });
        }

        // ISS
        {
            let iss = iss_service.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = iss.fetch_and_store().await {
                        error!("iss err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_iss)).await;
                }
            });
        }

        // APOD
        {
            let cache = cache_repo.clone();
            let nasa = nasa_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = fetch_apod(&cache, &nasa).await {
                        error!("apod err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_apod)).await;
                }
            });
        }

        // NeoWs
        {
            let cache = cache_repo.clone();
            let nasa = nasa_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = fetch_neo(&cache, &nasa).await {
                        error!("neo err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_neo)).await;
                }
            });
        }

        // DONKI
        {
            let cache = cache_repo.clone();
            let nasa = nasa_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    let _ = fetch_donki_flr(&cache, &nasa).await;
                    let _ = fetch_donki_cme(&cache, &nasa).await;
                    sleep(Duration::from_secs(cfg.fetch_every_donki)).await;
                }
            });
        }

        // SpaceX
        {
            let cache = cache_repo.clone();
            let spacex = spacex_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = fetch_spacex(&cache, &spacex).await {
                        error!("spacex err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_spacex)).await;
                }
            });
        }
    }
}

async fn fetch_apod(
    cache: &CacheRepo,
    nasa: &NasaClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_apod().await?;
    cache.insert("apod", json).await?;
    Ok(())
}

async fn fetch_neo(
    cache: &CacheRepo,
    nasa: &NasaClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_neo_feed().await?;
    cache.insert("neo", json).await?;
    Ok(())
}

async fn fetch_donki_flr(
    cache: &CacheRepo,
    nasa: &NasaClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_donki_flr().await?;
    cache.insert("flr", json).await?;
    Ok(())
}

async fn fetch_donki_cme(
    cache: &CacheRepo,
    nasa: &NasaClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_donki_cme().await?;
    cache.insert("cme", json).await?;
    Ok(())
}

async fn fetch_spacex(
    cache: &CacheRepo,
    spacex: &SpaceXClient,
) -> Result<(), ApiError> {
    let json = spacex.fetch_next_launch().await?;
    cache.insert("spacex", json).await?;
    Ok(())
}

