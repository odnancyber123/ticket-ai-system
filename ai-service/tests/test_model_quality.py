import json
import pandas as pd

from app.core.config import get_settings
from app.ml.predictor import predictor


def test_dataset_integrity_no_nulls_and_balanced_classes() -> None:
    settings = get_settings()
    dataset_path = settings.resolve_path(settings.dataset_path)
    df = pd.read_csv(dataset_path)

    assert len(df) >= 200
    assert not df[["subject", "message", "category", "label"]].isnull().any().any()

    combined = (df["subject"].astype(str).str.strip().str.lower() + " " + df["message"].astype(str).str.strip().str.lower())
    assert combined.nunique() == len(df), "Dataset contains duplicate combined texts."

    counts = df["label"].value_counts().to_dict()
    assert set(counts.keys()) == {0, 1}
    ratio = min(counts[0], counts[1]) / max(counts[0], counts[1])
    assert ratio >= 0.80, f"Dataset classes are imbalanced: {counts}"


def test_trained_model_meets_minimum_recall_and_f1_gate() -> None:
    settings = get_settings()
    metrics_path = settings.resolve_path(settings.metrics_artifact_path)
    assert metrics_path.exists(), "metrics.json must exist after training."

    metrics = json.loads(metrics_path.read_text(encoding="utf-8"))
    assert metrics["recall_negative"] >= settings.min_required_recall, (
        f"Recall {metrics['recall_negative']} < {settings.min_required_recall}"
    )
    assert metrics["f1_negative"] >= settings.min_required_f1, (
        f"F1 {metrics['f1_negative']} < {settings.min_required_f1}"
    )


def test_prediction_is_deterministic() -> None:
    first = predictor.predict(
        subject="Saldo terpotong dua kali",
        message="Transaksi gagal namun saldo sudah terpotong di rekening bank.",
        category="billing",
    )
    second = predictor.predict(
        subject="Saldo terpotong dua kali",
        message="Transaksi gagal namun saldo sudah terpotong di rekening bank.",
        category="billing",
    )

    assert first.negative_probability == second.negative_probability
    assert first.sentiment == second.sentiment
    assert first.urgency_keywords == second.urgency_keywords
