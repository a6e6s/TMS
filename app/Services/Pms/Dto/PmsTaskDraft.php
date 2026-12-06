<?php

namespace App\Services\Pms\Dto;

use App\Enums\TicketPriority;
use Carbon\CarbonImmutable;

readonly class PmsTaskDraft
{
    public function __construct(
        public string $title,
        public ?string $description,
        public TicketPriority $priority,
        public ?CarbonImmutable $dueDate = null,
    ) {}
}
