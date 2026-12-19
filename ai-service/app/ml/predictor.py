import json
import threading
import time
from pathlib import Path
from typing import Any, Dict, List, Optional

import joblib
import numpy as np

from app.core.config import Settings, get_settings
from app.ml.preprocessor import combine_ticket_text
from app.schemas.prediction import PredictResponse


class ModelNotLoadedError(RuntimeError):
    pass


class TicketPredictor:
    def __init__(self, settings: Optional[Settings] = None) -> None:
        self._settings = settings or get_settings()
        self._lock = threading.RLock()
        self._pipeline: Any = None
        self._model_version: Optional[str] = None
        self._trained_at: Optional[str] = None
        self._metrics: Optional[Dict[str, Any]] = None

    @property
    def is_loaded(self) -> bool:
        with self._lock:
            return self._pipeline is not None

    @property
    def model_version(self) -> Optional[str]:
        with self._lock:
            return self._model_version

    def load(self) -> str:
        settings = get_settings()
        model_path: Path = settings.resolve_path(settings.model_artifact_path)
        metrics_path: Path = settings.resolve_path(settings.metrics_artifact_path)

        if not model_path.exists():
            raise FileNotFoundError(f"Model artifact not found at {model_path}")

        loaded_artifact = joblib.load(model_path)
        pipeline = loaded_artifact["pipeline"]
        model_version = str(loaded_artifact.get("model_version", settings.model_version))
        trained_at = loaded_artifact.get("trained_at")

        metrics_data: Optional[Dict[str, Any]] = None
        if metrics_path.exists():
            metrics_data = json.loads(metrics_path.read_text(encoding="utf-8"))

        # Atomic swap under RLock after disk load has fully succeeded
        with self._lock:
            self._pipeline = pipeline
            self._model_version = model_version
            self._trained_at = trained_at
            self._metrics = metrics_data

        return model_version

    def reload(self) -> str:
        return self.load()

    def get_metrics(self) -> Dict[str, Any]:
        with self._lock:
            if self._metrics is not None:
                return dict(self._metrics)

        settings = get_settings()
        metrics_path = settings.resolve_path(settings.metrics_artifact_path)
        if not metrics_path.exists():
            raise FileNotFoundError(f"Metrics artifact not found at {metrics_path}")

        data = json.loads(metrics_path.read_text(encoding="utf-8"))
        with self._lock:
            self._metrics = data
        return dict(data)

    def predict(self, subject: str, message: str, category: Optional[str] = None) -> PredictResponse:
        start_time = time.perf_counter()

        with self._lock:
            pipeline = self._pipeline
            model_version = self._model_version

        if pipeline is None or model_version is None:
            raise ModelNotLoadedError("ML model artifact is not loaded.")

        settings = get_settings()
        combined = combine_ticket_text(subject, message)

        proba = pipeline.predict_proba([combined])[0]
        classes = list(pipeline.classes_)
        neg_index = classes.index(1) if 1 in classes else len(classes) - 1
        negative_probability = round(float(proba[neg_index]), 4)

        if negative_probability >= settings.sentiment_negative_threshold:
            sentiment = "negative"
        elif negative_probability >= settings.sentiment_neutral_threshold:
            sentiment = "neutral"
        else:
            sentiment = "positive"

        urgency_keywords = (
            self._extract_urgency_keywords(
                pipeline=pipeline,
                combined_text=combined,
                limit=settings.top_keywords_limit,
            )
            if sentiment != "positive"
            else []
        )

        latency_ms = max(0, int(round((time.perf_counter() - start_time) * 1000)))

        return PredictResponse(
            sentiment=sentiment,
            negative_probability=negative_probability,
            urgency_keywords=urgency_keywords,
            model_version=model_version,
            latency_ms=latency_ms,
        )

    @staticmethod
    def _extract_urgency_keywords(pipeline: Any, combined_text: str, limit: int = 5) -> List[str]:
        vectorizer = pipeline.named_steps.get("tfidf")
        classifier = pipeline.named_steps.get("clf")
        if vectorizer is None or classifier is None or not hasattr(classifier, "coef_"):
            return []

        tfidf_matrix = vectorizer.transform([combined_text])
        if tfidf_matrix.nnz == 0:
            return []

        feature_names = vectorizer.get_feature_names_out()
        coefs = classifier.coef_[0]

        indices = tfidf_matrix.indices
        values = tfidf_matrix.data

        contributions = []
        for idx, val in zip(indices, values):
            score = float(val * coefs[idx])
            if score > 0:
                contributions.append((score, str(feature_names[idx])))

        contributions.sort(key=lambda item: item[0], reverse=True)
        return [term for _, term in contributions[:limit]]


predictor = TicketPredictor()
