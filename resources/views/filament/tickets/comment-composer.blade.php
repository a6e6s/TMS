<form wire:submit="postComment" class="space-y-3 p-4">
    {{ $composer }}

    <div class="flex justify-end">
        <x-filament::button type="submit" icon="heroicon-m-paper-airplane" icon-position="after">
            {{ __('filament/resources/tickets.comments.send') }}
        </x-filament::button>
    </div>
</form>
