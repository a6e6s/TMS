<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithTicketMetrics;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class TicketsOverviewChart extends ChartWidget
{
    use InteractsWithTicketMetrics;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 6];

    protected ?string $maxHeight = '320px';

    public function getHeading(): string
    {
        return __('filament/widgets.overview.heading');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $start = $this->periodStart();
        $created = $this->ticketsCreatedBetween($start);
        $resolved = $this->ticketsResolvedBetween($start);
        $openStatuses = $this->openStatuses();

        $openCreated = $created->filter(fn ($ticket): bool => in_array($ticket->status, $openStatuses, true));

        return [
            'datasets' => [
                $this->dataset(__('filament/widgets.overview.total'), $this->countPerDay($created->pluck('created_at')), '#7c3aed', 'rgba(124, 58, 237, 0.12)'),
                $this->dataset(__('filament/widgets.overview.resolved'), $this->countPerDay($resolved->pluck('updated_at')), '#10b981', 'rgba(16, 185, 129, 0.08)'),
                $this->dataset(__('filament/widgets.overview.open'), $this->countPerDay($openCreated->pluck('created_at')), '#f97316', 'rgba(249, 115, 22, 0.08)'),
            ],
            'labels' => array_map(
                fn (string $day): string => Carbon::parse($day)->translatedFormat('M j'),
                $this->dayKeys(),
            ),
        ];
    }

    /**
     * @param  list<int>  $data
     * @return array<string, mixed>
     */
    private function dataset(string $label, array $data, string $color, string $background): array
    {
        return [
            'label' => $label,
            'data' => $data,
            'borderColor' => $color,
            'backgroundColor' => $background,
            'pointBackgroundColor' => $color,
            'fill' => true,
            'tension' => 0.4,
        ];
    }
}
