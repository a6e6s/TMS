<?php

namespace App\Filament\Widgets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Widgets\Concerns\InteractsWithTicketMetrics;
use App\Models\TicketActivity;
use Filament\Widgets\Widget;

class ActivityFeedWidget extends Widget
{
    use InteractsWithTicketMetrics;

    protected string $view = 'filament.widgets.activity-feed';

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 3];

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $activities = TicketActivity::query()
            ->whereIn('ticket_id', $this->visibleTickets()->select('id'))
            ->latest('created_at')
            ->limit(6)
            ->get();

        return [
            'viewAllUrl' => TicketResource::getUrl(),
            'items' => $activities->map(fn (TicketActivity $activity): array => [
                'message' => $this->message($activity),
                'time' => $activity->created_at->diffForHumans(),
                'color' => $this->color($activity),
            ])->all(),
        ];
    }

    private function message(TicketActivity $activity): string
    {
        $ticket = $activity->ticket_id;
        $properties = $activity->properties ?? [];

        return match ($activity->event) {
            'ticket_created' => __('filament/widgets.activity.created', ['ticket' => $ticket]),
            'status_changed' => __('filament/widgets.activity.status_changed', [
                'ticket' => $ticket,
                'value' => TicketStatus::tryFrom((string) ($properties['to'] ?? ''))?->getLabel() ?? ($properties['to'] ?? ''),
            ]),
            'priority_changed' => __('filament/widgets.activity.priority_changed', [
                'ticket' => $ticket,
                'value' => TicketPriority::tryFrom((string) ($properties['to'] ?? ''))?->getLabel() ?? ($properties['to'] ?? ''),
            ]),
            default => __('filament/widgets.activity.updated', ['ticket' => $ticket]),
        };
    }

    private function color(TicketActivity $activity): string
    {
        return match (true) {
            $activity->event === 'ticket_created' => '#7c3aed',
            $activity->event === 'status_changed' && ($activity->properties['to'] ?? null) === TicketStatus::Resolved->value => '#10b981',
            $activity->event === 'status_changed' => '#f59e0b',
            default => '#94a3b8',
        };
    }
}
