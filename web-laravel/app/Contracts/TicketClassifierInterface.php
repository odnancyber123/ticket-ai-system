<?php

namespace App\Contracts;

use App\DTOs\TicketAnalysisResult;

interface TicketClassifierInterface
{
    public function classify(string $subject, string $message, ?string $category = null): TicketAnalysisResult;

    /**
     * @return array{online: bool, status: string, model_loaded: bool, model_version: ?string}
     */
    public function health(): array;

    /**
     * @return array<string, mixed>|null
     */
    public function metrics(): ?array;

    /**
     * @return array{reloaded: bool, model_version: ?string, message: string}
     */
    public function reloadModel(): array;
}
