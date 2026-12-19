# TicketAI — Intelligent Customer Support Prioritization System

TicketAI is a decoupled, production-oriented customer support ticketing system that automatically detects negative sentiment in Indonesian customer reviews and complaints, calculates urgency probability using a Scikit-Learn NLP pipeline, assigns SLA-aware ticket priorities, and supports Human-in-the-Loop (HITL) manual overrides with full auditability.

## Architecture Overview

The system separates web application concerns from machine learning inference into two independent services:

```text
Browser (Blade + Tailwind CSS + Lucide SVG Icons)
        |
        | HTTP / Session Auth / CSRF / Rate Limiting / CSP
        v
Laravel Web Application (web-laravel/)
  - Thin Controllers & FormRequests
  - Single-Responsibility Actions & Query Services
  - Async Queue Jobs (ShouldBeUnique + Retry + Fallback)
  - Strict Eloquent Models, Policies (RBAC), Backed Enums
        |                               |
        | MySQL 8+ (Transactions,       | Internal REST JSON
        | Locks, Composite Indexes)     | Header: X-Internal-Api-Key
        v                               v
   MySQL Database              FastAPI AI Service (ai-service/)
                                 - Constant-Time API Key Auth
                                 - Sliding-Window Rate Limiter
                                 - Thread-Safe Predictor (RLock)
                                 - TF-IDF (1,2) + Logistic Regression
```

## Key Capabilities

### Intelligent Classification & Explainability
- **Indonesian NLP Pipeline:** Deterministic text preprocessing that removes URLs, HTML, and noise while explicitly preserving Indonesian negation words (`tidak`, `belum`, `gagal`, `bukan`, `jangan`).
- **Explainable Predictions:** Extracts top contributing positive-weight n-gram features (`urgency_keywords`) alongside `negative_probability` (`0.0000` - `1.0000`) and inference `latency_ms`.
- **Configurable Priority Thresholds:** Priority mapping (`critical`, `high`, `medium`, `low`) and automatic escalation rules are driven entirely by `.env` and `config/ai.php`.
- **AI Performance Monitoring:** Admin panel displays live service health, Accuracy, Precision, Recall, F1-Score, 2x2 Confusion Matrix, priority distribution, bulk fallback re-analysis, and zero-downtime model reload.

### Reliability, Concurrency & Data Integrity
- **Graceful Degradation (Zero Downtime):** When `ai-service` is unreachable or fails after queue retries, `AnalyzeTicketJob::failed()` automatically runs `FallbackKeywordScorer` so tickets never stall in `pending_ai`.
- **Idempotent Ticket Creation:** Frontend submit locking combined with a UUID `idempotency_key`, unique database index, and `Cache::lock` prevents duplicate tickets on double-submit.
- **Race Condition Protection:** Uses `DB::transaction()`, `lockForUpdate()`, `ShouldBeUnique`, optimistic locking (`lock_version`), and `is_manually_overridden` guards so late AI jobs never overwrite manual CS/Admin decisions.
- **Append-Only Auditability:** `ticket_analyses` and `ticket_audit_logs` enforce immutability at the model level; `tickets` supports `SoftDeletes`.

### Security & Performance
- **OWASP Mitigations:** Policy-based RBAC (`customer`, `agent`, `admin`), CSRF tokens, strict Blade output escaping, parameterized Eloquent queries, explicit `$fillable` attributes, HTTP security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Content-Security-Policy`, `Referrer-Policy`), constant-time `X-Internal-Api-Key` verification, and CSV formula injection neutralization on export.
- **Caching & Query Optimization:** SHA-256 text-hash prediction caching per model version, cached dashboard KPI metrics with automatic invalidation on ticket mutations, composite database indexes, and `Model::shouldBeStrict()` to eliminate N+1 queries.

## User Roles (RBAC)

| Role | Capabilities | Restrictions |
| :--- | :--- | :--- |
| **Customer** (`customer`) | Register, sign in, submit tickets, view own ticket list and detail, track live AI analysis status via polling. | Cannot view other customers' tickets (`403`), override priorities, export CSV, or access AI Monitor. |
| **CS Agent** (`agent`) | View all tickets sorted by priority rank (descending) and age (ascending), filter/search, update ticket status, perform Manual Override with mandatory audit reason, export filtered CSV. | Cannot access Admin AI Monitor, trigger bulk fallback re-analysis, or reload the ML model. |
| **Admin** (`admin`) | Full CS Agent access plus Admin AI Monitor (`/admin/ai-monitor`), model evaluation metrics, bulk fallback re-analysis, and thread-safe model reload. | All ticket mutations are recorded in append-only audit logs. |

## Repository Structure

```text
ticket-ai-system/
├── ai-service/                 # Python FastAPI + Scikit-Learn inference service
│   ├── app/
│   │   ├── api/v1/             # /health, /predict, /metrics, /reload endpoints
│   │   ├── core/               # Settings, API key security, rate limiter
│   │   ├── ml/                 # Preprocessor, trainer, thread-safe predictor
│   │   └── schemas/            # Pydantic v2 request/response contracts
│   ├── artifacts/              # Trained .joblib model and metrics.json (generated)
│   ├── data/                   # Labeled Indonesian ticket dataset (CSV)
│   └── tests/                  # Pytest API & ML quality gate suite
├── web-laravel/                # Laravel 13 web application
│   ├── app/
│   │   ├── Actions/Tickets/    # Create, ProcessAnalysis, Override, UpdateStatus, Reanalyze
│   │   ├── Contracts/          # TicketClassifierInterface
│   │   ├── DTOs/               # Readonly data transfer objects
│   │   ├── Enums/              # Backed Enums (Role, Category, Priority, Status, Sentiment, Source)
│   │   ├── Http/               # Thin Controllers, FormRequests, Security & Role Middlewares
│   │   ├── Jobs/               # AnalyzeTicketJob (ShouldBeUnique + Fallback)
│   │   ├── Models/             # Strict Eloquent models
│   │   ├── Policies/           # TicketPolicy
│   │   ├── Queries/            # DashboardMetricsQuery, TicketIndexQuery
│   │   └── Services/           # FastApiTicketClassifier, FallbackKeywordScorer, PriorityMapper, CsvSanitizer
│   ├── config/ai.php           # Centralized AI, cache, threshold, and rate-limit configuration
│   ├── database/               # Migrations, factories, and realistic seeder
│   ├── resources/views/        # Responsive Blade views and Lucide SVG icon component
│   └── tests/                  # PHPUnit Unit and Feature test suites
└── README.md
```

## Prerequisites

- **PHP** >= 8.3 and **Composer** >= 2.x
- **Python** >= 3.11 (tested on 3.13)
- **Node.js** >= 20 and **npm**
- **MySQL** >= 8.0

## Local Setup

### 1. Database Preparation
Create the MySQL database:

```sql
CREATE DATABASE ticket_ai_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Configure and Train `ai-service`

