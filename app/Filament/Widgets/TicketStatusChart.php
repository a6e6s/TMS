<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Filament\Widgets\Concerns\InteractsWithTicketMetrics;
use Filament\Widgets\DoughnutChartWidget;

class TicketStatusChart extends DoughnutChartWidget
{
    use InteractsWithTicketMetrics;

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 3];

    protected ?string $maxHeight = '320px';

    public function getHeading(): string
    {
        return __('filament/widgets.status.heading');
    }

    protected function getData(): array
    {
        $counts = $this->ticketsCreatedBetween($this->periodStart())
            ->countBy(fn ($ticket): string => $ticket->status->value);

        $statuses = array_values(array_filter(
            TicketStatus::cases(),
            fn (TicketStatus $status): bool => ($counts[$status->value] ?? 0) > 0,
        ));

        return [
            'datasets' => [
                [
                    'data' => array_map(fn (TicketStatus $status): int => $counts[$status->value], $statuses),
                    'backgroundColor' => array_map(fn (TicketStatus $status): string => $this->color($status), $statuses),
                ],
            ],
            'labels' => array_map(fn (TicketStatus $status): string => $status->getLabel(), $statuses),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ];
    }

    private function color(TicketStatus $status): string
    {
        return match ($status) {
            TicketStatus::Open => '#3b82f6',
            TicketStatus::Triaged => '#f59e0b',
            TicketStatus::PushedToPms => '#64748b',
            TicketStatus::InProgress => '#7c3aed',
            TicketStatus::Resolved => '#10b981',
            TicketStatus::Closed => '#94a3b8',
        };
    }
}
