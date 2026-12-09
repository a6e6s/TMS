<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ __('filament/widgets.activity.heading') }}
        </x-slot>

        <ol class="space-y-4">
            @forelse ($items as $item)
                <li class="flex gap-3">
                    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $item['color'] }};"></span>
                    <div class="min-w-0">
                        <p class="text-sm text-gray-950 dark:text-white">{{ $item['message'] }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item['time'] }}</p>
                    </div>
                </li>
            @empty
                <li class="text-sm text-gray-500 dark:text-gray-400">{{ __('filament/widgets.empty') }}</li>
            @endforelse
        </ol>
    </x-filament::section>
</x-filament-widgets::widget>
