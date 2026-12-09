<?php

namespace App\Filament\Widgets\Concerns;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

trait InteractsWithTicketMetrics
{
    /**
     * @return list<TicketStatus>
     */
    protected function openStatuses(): array
    {
        return [TicketStatus::Open, TicketStatus::Triaged, TicketStatus::InProgress];
    }

    protected function periodDays(): int
    {
        return (int) ($this->pageFilters['period'] ?? 30);
    }

    protected function periodStart(): Carbon
    {
        return Carbon::now()->subDays($this->periodDays() - 1)->startOfDay();
    }

    protected function previousPeriodStart(): Carbon
    {
        return $this->periodStart()->subDays($this->periodDays());
    }

    protected function visibleTickets(): Builder
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return Ticket::query()->whereRaw('1 = 0');
        }

        return Ticket::query()->visibleTo($user);
    }

    /**
     * @return Collection<int, Ticket>
     */
    protected function ticketsCreatedBetween(Carbon $from, ?Carbon $until = null): Collection
    {
        return $this->visibleTickets()
            ->where('created_at', '>=', $from)
            ->when($until, fn (Builder $query) => $query->where('created_at', '<', $until))
            ->get(['id', 'status', 'created_at']);
    }

    /**
     * @return Collection<int, Ticket>
     */
    protected function ticketsResolvedBetween(Carbon $from, ?Carbon $until = null): Collection
    {
        return $this->visibleTickets()
            ->where('status', TicketStatus::Resolved)
            ->where('updated_at', '>=', $from)
            ->when($until, fn (Builder $query) => $query->where('updated_at', '<', $until))
            ->get(['id', 'status', 'updated_at']);
    }

    /**
     * @return list<string>
     */
    protected function dayKeys(): array
    {
        $start = $this->periodStart();

        return collect(range(0, $this->periodDays() - 1))
            ->map(fn (int $offset): string => $start->copy()->addDays($offset)->toDateString())
            ->all();
    }

    /**
     * @param  Collection<int, Carbon>  $timestamps
     * @return list<int>
     */
    protected function countPerDay(Collection $timestamps): array
    {
        $counts = $timestamps->countBy(fn (CarbonInterface $timestamp): string => $timestamp->toDateString());

        return array_map(
            fn (string $day): int => (int) ($counts[$day] ?? 0),
            $this->dayKeys(),
        );
    }

    /**
     * Minutes from ticket creation until each ticket first reached the given status.
     *
     * @param  Collection<int, Ticket>  $tickets
     * @return Collection<int, array{created_at: Carbon, minutes: float}>
     */
    protected function elapsedMinutesUntil(Collection $tickets, TicketStatus $status): Collection
    {
        $reachedAt = TicketActivity::query()
            ->where('event', 'status_changed')
            ->where('properties->to', $status->value)
            ->whereIn('ticket_id', $tickets->pluck('id')->all())
            ->get(['ticket_id', 'created_at'])
            ->groupBy('ticket_id')
            ->map(fn (Collection $activities): CarbonInterface => $activities->min('created_at'));

        return $tickets
            ->filter(fn (Ticket $ticket): bool => $reachedAt->has($ticket->id))
            ->map(fn (Ticket $ticket): array => [
                'created_at' => $ticket->created_at,
                'minutes' => $ticket->created_at->diffInMinutes($reachedAt[$ticket->id], true),
            ])
            ->values();
    }

    /**
     * @param  Collection<int, array{created_at: Carbon, minutes: float}>  $durations
     * @return list<float>
     */
    protected function averageMinutesPerDay(Collection $durations): array
    {
        $byDay = $durations->groupBy(fn (array $duration): string => $duration['created_at']->toDateString());

        return array_map(
            fn (string $day): float => isset($byDay[$day]) ? round((float) $byDay[$day]->avg('minutes'), 1) : 0.0,
            $this->dayKeys(),
        );
    }

    protected function formatMinutes(?float $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        $total = (int) round($minutes);
        $hours = intdiv($total, 60);
        $remainder = $total % 60;

        if ($hours === 0) {
            return __('filament/widgets.duration.minutes', ['minutes' => $remainder]);
        }

        return __('filament/widgets.duration.hours_minutes', ['hours' => $hours, 'minutes' => $remainder]);
    }

    /**
     * @param  Collection<int, float|int>  $values
     */
    protected function averageOf(Collection $values): ?float
    {
        return $values->isEmpty() ? null : (float) $values->avg();
    }

    protected function percentageChange(float $current, float $previous): float
    {
        if ($previous == 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    protected function withTrend(Stat $stat, float $change, bool $higherIsBetter = true): Stat
    {
        $isUp = $change >= 0;
        $isGood = $isUp === $higherIsBetter;

        return $stat
            ->description(number_format(abs($change), 1).'%')
            ->descriptionIcon($isUp ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->descriptionColor($isGood ? 'success' : 'danger');
    }
}
