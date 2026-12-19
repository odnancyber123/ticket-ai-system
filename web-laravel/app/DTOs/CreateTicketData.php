<?php

namespace App\DTOs;

use App\Enums\TicketCategory;

readonly class CreateTicketData
{
    public function __construct(
        public int $userId,
        public string $idempotencyKey,
        public TicketCategory $category,
        public string $subject,
        public string $message,
    ) {}
}
