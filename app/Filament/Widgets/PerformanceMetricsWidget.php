<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Filament\Widgets\Concerns\InteractsWithTicketMetrics;
use Filament\Widgets\Widget;

class PerformanceMetricsWidget extends Widget
{
    use InteractsWithTicketMetrics;

    protected string $view = 'filament.widgets.performance-metrics';

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 3];

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $created = $this->ticketsCreatedBetween($this->periodStart());
        $resolvedCount = $created->filter(fn ($ticket): bool => $ticket->status === TicketStatus::Resolved)->count();

        $resolutionRate = $created->isEmpty() ? 0.0 : round($resolvedCount / $created->count() * 100, 1);

        $firstResponse = $this->averageOf($this->elapsedMinutesUntil($created, TicketStatus::Triaged)->pluck('minutes'));
        $resolutionTime = $this->averageOf($this->elapsedMinutesUntil($created, TicketStatus::Resolved)->pluck('minutes'));

        return [
            'resolutionRate' => $resolutionRate,
            'firstResponse' => $this->formatMinutes($firstResponse),
            'resolutionTime' => $this->formatMinutes($resolutionTime),
        ];
    }
}