```bash
cd ai-service
python -m venv .venv
```

Activate the virtual environment:
- **Windows (PowerShell):** `.\.venv\Scripts\Activate.ps1`
- **Linux / macOS:** `source .venv/bin/activate`

Install dependencies, configure environment variables, and train the model:

```bash
python -m pip install -r requirements.txt
cp .env.example .env
# Edit .env and set a strong INTERNAL_API_KEY
python -m app.ml.trainer
```

### 3. Configure and Migrate `web-laravel`

```bash
cd ../web-laravel
composer install
cp .env.example .env
php artisan key:generate
```

Edit `web-laravel/.env` and ensure:
- `DB_*` matches your MySQL credentials (`DB_DATABASE=ticket_ai_db`).
- `AI_SERVICE_API_KEY` matches `INTERNAL_API_KEY` in `ai-service/.env`.

Run migrations, seed demo data, and build frontend assets:

```bash
php artisan migrate:fresh --seed
npm install
npm run build
```

## Running the System Locally

Start the three processes in separate terminals:

1. **AI Service (Port 8001):**
   ```bash
   cd ai-service
   python -m uvicorn app.main:app --host 127.0.0.1 --port 8001
   ```
2. **Laravel Queue Worker:**
   ```bash
   cd web-laravel
   php artisan queue:work --tries=3 --sleep=1
   ```
3. **Laravel Web Server (Port 8000):**
   ```bash
   cd web-laravel
   php artisan serve --port=8000
   ```

Open `http://127.0.0.1:8000` in your browser.

### Local Demo Accounts

All seeded demo accounts use the password `Password123!`:

- **Admin:** `admin@ticketai.test`
- **CS Agent:** `agent@ticketai.test`
- **Customer:** `customer@ticketai.test`

## Running Automated Tests

### AI Service (Pytest — API & ML Quality Gate)

```bash
cd ai-service
python -m pytest -v
```

Verifies health checks, API key enforcement, negative/positive classification, payload validation, confusion matrix metrics, thread-safe reload, rate limiting (`429`), dataset integrity, minimum Recall (`>= 0.80`) and F1 (`>= 0.75`) gates, and deterministic inference.

### Web Application (PHPUnit & Laravel Pint)

```bash
cd web-laravel
php artisan test
php vendor/bin/pint --test
```

Covers unit tests (`PriorityMapper`, `FallbackKeywordScorer`, `CsvSanitizer`) and feature tests (Auth/RBAC, idempotent ticket creation, AI classification + prediction cache + fallback recovery, late AI job vs manual override race condition, optimistic locking, XSS escaping, security headers, rate limiting, dashboard cache invalidation, zero N+1 strict mode, live polling JSON contract, and CSV formula sanitization).

## Internal AI Service API Endpoints

Base URL: `http://127.0.0.1:8001/api/v1`

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | None | Service readiness and loaded model version |
| `POST` | `/predict` | `X-Internal-Api-Key` | Predict sentiment, negative probability, and urgency keywords |
| `GET` | `/metrics` | `X-Internal-Api-Key` | Return model evaluation metrics and 2x2 confusion matrix |
| `POST` | `/reload` | `X-Internal-Api-Key` | Thread-safe reload of `.joblib` and `metrics.json` without restart |
