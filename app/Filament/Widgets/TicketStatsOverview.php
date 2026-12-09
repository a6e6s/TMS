<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Filament\Widgets\Concerns\InteractsWithTicketMetrics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TicketStatsOverview extends StatsOverviewWidget
{
    use InteractsWithTicketMetrics;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $start = $this->periodStart();
        $previousStart = $this->previousPeriodStart();

        $created = $this->ticketsCreatedBetween($start);
        $createdBefore = $this->ticketsCreatedBetween($previousStart, $start);

        $resolved = $this->ticketsResolvedBetween($start);
        $resolvedBefore = $this->ticketsResolvedBetween($previousStart, $start);

        $durations = $this->elapsedMinutesUntil($created, TicketStatus::Triaged);
        $durationsBefore = $this->elapsedMinutesUntil($this->ticketsCreatedBetween($previousStart, $start), TicketStatus::Triaged);

        $openStatuses = $this->openStatuses();
        $openCount = $this->visibleTickets()->whereIn('status', $openStatuses)->count();
        $openCreated = $created->filter(fn ($ticket): bool => in_array($ticket->status, $openStatuses, true));

        $averageResponse = $this->averageOf($durations->pluck('minutes'));
        $averageResponseBefore = $this->averageOf($durationsBefore->pluck('minutes')) ?? 0.0;

        return [
            $this->withTrend(
                Stat::make(__('filament/widgets.tickets.total'), $created->count())
                    ->icon(Heroicon::Ticket)
                    ->color('primary')
                    ->chart($this->countPerDay($created->pluck('created_at'))),
                $this->percentageChange($created->count(), $createdBefore->count()),
            ),
            $this->withTrend(
                Stat::make(__('filament/widgets.tickets.resolved'), $resolved->count())
                    ->icon(Heroicon::CheckCircle)
                    ->color('success')
                    ->chart($this->countPerDay($resolved->pluck('updated_at'))),
                $this->percentageChange($resolved->count(), $resolvedBefore->count()),
            ),
            Stat::make(__('filament/widgets.tickets.open'), $openCount)
                ->icon(Heroicon::ChartPie)
                ->color('warning')
                ->chart($this->countPerDay($openCreated->pluck('created_at'))),
            $this->withTrend(
                Stat::make(__('filament/widgets.tickets.average_response_time'), $this->formatMinutes($averageResponse))
                    ->icon(Heroicon::Clock)
                    ->color('primary')
                    ->chart($this->averageMinutesPerDay($durations)),
                $this->percentageChange($averageResponse ?? 0.0, $averageResponseBefore),
                higherIsBetter: false,
            ),
        ];
    }
}
