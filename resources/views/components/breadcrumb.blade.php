@props(['items' => [], 'homeUrl' => null])

<nav class="libertas-breadcrumb-nav d-flex justify-content-center justify-content-sm-end w-100" aria-label="Breadcrumb">
    <ol class="libertas-breadcrumb-list list-unstyled d-inline-flex align-items-center flex-wrap justify-content-center justify-content-sm-end gap-2 mb-0">
        <li class="d-inline-flex align-items-center">
            <a href="{{ $homeUrl ?? route('dashboard') }}"
                class="libertas-breadcrumb-link d-inline-flex align-items-center gap-2 text-decoration-none">
                <svg class="libertas-breadcrumb-home-icon" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                    viewBox="0 0 20 20">
                    <path
                        d="m19.707 9.293-2-2-7-7a1 1 0 0 0-1.414 0l-7 7-2 2a1 1 0 0 0 1.414 1.414L2 10.414V18a2 2 0 0 0 2 2h3a1 1 0 0 0 1-1v-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v4a1 1 0 0 0 1 1h3a2 2 0 0 0 2-2v-7.586l.293.293a1 1 0 0 0 1.414-1.414Z" />
                </svg>
                <span>{{ __('Accueil') }}</span>
            </a>
        </li>
        @foreach($items as $item)
            <li class="d-inline-flex align-items-center">
                <div class="d-inline-flex align-items-center gap-2">
                    <svg class="libertas-breadcrumb-separator" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        fill="none" viewBox="0 0 6 10">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m1 9 4-4-4-4" />
                    </svg>
                    @if(isset($item['url']) && $item['url'])
                        <a href="{{ $item['url'] }}"
                            class="libertas-breadcrumb-link text-decoration-none">{{ $item['label'] }}</a>
                    @else
                        <span class="libertas-breadcrumb-current">{{ $item['label'] }}</span>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</nav>
