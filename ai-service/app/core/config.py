from functools import lru_cache
from pathlib import Path
from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict


BASE_DIR = Path(__file__).resolve().parents[2]


class Settings(BaseSettings):
    model_config = SettingsConfigDict(
        env_file=str(BASE_DIR / ".env"),
        env_file_encoding="utf-8",
        extra="ignore",
    )

    app_env: str = Field(default="development")
    api_host: str = Field(default="127.0.0.1")
    api_port: int = Field(default=8001)
    internal_api_key: str = Field(default="change-me-use-strong-32-char-random-secret")

    model_artifact_path: str = Field(default="artifacts/ticket_model.joblib")
    metrics_artifact_path: str = Field(default="artifacts/metrics.json")
    dataset_path: str = Field(default="data/tickets_dataset.csv")
    model_version: str = Field(default="tfidf-logreg-v1.0.0")

    max_text_length: int = Field(default=5500, ge=100)
    rate_limit_per_minute: int = Field(default=120, ge=1)
    min_required_recall: float = Field(default=0.80, ge=0.0, le=1.0)
    min_required_f1: float = Field(default=0.75, ge=0.0, le=1.0)

    sentiment_negative_threshold: float = Field(default=0.50, ge=0.0, le=1.0)
    sentiment_neutral_threshold: float = Field(default=0.35, ge=0.0, le=1.0)
    top_keywords_limit: int = Field(default=5, ge=1, le=10)

    def resolve_path(self, relative_or_absolute: str) -> Path:
        path = Path(relative_or_absolute)
        if path.is_absolute():
            return path
        return (BASE_DIR / path).resolve()


@lru_cache(maxsize=1)
def get_settings() -> Settings:
    return Settings()
