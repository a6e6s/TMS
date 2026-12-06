<?php

namespace App\Filament\Resources\Tickets\RelationManagers;

use App\Enums\CommentAuthorType;
use App\Models\Comment;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    /** @var array<string, mixed> */
    public array $commentData = [];

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('filament/resources/tickets.comments.title');
    }

    protected static function getModelLabel(): ?string
    {
        return __('filament/resources/tickets.comments.title');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('filament/resources/tickets.comments.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('body')
                    ->label(__('filament/resources/tickets.comments.fields.body'))
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
                FileUpload::make('attachments')
                    ->label(__('filament/resources/tickets.fields.attachments'))
                    ->multiple()
                    ->maxFiles(5)
                    ->maxSize(2048)
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'application/pdf'])
                    ->disk('local')
                    ->directory('tickets/comment-attachments')
                    ->visibility('private')
                    ->columnSpanFull(),
                Toggle::make('is_internal')
                    ->label(__('filament/resources/tickets.comments.fields.is_internal'))
                    ->helperText(__('filament/resources/tickets.comments.internal_help'))
                    ->default(false),
            ]);
    }

    /**
     * Inline composer rendered above the list; the same fields power the edit action.
     */
    public function commentForm(Schema $schema): Schema
    {
        return $this->form($schema)->statePath('commentData');
    }

    public function postComment(): void
    {
        $data = $this->getSchema('commentForm')->getState();

        $this->getOwnerRecord()->comments()->create([
            'body' => $data['body'],
            'attachments' => $data['attachments'] ?? null,
            'is_internal' => (bool) ($data['is_internal'] ?? false),
            'author_id' => auth()->id(),
            'author_type' => CommentAuthorType::Staff->value,
        ]);

        $this->getSchema('commentForm')->fill();

        Notification::make()
            ->title(__('filament/resources/tickets.messages.comment_posted'))
            ->success()
            ->send();
    }

    public function composer(): View
    {
        return view('filament.tickets.comment-composer', [
            'composer' => $this->getSchema('commentForm'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->header(fn (): View => $this->composer())
            ->defaultSort('created_at', 'desc')
            ->recordTitleAttribute('body')
            ->columns([
                IconColumn::make('is_internal')
                    ->label(__('filament/resources/tickets.comments.fields.visibility'))
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedLockClosed)
                    ->falseIcon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->trueColor('warning')
                    ->falseColor('success'),
                TextColumn::make('body')
                    ->label(__('filament/resources/tickets.comments.fields.body'))
                    ->limit(120)
                    ->wrap(),
                TextColumn::make('author_label')
                    ->label(__('filament/resources/tickets.comments.fields.author'))
                    ->state(fn (Comment $record): string => match ($record->author_type) {
                        CommentAuthorType::Client => __('filament/resources/tickets.comments.authors.reporter'),
                        CommentAuthorType::System => __('filament/resources/tickets.comments.authors.system'),
                        default => $record->author_id === null ? '—' : $record->author->name,
                    }),
                TextColumn::make('created_at')
                    ->label(__('filament/resources/tickets.fields.created_at'))
                    ->dateTime(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
