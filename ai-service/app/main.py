from contextlib import asynccontextmanager
import logging
from typing import AsyncIterator

from fastapi import FastAPI, Request, status
from fastapi.responses import JSONResponse

from app.api.v1.routes import router as v1_router
from app.core.config import get_settings
from app.ml.predictor import predictor

logger = logging.getLogger("ticket_ai.service")


@asynccontextmanager
async def lifespan(_app: FastAPI) -> AsyncIterator[None]:
    try:
        predictor.load()
        logger.info("Loaded ML model version: %s", predictor.model_version)
    except FileNotFoundError:
        logger.warning("ML model artifact not found on startup; service starting in degraded mode.")
    yield


def create_app() -> FastAPI:
    settings = get_settings()
    app = FastAPI(
        title="TicketAI Classification Service",
        version=settings.model_version,
        lifespan=lifespan,
        docs_url="/docs" if settings.app_env != "production" else None,
        redoc_url=None,
    )

    @app.exception_handler(Exception)
    async def unhandled_exception_handler(_request: Request, exc: Exception) -> JSONResponse:
        logger.exception("Unhandled error in ai-service: %s", type(exc).__name__)
        return JSONResponse(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            content={"detail": "Internal server error."},
        )

    app.include_router(v1_router)
    return app


app = create_app()
