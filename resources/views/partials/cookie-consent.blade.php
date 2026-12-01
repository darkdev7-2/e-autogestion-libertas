<div x-data="{ 
    show: !localStorage.getItem('cookie_consent'),
    accept() {
        localStorage.setItem('cookie_consent', 'accepted');
        this.show = false;
    },
    decline() {
        localStorage.setItem('cookie_consent', 'declined');
        this.show = false;
    }
}" x-show="show" x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="translate-x-full opacity-0" x-transition:enter-end="translate-x-0 opacity-100"
    x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0 opacity-100"
    x-transition:leave-end="translate-x-full opacity-0" class="fixed bottom-0 right-0 m-6 z-50 max-w-sm w-full"
    style="display: none;">

    <div class="bg-white rounded-lg shadow-2xl p-6 relative overflow-hidden"
        style="border: 1px solid #e7ebf5;">
        <!-- Vertical Bar Indicator -->
        <div class="absolute left-0 top-0 bottom-0 w-2" style="background-color: #f26d4a;"></div>

        <div class="pl-4">
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 rounded-full" style="background-color: #eef2ff; color: #2f55d4;">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-lg" style="color: #111827;">{{ __('Cookies & Données') }}</h3>
                </div>
                <!-- Close Button (X) -->
                <button @click="decline" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>

            <p class="text-sm leading-relaxed mb-6" style="color: #667089;">
                {{ __('Nous utilisons des cookies pour améliorer votre expérience et analyser notre trafic. En continuant, vous acceptez notre utilisation des données.') }}
            </p>

            <div class="flex flex-col gap-3">
                <button @click="accept"
                    class="w-full text-white font-bold py-3 px-4 rounded transition shadow-lg hover:shadow-xl text-sm uppercase tracking-wide"
                    style="background: linear-gradient(135deg, #2f55d4 0%, #2446b7 100%);">
                    {{ __('Accepter et Continuer') }}
                </button>
                <div class="flex gap-3">
                    <button @click="decline"
                        class="w-1/2 font-semibold py-2 px-4 rounded transition text-sm"
                        style="background-color: #eef2ff; color: #2f55d4;">
                        {{ __('Refuser') }}
                    </button>
                    <a href="{{ route('public.privacy') }}"
                        class="w-1/2 flex items-center justify-center font-medium text-sm transition underline"
                        style="color: #d95a3c;">
                        {{ __('En savoir plus') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
