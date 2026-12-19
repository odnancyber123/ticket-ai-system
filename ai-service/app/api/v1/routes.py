from fastapi import APIRouter, Depends, HTTPException, status

from app.core.rate_limit import enforce_rate_limit
from app.core.security import verify_internal_api_key
from app.ml.predictor import ModelNotLoadedError, predictor
from app.schemas.prediction import (
    HealthResponse,
    MetricsResponse,
    PredictRequest,
    PredictResponse,
    ReloadResponse,
)

router = APIRouter(prefix="/api/v1", tags=["AI Ticket Classifier"])


@router.get("/health", response_model=HealthResponse)
def health_check() -> HealthResponse:
    loaded = predictor.is_loaded
    return HealthResponse(
        status="ok" if loaded else "degraded",
        model_loaded=loaded,
        model_version=predictor.model_version,
    )


@router.post(
    "/predict",
    response_model=PredictResponse,
    dependencies=[Depends(verify_internal_api_key), Depends(enforce_rate_limit)],
)
def predict_ticket(payload: PredictRequest) -> PredictResponse:
    try:
        return predictor.predict(
            subject=payload.subject,
            message=payload.message,
            category=payload.category,
        )
    except ModelNotLoadedError as exc:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail=str(exc),
        ) from exc


@router.get(
    "/metrics",
    response_model=MetricsResponse,
    dependencies=[Depends(verify_internal_api_key)],
)
def get_metrics() -> MetricsResponse:
    try:
        metrics = predictor.get_metrics()
        return MetricsResponse(**metrics)
    except FileNotFoundError as exc:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="Model evaluation metrics are not available.",
        ) from exc


@router.post(
    "/reload",
    response_model=ReloadResponse,
    dependencies=[Depends(verify_internal_api_key)],
)
def reload_model() -> ReloadResponse:
    try:
        version = predictor.reload()
        return ReloadResponse(reloaded=True, model_version=version)
    except FileNotFoundError as exc:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="Model artifact not found for reload.",
        ) from exc
