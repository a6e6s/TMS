<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ __('filament/widgets.source_apps.heading') }}
        </x-slot>

        <x-slot name="headerEnd">
            <a href="{{ $viewAllUrl }}" class="text-sm font-medium text-primary-600 hover:underline">
                {{ __('filament/widgets.view_all') }} &rarr;
            </a>
        </x-slot>

        <div class="space-y-5">
            @forelse ($apps as $app)
                <div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-medium text-gray-950 dark:text-white">{{ $app['name'] }}</span>
                        <span class="tabular-nums text-gray-950 dark:text-white">
                            {{ $app['count'] }}
                            <span class="ms-1 text-gray-500 dark:text-gray-400">{{ $app['percent'] }}%</span>
                        </span>
                    </div>

                    <div class="mt-2 h-2 rounded-full bg-gray-100 dark:bg-white/10">
                        <div
                            class="h-2 rounded-full"
                            style="width: {{ $app['percent'] }}%; background: linear-gradient(90deg, #7c3aed, #a78bfa);"
                        ></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('filament/widgets.empty') }}</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
