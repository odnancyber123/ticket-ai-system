from typing import List, Literal, Optional
from pydantic import BaseModel, ConfigDict, Field, field_validator, model_validator

from app.core.config import get_settings


class PredictRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    subject: str = Field(..., min_length=1, max_length=200)
    message: str = Field(..., min_length=1, max_length=5000)
    category: Optional[str] = Field(default=None, max_length=50)

    @field_validator("subject", "message")
    @classmethod
    def strip_and_validate_non_empty(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("Field must not be empty or whitespace only.")
        return cleaned

    @field_validator("category")
    @classmethod
    def normalize_category(cls, value: Optional[str]) -> Optional[str]:
        if value is None:
            return None
        cleaned = value.strip().lower()
        return cleaned or None

    @model_validator(mode="after")
    def validate_combined_length(self) -> "PredictRequest":
        settings = get_settings()
        combined_len = len(self.subject) + 1 + len(self.message)
        if combined_len > settings.max_text_length:
            raise ValueError(
                f"Combined text length exceeds maximum allowed ({settings.max_text_length} characters)."
            )
        return self


class PredictResponse(BaseModel):
    sentiment: Literal["positive", "neutral", "negative"]
    negative_probability: float = Field(..., ge=0.0, le=1.0)
    urgency_keywords: List[str] = Field(default_factory=list)
    model_version: str
    latency_ms: int = Field(..., ge=0)


class HealthResponse(BaseModel):
    status: Literal["ok", "degraded"]
    model_loaded: bool
    model_version: Optional[str] = None


class ConfusionMatrixSchema(BaseModel):
    tn: int
    fp: int
    fn: int
    tp: int


class MetricsResponse(BaseModel):
    model_version: str
    trained_at: str
    dataset_size: int
    train_size: int
    test_size: int
    accuracy: float
    precision_negative: float
    recall_negative: float
    f1_negative: float
    confusion_matrix: ConfusionMatrixSchema


class ReloadResponse(BaseModel):
    reloaded: bool
    model_version: str
