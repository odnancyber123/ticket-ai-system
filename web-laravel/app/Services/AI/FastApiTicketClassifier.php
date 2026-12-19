<?php

namespace App\Services\AI;

use App\Contracts\TicketClassifierInterface;
use App\DTOs\TicketAnalysisResult;
use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FastApiTicketClassifier implements TicketClassifierInterface
{
    public function __construct(
        private readonly PriorityMapper $priorityMapper,
    ) {}

    public function classify(string $subject, string $message, ?string $category = null): TicketAnalysisResult
    {
        $cacheEnabled = (bool) config('ai.prediction_cache.enabled', true);
        $cacheTtl = (int) config('ai.prediction_cache.ttl', 300);
        $modelVersion = $this->currentModelVersion();

        $normalizedText = mb_strtolower(trim($subject.' '.$message));
        $cacheKey = sprintf('ai:pred:%s:%s', $modelVersion, hash('sha256', $normalizedText));

        if ($cacheEnabled && Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['sentiment'], $cached['negative_probability'], $cached['model_version'])) {
                return $this->hydrateResult($cached);
            }
        }

        $response = $this->httpClient()
            ->withHeaders(['X-Request-Id' => (string) Str::uuid()])
            ->retry(
                (int) config('ai.retry_times', 2),
                (int) config('ai.retry_sleep_ms', 200),
                throw: false,
            )
            ->post('/api/v1/predict', [
                'subject' => $subject,
                'message' => $message,
                'category' => $category,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(sprintf(
                'AI service returned HTTP %d during prediction.',
                $response->status()
            ));
        }

        $payload = $response->json();
        $this->validatePayload($payload);

        $returnedVersion = (string) $payload['model_version'];
        Cache::put(
            (string) config('ai.prediction_cache.version_key', 'ai:model_version:current'),
            $returnedVersion,
            now()->addHours(12)
        );

        if ($cacheEnabled) {
            $versionedKey = sprintf('ai:pred:%s:%s', $returnedVersion, hash('sha256', $normalizedText));
            Cache::put($versionedKey, $payload, $cacheTtl);
            if ($versionedKey !== $cacheKey) {
                Cache::put($cacheKey, $payload, $cacheTtl);
            }
        }

        return $this->hydrateResult($payload);
    }

    public function health(): array
    {
        try {
            $response = Http::baseUrl((string) config('ai.service_url'))
                ->acceptJson()
                ->connectTimeout((int) config('ai.connect_timeout', 2))
                ->timeout((int) config('ai.timeout', 5))
                ->get('/api/v1/health');

            if (! $response->successful()) {
                return [
                    'online' => false,
                    'status' => 'degraded',
                    'model_loaded' => false,
                    'model_version' => null,
                ];
            }

            $data = $response->json();

            return [
                'online' => true,
                'status' => (string) ($data['status'] ?? 'ok'),
                'model_loaded' => (bool) ($data['model_loaded'] ?? false),
                'model_version' => isset($data['model_version']) ? (string) $data['model_version'] : null,
            ];
        } catch (Throwable) {
            return [
                'online' => false,
                'status' => 'offline',
                'model_loaded' => false,
                'model_version' => null,
            ];
        }
    }

    public function metrics(): ?array
    {
        try {
            $response = $this->httpClient()
                ->withHeaders(['X-Request-Id' => (string) Str::uuid()])
                ->get('/api/v1/metrics');

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();

            return is_array($data) ? $data : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function reloadModel(): array
    {
        try {
            $response = $this->httpClient()
                ->withHeaders(['X-Request-Id' => (string) Str::uuid()])
                ->post('/api/v1/reload');

            if (! $response->successful()) {
                return [
                    'reloaded' => false,
                    'model_version' => null,
                    'message' => 'Gagal memuat ulang model AI (HTTP '.$response->status().').',
                ];
            }

            $data = $response->json();
            $version = isset($data['model_version']) ? (string) $data['model_version'] : null;

            if ($version !== null) {
                Cache::put(
                    (string) config('ai.prediction_cache.version_key', 'ai:model_version:current'),
                    $version,
                    now()->addHours(12)
                );
            }

            return [
                'reloaded' => (bool) ($data['reloaded'] ?? true),
                'model_version' => $version,
                'message' => 'Model AI berhasil dimuat ulang tanpa downtime.',
            ];
        } catch (Throwable) {
            return [
                'reloaded' => false,
                'model_version' => null,
                'message' => 'Layanan AI tidak dapat dijangkau saat mencoba reload model.',
            ];
        }
    }

    private function httpClient(): PendingRequest
    {
        return Http::baseUrl((string) config('ai.service_url'))
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'X-Internal-Api-Key' => (string) config('ai.api_key'),
            ])
            ->connectTimeout((int) config('ai.connect_timeout', 2))
            ->timeout((int) config('ai.timeout', 5));
    }

    private function currentModelVersion(): string
    {
        return (string) Cache::get(
            (string) config('ai.prediction_cache.version_key', 'ai:model_version:current'),
            (string) config('ai.prediction_cache.default_version', 'tfidf-logreg-v1.0.0')
        );
    }

    private function validatePayload(mixed $payload): void
    {
        if (! is_array($payload)) {
            throw new RuntimeException('AI service returned non-JSON payload.');
        }

        $sentiment = $payload['sentiment'] ?? null;
        $probability = $payload['negative_probability'] ?? null;
        $keywords = $payload['urgency_keywords'] ?? null;
        $modelVersion = $payload['model_version'] ?? null;

        if (! is_string($sentiment) || SentimentLabel::tryFrom($sentiment) === null) {
            throw new RuntimeException('AI service returned invalid sentiment value.');
        }

        if (! is_numeric($probability) || (float) $probability < 0.0 || (float) $probability > 1.0) {
            throw new RuntimeException('AI service returned out-of-range probability.');
        }

        if (! is_array($keywords)) {
            throw new RuntimeException('AI service returned invalid urgency_keywords.');
        }

        if (! is_string($modelVersion) || trim($modelVersion) === '') {
            throw new RuntimeException('AI service returned invalid model_version.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hydrateResult(array $payload): TicketAnalysisResult
    {
        $probability = round((float) $payload['negative_probability'], 4);
        $priority = $this->priorityMapper->mapPriority($probability);
        $keywords = array_values(array_map(
            static fn (mixed $item): string => (string) $item,
            (array) ($payload['urgency_keywords'] ?? [])
        ));

        return new TicketAnalysisResult(
            source: AnalysisSource::ML_MODEL,
            sentiment: SentimentLabel::from((string) $payload['sentiment']),
            negativeProbability: $probability,
            assignedPriority: $priority,
            urgencyKeywords: $keywords,
            modelVersion: (string) $payload['model_version'],
            latencyMs: max(0, (int) ($payload['latency_ms'] ?? 0)),
            notes: null,
        );
    }
}
