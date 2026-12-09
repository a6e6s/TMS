<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SourceApps\SourceAppResource;
use App\Filament\Widgets\Concerns\InteractsWithTicketMetrics;
use App\Models\SourceApp;
use Filament\Widgets\Widget;

class TopSourceAppsWidget extends Widget
{
    use InteractsWithTicketMetrics;

    protected string $view = 'filament.widgets.top-source-apps';

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 3];

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $tickets = $this->visibleTickets()->where('created_at', '>=', $this->periodStart());

        $total = (clone $tickets)->count();

        $rows = (clone $tickets)
            ->selectRaw('source_app_id, count(*) as ticket_count')
            ->groupBy('source_app_id')
            ->orderByDesc('ticket_count')
            ->limit(5)
            ->get();

        $names = SourceApp::query()
            ->whereIn('id', $rows->pluck('source_app_id')->filter()->all())
            ->pluck('name', 'id');

        return [
            'viewAllUrl' => SourceAppResource::getUrl(),
            'apps' => $rows->map(fn ($row): array => [
                'name' => $row->source_app_id === null
                    ? __('filament/widgets.source_apps.manual')
                    : ($names[$row->source_app_id] ?? '—'),
                'count' => (int) $row->ticket_count,
                'percent' => $total > 0 ? round($row->ticket_count / $total * 100, 1) : 0.0,
            ])->all(),
        ];
    }
}
