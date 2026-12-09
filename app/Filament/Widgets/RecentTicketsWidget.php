<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Widgets\Concerns\InteractsWithTicketMetrics;
use App\Models\Ticket;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentTicketsWidget extends TableWidget
{
    use InteractsWithTicketMetrics;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 6];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('filament/widgets.recent_tickets.heading'))
            ->query(fn () => $this->visibleTickets()->latest('created_at')->limit(5))
            ->columns([
                TextColumn::make('id')
                    ->label(__('filament/widgets.recent_tickets.columns.id'))
                    ->prefix('#'),
                TextColumn::make('title')
                    ->label(__('filament/widgets.recent_tickets.columns.title'))
                    ->limit(40),
                TextColumn::make('status')
                    ->label(__('filament/widgets.recent_tickets.columns.status'))
                    ->badge(),
                TextColumn::make('priority')
                    ->label(__('filament/widgets.recent_tickets.columns.priority'))
                    ->badge(),
                TextColumn::make('created_at')
                    ->label(__('filament/widgets.recent_tickets.columns.created_at'))
                    ->since(),
            ])
            ->recordUrl(fn (Ticket $record): string => TicketResource::getUrl('view', ['record' => $record]))
            ->paginated(false);
    }
}
