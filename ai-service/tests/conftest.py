import pytest
from fastapi.testclient import TestClient

from app.core.config import get_settings
from app.core.rate_limit import rate_limiter
from app.main import app
from app.ml.predictor import predictor
from app.ml.trainer import train_and_save_model


@pytest.fixture(scope="session", autouse=True)
def ensure_trained_model() -> None:
    settings = get_settings()
    model_path = settings.resolve_path(settings.model_artifact_path)
    metrics_path = settings.resolve_path(settings.metrics_artifact_path)
    if not model_path.exists() or not metrics_path.exists():
        train_and_save_model(settings)
    predictor.load()


@pytest.fixture(autouse=True)
def reset_rate_limiter() -> None:
    rate_limiter.reset()


@pytest.fixture()
def client() -> TestClient:
    with TestClient(app) as test_client:
        yield test_client


@pytest.fixture()
def auth_headers() -> dict[str, str]:
    settings = get_settings()
    return {
        "X-Internal-Api-Key": settings.internal_api_key,
        "X-Request-Id": "test-request-id-001",
    }
