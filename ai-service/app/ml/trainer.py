import json
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Dict

import joblib
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, confusion_matrix, f1_score, precision_score, recall_score
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline

from app.core.config import Settings, get_settings
from app.ml.preprocessor import combine_ticket_text, preprocess_text


def build_pipeline() -> Pipeline:
    return Pipeline(
        steps=[
            (
                "tfidf",
                TfidfVectorizer(
                    preprocessor=preprocess_text,
                    ngram_range=(1, 2),
                    sublinear_tf=True,
                    min_df=1,
                    max_features=5000,
                ),
            ),
            (
                "clf",
                LogisticRegression(
                    class_weight="balanced",
                    C=1.5,
                    max_iter=1000,
                    random_state=42,
                ),
            ),
        ]
    )


def train_and_save_model(settings: Settings | None = None) -> Dict[str, Any]:
    cfg = settings or get_settings()
    dataset_path = cfg.resolve_path(cfg.dataset_path)
    model_path = cfg.resolve_path(cfg.model_artifact_path)
    metrics_path = cfg.resolve_path(cfg.metrics_artifact_path)

    if not dataset_path.exists():
        raise FileNotFoundError(f"Dataset file not found at {dataset_path}")

    df = pd.read_csv(dataset_path)
    required_cols = {"subject", "message", "category", "label"}
    if not required_cols.issubset(df.columns):
        raise ValueError(f"Dataset missing required columns: {required_cols - set(df.columns)}")

    if df[["subject", "message", "label"]].isnull().any().any():
        raise ValueError("Dataset contains null values in required columns.")

    df["combined_text"] = [
        combine_ticket_text(str(s), str(m)) for s, m in zip(df["subject"], df["message"])
    ]
    df["label"] = df["label"].astype(int)

    X = df["combined_text"]
    y = df["label"]

    X_train, X_test, y_train, y_test = train_test_split(
        X,
        y,
        test_size=0.20,
        stratify=y,
        random_state=42,
    )

    pipeline = build_pipeline()
    pipeline.fit(X_train, y_train)

    y_pred = pipeline.predict(X_test)
    tn, fp, fn, tp = confusion_matrix(y_test, y_pred, labels=[0, 1]).ravel()

    trained_at = datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
    metrics: Dict[str, Any] = {
        "model_version": cfg.model_version,
        "trained_at": trained_at,
        "dataset_size": int(len(df)),
        "train_size": int(len(X_train)),
        "test_size": int(len(X_test)),
        "accuracy": round(float(accuracy_score(y_test, y_pred)), 4),
        "precision_negative": round(float(precision_score(y_test, y_pred, pos_label=1, zero_division=0)), 4),
        "recall_negative": round(float(recall_score(y_test, y_pred, pos_label=1, zero_division=0)), 4),
        "f1_negative": round(float(f1_score(y_test, y_pred, pos_label=1, zero_division=0)), 4),
        "confusion_matrix": {
            "tn": int(tn),
            "fp": int(fp),
            "fn": int(fn),
            "tp": int(tp),
        },
    }

    model_path.parent.mkdir(parents=True, exist_ok=True)
    metrics_path.parent.mkdir(parents=True, exist_ok=True)

    artifact_payload = {
        "pipeline": pipeline,
        "model_version": cfg.model_version,
        "trained_at": trained_at,
    }

    tmp_model_path = Path(f"{model_path}.tmp")
    joblib.dump(artifact_payload, tmp_model_path)
    tmp_model_path.replace(model_path)

    tmp_metrics_path = Path(f"{metrics_path}.tmp")
    tmp_metrics_path.write_text(json.dumps(metrics, indent=2), encoding="utf-8")
    tmp_metrics_path.replace(metrics_path)

    return metrics


if __name__ == "__main__":
    result = train_and_save_model()
    print(json.dumps(result, indent=2))
