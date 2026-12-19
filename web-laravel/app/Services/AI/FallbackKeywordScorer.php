<?php

namespace App\Services\AI;

use App\DTOs\TicketAnalysisResult;
use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;

class FallbackKeywordScorer
{
    public function __construct(
        private readonly PriorityMapper $priorityMapper,
    ) {}

    public function score(string $subject, string $message, ?string $errorNote = null): TicketAnalysisResult
    {
        $start = hrtime(true);
        $normalized = mb_strtolower(trim($subject.' '.$message));

        /** @var array<string, float|int> $keywords */
        $keywords = config('ai.fallback_keywords', []);

        $totalWeight = 0.0;
        $matched = [];

        foreach ($keywords as $phrase => $weight) {
            $needle = mb_strtolower((string) $phrase);
            if ($needle !== '' && str_contains($normalized, $needle)) {
                $totalWeight += (float) $weight;
                $matched[$needle] = (float) $weight;
            }
        }

        arsort($matched);
        $topKeywords = array_slice(array_keys($matched), 0, 5);

        $probability = round(min(0.9900, max(0.0500, $totalWeight)), 4);
        $priority = $this->priorityMapper->mapPriority($probability);

        $sentiment = match (true) {
            $probability >= 0.50 => SentimentLabel::NEGATIVE,
            $probability >= 0.35 => SentimentLabel::NEUTRAL,
            default => SentimentLabel::POSITIVE,
        };

        $latencyMs = (int) round((hrtime(true) - $start) / 1_000_000);

        return new TicketAnalysisResult(
            source: AnalysisSource::FALLBACK_RULE,
            sentiment: $sentiment,
            negativeProbability: $probability,
            assignedPriority: $priority,
            urgencyKeywords: $topKeywords,
            modelVersion: (string) config('ai.fallback_model_version', 'fallback-keyword-v1'),
            latencyMs: max(0, $latencyMs),
            notes: $errorNote !== null
                ? mb_substr($errorNote, 0, 250)
                : 'Layanan AI sedang tidak tersedia; diproses dengan Fallback Keyword Scorer.',
        );
    }
}
