<?php

namespace App\DTOs;

use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use App\Enums\TicketPriority;

readonly class TicketAnalysisResult
{
    /**
     * @param  list<string>  $urgencyKeywords
     */
    public function __construct(
        public AnalysisSource $source,
        public SentimentLabel $sentiment,
        public float $negativeProbability,
        public TicketPriority $assignedPriority,
        public array $urgencyKeywords,
        public string $modelVersion,
        public int $latencyMs,
        public ?string $notes = null,
    ) {}
}
