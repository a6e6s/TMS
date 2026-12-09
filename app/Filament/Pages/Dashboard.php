<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ActivityFeedWidget;
use App\Filament\Widgets\PerformanceMetricsWidget;
use App\Filament\Widgets\RecentTicketsWidget;
use App\Filament\Widgets\TicketsOverviewChart;
use App\Filament\Widgets\TicketStatsOverview;
use App\Filament\Widgets\TicketStatusChart;
use App\Filament\Widgets\TopSourceAppsWidget;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')
                ->label(__('filament/widgets.period.label'))
                ->options([
                    7 => __('filament/widgets.period.last_7_days'),
                    30 => __('filament/widgets.period.last_30_days'),
                    90 => __('filament/widgets.period.last_90_days'),
                ])
                ->default(30)
                ->selectablePlaceholder(false)
                ->live(),
        ]);
    }

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            TicketStatsOverview::class,
            TicketsOverviewChart::class,
            TicketStatusChart::class,
            TopSourceAppsWidget::class,
            RecentTicketsWidget::class,
            PerformanceMetricsWidget::class,
            ActivityFeedWidget::class,
        ];
    }

    /**
     * @return int | array<string, ?int>
     */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'md' => 2, 'xl' => 12];
    }
}
