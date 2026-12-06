<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Tickets\RelationManagers\CommentsRelationManager;
use App\Filament\Resources\Tickets\TicketResource;
use App\Jobs\PushTicketToPmsJob;
use App\Jobs\TriageTicketJob;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Services\Pms\Dto\PmsTaskDraft;
use App\Services\Pms\PmsConnectorInterface;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    public function content(Schema $schema): Schema
    {
        $record = $this->getRecord();
        $sideBySide = [];

        if (CommentsRelationManager::canViewForRecord($record, static::class)) {
            $sideBySide[] = Livewire::make(CommentsRelationManager::class, [
                ...$this->getRelationManagerLivewireData(),
                ...CommentsRelationManager::getDefaultProperties(),
            ]);
        }

        if (ActivitiesRelationManager::canViewForRecord($record, static::class)) {
            $sideBySide[] = Livewire::make(ActivitiesRelationManager::class, [
                ...$this->getRelationManagerLivewireData(),
                ...ActivitiesRelationManager::getDefaultProperties(),
            ]);
        }

        $components = [$this->getInfolistContentComponent()];

        if ($sideBySide !== []) {
            $components[] = Grid::make(['default' => 1, 'xl' => 2])
                ->schema($sideBySide)
                ->columnSpanFull();
        }

        return $schema
            ->components([
                ...$components,
                $this->getRelationManagersContentComponent(),
            ]);
    }

    /**
     * Comments and activities are rendered side by side by content(), so they are excluded here.
     */
    public function getRelationManagers(): array
    {
        $rendered = [CommentsRelationManager::class, ActivitiesRelationManager::class];

        return array_values(array_filter(
            parent::getRelationManagers(),
            fn(mixed $manager): bool => ! in_array($manager, $rendered, true),
        ));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('changeStatus')
                ->label(__('filament/resources/tickets.actions.change_status'))
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('primary')
                ->visible(fn(): bool => $this->canChangeStatus())
                ->schema([
                    Select::make('status')
                        ->label(__('filament/resources/tickets.fields.status'))
                        ->options(fn(): array => $this->statusTransitionOptions())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $ticket = $this->getRecord();

                    if (! $ticket instanceof Ticket) {
                        return;
                    }

                    try {
                        $ticket->update(['status' => $data['status']]);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title(__('filament/resources/tickets.messages.status_change_failed'))
                            ->body(collect($exception->errors())->flatten()->first())
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('filament/resources/tickets.messages.status_updated'))
                        ->success()
                        ->send();
                }),
            Action::make('applyAiPriority')
                ->label(__('filament/resources/tickets.ai.apply_priority'))
                ->icon(Heroicon::OutlinedSparkles)
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn(): bool => $this->canApplyAiPriority())
                ->action(function (): void {
                    $ticket = $this->getRecord();

                    if (! $ticket instanceof Ticket || $ticket->ai_priority === null) {
                        return;
                    }

                    $from = $ticket->priority;
                    $to = $ticket->ai_priority;

                    $ticket->update(['priority' => $to]);

                    TicketActivity::record($ticket, 'ai_priority_applied', [
                        'from' => $from->value,
                        'to' => $to->value,
                        'confidence' => $ticket->ai_confidence,
                        'by_staff' => true,
                    ]);

                    Notification::make()
                        ->title(__('filament/resources/tickets.ai.priority_applied'))
                        ->success()
                        ->send();
                }),
            Action::make('rerunAiTriage')
                ->label(__('filament/resources/tickets.ai.rerun'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn(): bool => (bool) config('ai.triage.enabled'))
                ->action(function (): void {
                    $ticket = $this->getRecord();

                    if (! $ticket instanceof Ticket) {
                        return;
                    }

                    TriageTicketJob::dispatch($ticket->getKey());

                    Notification::make()
                        ->title(__('filament/resources/tickets.ai.queued'))
                        ->success()
                        ->send();
                }),
            Action::make('pushToPms')
                ->label(__('filament/resources/tickets.pms.push_action'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('primary')
                ->modalHeading(__('filament/resources/tickets.pms.push_modal_heading'))
                ->modalDescription(__('filament/resources/tickets.pms.push_modal_description'))
                ->modalSubmitActionLabel(__('filament/resources/tickets.pms.push_action'))
                ->schema([
                    Grid::make(1)->schema([
                        TextInput::make('title')
                            ->label(__('filament/resources/tickets.fields.title'))
                            ->required()
                            ->columnSpanFull()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label(__('filament/resources/tickets.fields.description'))
                            ->rows(8)
                            ->columnSpanFull(),
                        Select::make('priority')
                            ->label(__('filament/resources/tickets.fields.priority'))
                            ->options(TicketPriority::class)
                            ->required(),
                        DatePicker::make('due_date')
                            ->label(__('filament/resources/tickets.pms.due_date'))
                            ->native(false),
                    ])->columns(2),
                ])
                ->fillForm(fn(): array => $this->pmsDraftFormData())
                ->visible(fn(): bool => $this->canPushToPms())
                ->action(function (array $data): void {
                    $ticket = $this->getRecord();

                    if (! $ticket instanceof Ticket) {
                        return;
                    }

                    PushTicketToPmsJob::dispatch(
                        $ticket->getKey(),
                        (string) config('pms.default_provider'),
                        new PmsTaskDraft(
                            title: $data['title'],
                            description: $data['description'] ?: null,
                            priority: $data['priority'] instanceof TicketPriority
                                ? $data['priority']
                                : TicketPriority::from($data['priority']),
                            dueDate: filled($data['due_date'] ?? null)
                                ? CarbonImmutable::parse($data['due_date'], 'UTC')
                                : null,
                        ),
                    );

                    Notification::make()
                        ->title(__('filament/resources/tickets.pms.queued'))
                        ->success()
                        ->send();
                }),
            EditAction::make(),
        ];
    }

    private function canChangeStatus(): bool
    {
        $ticket = $this->getRecord();

        return $ticket instanceof Ticket && $ticket->status->allowedTransitions() !== [];
    }

    /**
     * @return array<string, string>
     */
    private function statusTransitionOptions(): array
    {
        $ticket = $this->getRecord();

        if (! $ticket instanceof Ticket) {
            return [];
        }

        return collect($ticket->status->allowedTransitions())
            ->mapWithKeys(fn(TicketStatus $status): array => [$status->value => $status->getLabel()])
            ->all();
    }

    private function canApplyAiPriority(): bool
    {
        $ticket = $this->getRecord();

        return $ticket instanceof Ticket
            && $ticket->ai_priority instanceof TicketPriority
            && $ticket->ai_priority !== $ticket->priority;
    }

    /**
     * @return array<string, string>
     */
    private function pmsDraftFormData(): array
    {
        $ticket = $this->getRecord();

        if (! $ticket instanceof Ticket) {
            return [];
        }

        $draft = app(PmsConnectorInterface::class)->draftTask($ticket);

        return [
            'title' => $draft->title,
            'description' => $draft->description ?? '',
            'priority' => $draft->priority->value,
        ];
    }

    private function canPushToPms(): bool
    {
        $ticket = $this->getRecord();

        if (! $ticket instanceof Ticket || $ticket->status === TicketStatus::Closed) {
            return false;
        }

        return ! $ticket->projectSyncs()
            ->where('pms_provider', (string) config('pms.default_provider'))
            ->whereNotNull('external_task_id')
            ->exists();
    }
}
