@props(['title', 'value', 'icon', 'color' => 'blue', 'link' => null, 'trend' => null, 'trendColor' => 'green'])

<div
    class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-start justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
    <div class="z-10">
        <p class="text-sm font-medium text-gray-500 uppercase tracking-wider mb-1">{{ $title }}</p>
        <h3 class="text-2xl font-bold text-gray-900">{{ $value }}</h3>

        @if($trend)
            <div class="flex items-center mt-2">
                <span class="text-xs font-bold text-{{ $trendColor }}-600 bg-{{ $trendColor }}-50 px-2 py-0.5 rounded-full">
                    {{ $trend }}
                </span>
            </div>
        @endif

        @if($link)
            <a href="{{ $link }}" class="absolute inset-0 z-20 focus:outline-none">
                <span class="sr-only">{{ __('Voir les détails') }}</span>
            </a>
        @endif
    </div>

    <div
        class="p-3 bg-{{ $color }}-50 rounded-lg text-{{ $color }}-600 group-hover:bg-{{ $color }}-100 transition-colors z-10">
        {{ $icon }}
    </div>

    <!-- Decorative background circle -->
    <div
        class="absolute -right-6 -bottom-6 w-24 h-24 bg-{{ $color }}-50 rounded-full opacity-50 group-hover:scale-110 transition-transform duration-300">
    </div>
</div>
