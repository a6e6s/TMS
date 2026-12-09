<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ __('filament/widgets.performance.heading') }}
        </x-slot>

        <div class="space-y-6">
            <div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600 dark:text-gray-300">{{ __('filament/widgets.performance.resolution_rate') }}</span>
                    <span class="font-semibold tabular-nums text-gray-950 dark:text-white">{{ $resolutionRate }}%</span>
                </div>
                <div class="mt-2 h-2 rounded-full bg-gray-100 dark:bg-white/10">
                    <div class="h-2 rounded-full" style="width: {{ $resolutionRate }}%; background: #10b981;"></div>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-4">
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('filament/widgets.performance.first_response') }}</dt>
                    <dd class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $firstResponse }}</dd>
                </div>
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('filament/widgets.performance.resolution_time') }}</dt>
                    <dd class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $resolutionTime }}</dd>
                </div>
            </dl>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
