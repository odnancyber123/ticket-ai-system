<?php

return [
    'service_url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8001'),
    'api_key' => env('AI_SERVICE_API_KEY', ''),
    'timeout' => (int) env('AI_SERVICE_TIMEOUT', 5),
    'connect_timeout' => (int) env('AI_SERVICE_CONNECT_TIMEOUT', 2),
    'retry_times' => (int) env('AI_SERVICE_RETRY_TIMES', 2),
    'retry_sleep_ms' => (int) env('AI_SERVICE_RETRY_SLEEP_MS', 200),

    'thresholds' => [
        'critical' => (float) env('AI_THRESHOLD_CRITICAL', 0.85),
        'high' => (float) env('AI_THRESHOLD_HIGH', 0.65),
        'medium' => (float) env('AI_THRESHOLD_MEDIUM', 0.40),
    ],

    'prediction_cache' => [
        'enabled' => filter_var(env('AI_PREDICTION_CACHE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'ttl' => (int) env('AI_PREDICTION_CACHE_TTL', 300),
        'version_key' => 'ai:model_version:current',
        'default_version' => env('AI_MODEL_DEFAULT_VERSION', 'tfidf-logreg-v1.0.0'),
    ],

    'dashboard_cache_ttl' => (int) env('DASHBOARD_CACHE_TTL', 60),
    'dashboard_cache_key' => 'dashboard:metrics:v1',

    'rate_limits' => [
        'ticket_create' => (int) env('RATE_LIMIT_TICKET_CREATE', 5),
        'reanalyze' => (int) env('RATE_LIMIT_REANALYZE', 3),
        'api_status' => (int) env('RATE_LIMIT_API_STATUS', 30),
        'login' => (int) env('RATE_LIMIT_LOGIN', 10),
    ],

    'polling' => [
        'interval_ms' => (int) env('TICKET_POLL_INTERVAL_MS', 2000),
        'max_attempts' => (int) env('TICKET_POLL_MAX_ATTEMPTS', 15),
    ],

    'pagination' => [
        'per_page' => (int) env('TICKETS_PER_PAGE', 15),
    ],

    'fallback_model_version' => 'fallback-keyword-v1',

    /*
    |--------------------------------------------------------------------------
    | Fallback Keyword Weights (Indonesian)
    |--------------------------------------------------------------------------
    | Used by FallbackKeywordScorer when ai-service is unreachable or returns
    | 5xx after queue retries are exhausted. Weights are additive and capped
    | at 0.9900 to produce a deterministic negative_probability.
    */
    'fallback_keywords' => [
        // Critical / High financial & security signals
        'saldo terpotong' => 0.55,
        'terpotong dua kali' => 0.55,
        'penipuan' => 0.55,
        'diretas' => 0.55,
        'akun terkunci' => 0.50,
        'diblokir' => 0.45,
        'saldo hilang' => 0.55,
        'tagihan ganda' => 0.50,
        'menyetrum' => 0.55,
        'berbahaya' => 0.50,
        'data bocor' => 0.55,
        'transaksi gagal' => 0.40,
        'pembayaran gagal' => 0.40,
        'refund belum masuk' => 0.45,
        'paket hilang' => 0.45,
        'mati total' => 0.45,
        'server error' => 0.40,
        'error 500' => 0.40,

        // Medium / General negative signals
        'kecewa' => 0.28,
        'mengecewakan' => 0.30,
        'gagal' => 0.25,
        'error' => 0.25,
        'rusak' => 0.30,
        'cacat' => 0.30,
        'pecah' => 0.30,
        'hilang' => 0.28,
        'terlambat' => 0.25,
        'lambat' => 0.20,
        'macet' => 0.22,
        'crash' => 0.28,
        'buruk' => 0.28,
        'parah' => 0.25,
        'salah' => 0.20,
        'ditolak' => 0.25,
        'belum dibayar' => 0.25,
        'belum kembali' => 0.25,
        'terkunci' => 0.30,
        'palsu' => 0.35,
        'kedaluwarsa' => 0.35,
        'komplain' => 0.20,
        'frustrasi' => 0.28,
        'tidak bisa' => 0.22,
        'tidak berfungsi' => 0.30,
    ],
];
