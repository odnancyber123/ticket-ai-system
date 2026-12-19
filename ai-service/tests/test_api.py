from fastapi.testclient import TestClient

from app.core.config import Settings, get_settings
from app.main import app


def test_health_endpoint_returns_ok_and_model_status(client: TestClient) -> None:
    response = client.get("/api/v1/health")
    assert response.status_code == 200
    body = response.json()
    assert body["status"] == "ok"
    assert body["model_loaded"] is True
    assert isinstance(body["model_version"], str) and len(body["model_version"]) > 0


def test_predict_requires_valid_internal_api_key(client: TestClient) -> None:
    payload = {
        "subject": "Saldo terpotong",
        "message": "Saldo saya terpotong dua kali saat transaksi.",
        "category": "billing",
    }

    resp_missing = client.post("/api/v1/predict", json=payload)
    assert resp_missing.status_code == 401

    resp_wrong = client.post(
        "/api/v1/predict",
        json=payload,
        headers={"X-Internal-Api-Key": "invalid-secret-key"},
    )
    assert resp_wrong.status_code == 401


def test_predict_negative_complaint_returns_high_probability_and_keywords(
    client: TestClient, auth_headers: dict[str, str]
) -> None:
    payload = {
        "subject": "Saldo terpotong dua kali",
        "message": "Saldo terpotong dua kali tapi transaksi gagal dan belum kembali sampai sekarang.",
        "category": "billing",
    }
    response = client.post("/api/v1/predict", json=payload, headers=auth_headers)
    assert response.status_code == 200
    body = response.json()
    assert body["sentiment"] == "negative"
    assert body["negative_probability"] >= 0.65
    assert isinstance(body["urgency_keywords"], list)
    assert len(body["urgency_keywords"]) >= 1
    assert isinstance(body["latency_ms"], int) and body["latency_ms"] >= 0


def test_predict_positive_review_returns_low_probability(
    client: TestClient, auth_headers: dict[str, str]
) -> None:
    payload = {
        "subject": "Pengiriman sangat memuaskan",
        "message": "Aplikasi lancar, barang cepat sampai dan rapi. Terima kasih banyak atas pelayanannya.",
        "category": "delivery",
    }
    response = client.post("/api/v1/predict", json=payload, headers=auth_headers)
    assert response.status_code == 200
    body = response.json()
    assert body["negative_probability"] < 0.40
    assert body["sentiment"] in ("positive", "neutral")


def test_predict_rejects_empty_and_oversized_payload(
    client: TestClient, auth_headers: dict[str, str]
) -> None:
    resp_empty = client.post(
        "/api/v1/predict",
        json={"subject": "   ", "message": "   "},
        headers=auth_headers,
    )
    assert resp_empty.status_code == 422

    oversized_message = "a" * 5100
    resp_oversized = client.post(
        "/api/v1/predict",
        json={"subject": "Test oversized", "message": oversized_message},
        headers=auth_headers,
    )
    assert resp_oversized.status_code == 422


def test_metrics_endpoint_returns_valid_confusion_matrix(
    client: TestClient, auth_headers: dict[str, str]
) -> None:
    response = client.get("/api/v1/metrics", headers=auth_headers)
    assert response.status_code == 200
    body = response.json()
    for field in (
        "model_version",
        "trained_at",
        "dataset_size",
        "train_size",
        "test_size",
        "accuracy",
        "precision_negative",
        "recall_negative",
        "f1_negative",
        "confusion_matrix",
    ):
        assert field in body

    cm = body["confusion_matrix"]
    assert set(cm.keys()) == {"tn", "fp", "fn", "tp"}
    assert cm["tn"] + cm["fp"] + cm["fn"] + cm["tp"] == body["test_size"]


def test_reload_endpoint_thread_safe(
    client: TestClient, auth_headers: dict[str, str]
) -> None:
    reload_resp = client.post("/api/v1/reload", headers=auth_headers)
    assert reload_resp.status_code == 200
    assert reload_resp.json()["reloaded"] is True

    predict_resp = client.post(
        "/api/v1/predict",
        json={
            "subject": "Akun terkunci mendadak",
            "message": "Akun saya tiba tiba terkunci dan gagal login berulang kali.",
            "category": "account",
        },
        headers=auth_headers,
    )
    assert predict_resp.status_code == 200
    assert predict_resp.json()["sentiment"] == "negative"


def test_rate_limit_exceeded_returns_429(
    client: TestClient, auth_headers: dict[str, str]
) -> None:
    base_settings = get_settings()
    limited_settings = Settings(
        **{
            **base_settings.model_dump(),
            "rate_limit_per_minute": 2,
        }
    )

    app.dependency_overrides[get_settings] = lambda: limited_settings
    try:
        payload = {
            "subject": "Cek rate limit",
            "message": "Aplikasi berjalan lancar dan sangat baik untuk kebutuhan harian.",
            "category": "general",
        }
        r1 = client.post("/api/v1/predict", json=payload, headers=auth_headers)
        r2 = client.post("/api/v1/predict", json=payload, headers=auth_headers)
        r3 = client.post("/api/v1/predict", json=payload, headers=auth_headers)

        assert r1.status_code == 200
        assert r2.status_code == 200
        assert r3.status_code == 429
    finally:
        app.dependency_overrides.pop(get_settings, None)
