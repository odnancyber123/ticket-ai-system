<?php

namespace Tests\Unit;

use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use App\Enums\TicketPriority;
use App\Services\AI\FallbackKeywordScorer;
use App\Services\AI\PriorityMapper;
use Tests\TestCase;

class FallbackKeywordScorerTest extends TestCase
{
    public function test_critical_keywords_produce_high_or_critical_priority_with_fallback_source(): void
    {
        $scorer = new FallbackKeywordScorer(new PriorityMapper);

        $result = $scorer->score(
            subject: 'Penipuan saldo terpotong dua kali',
            message: 'Pembayaran gagal tetapi saldo terpotong dua kali, ini sangat mengecewakan!'
        );

        $this->assertSame(AnalysisSource::FALLBACK_RULE, $result->source);
        $this->assertSame(SentimentLabel::NEGATIVE, $result->sentiment);
        $this->assertContains($result->assignedPriority, [TicketPriority::HIGH, TicketPriority::CRITICAL]);
        $this->assertGreaterThanOrEqual(0.65, $result->negativeProbability);
        $this->assertNotEmpty($result->urgencyKeywords);
    }

    public function test_positive_or_neutral_text_produces_low_priority(): void
    {
        $scorer = new FallbackKeywordScorer(new PriorityMapper);

        $result = $scorer->score(
            subject: 'Terima kasih atas bantuan cepatnya',
            message: 'Aplikasi berjalan lancar, barang sampai tepat waktu dan kemasan sangat rapi.'
        );

        $this->assertSame(AnalysisSource::FALLBACK_RULE, $result->source);
        $this->assertSame(TicketPriority::LOW, $result->assignedPriority);
        $this->assertLessThan(0.40, $result->negativeProbability);
    }
}
