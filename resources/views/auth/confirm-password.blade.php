<x-guest-layout>
    {{-- Icon --}}
    <div class="flex justify-center mb-5">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center">
            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
    </div>

    <h2 class="text-base font-extrabold text-gray-900 text-center mb-1">{{ __('Zone sécurisée') }}</h2>
    <p class="text-xs text-gray-500 text-center mb-6">
        {{ __('Confirmez votre mot de passe pour continuer vers cette section.') }}
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="mb-5">
            <label for="password" class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1.5">
                {{ __('Mot de passe') }}
            </label>
            <input id="password"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   class="w-full px-4 py-2.5 text-sm rounded-xl border border-gray-200 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition
                          @error('password') border-red-400 bg-red-50 @enderror">
            @error('password')
                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="w-full py-2.5 text-sm font-bold text-white rounded-xl transition-colors"
                style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); box-shadow: 0 4px 12px rgba(37,99,235,0.25);">
            {{ __('Confirmer') }}
        </button>
    </form>
</x-guest-layout>
