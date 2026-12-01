@extends('layouts.admin')

@section('title', __('Rapport des Paiements'))

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">{{ __('Rapport des Paiements') }}</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div
            class="px-8 py-6 bg-gradient-to-r from-yellow-50 to-white border-b border-yellow-100 flex items-start justify-between">
            <div>
                <h3 class="font-bold text-yellow-900 text-xl">{{ __('Configuration du Rapport') }}</h3>
                <p class="text-sm text-yellow-600 mt-1">{{ __('Exportez les transactions financières sur une période donnée.') }}</p>
            </div>
            <div class="p-2 bg-yellow-100 rounded-lg">
                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                    </path>
                </svg>
            </div>
        </div>

        <form action="{{ route('admin.reports.generate') }}" method="POST" class="p-8">
            @csrf
            <input type="hidden" name="report_type" value="payments">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                <!-- Column 1: Période & Provider -->
                <div class="space-y-6">
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                </path>
                            </svg>
                            {{ __('Période des Transactions') }}
                        </h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="relative">
                                <label
                                    class="absolute -top-2 left-2 inline-block bg-white px-1 text-xs font-medium text-gray-500">{{ __('Du') }}</label>
                                <input type="date" name="date_from"
                                    class="block w-full rounded-md border-0 py-2.5 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-yellow-600 sm:text-sm sm:leading-6">
                            </div>
                            <div class="relative">
                                <label
                                    class="absolute -top-2 left-2 inline-block bg-white px-1 text-xs font-medium text-gray-500">{{ __('Au') }}</label>
                                <input type="date" name="date_to"
                                    class="block w-full rounded-md border-0 py-2.5 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-yellow-600 sm:text-sm sm:leading-6">
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z">
                                </path>
                            </svg>
                            {{ __('Passerelle') }}
                        </h4>
                        <input type="hidden" name="provider" value="fedapay">
                        <div class="rounded-md ring-1 ring-inset ring-gray-300 bg-gray-50 px-4 py-3">
                            <div class="text-sm font-semibold text-gray-900">{{ __('FedaPay') }}</div>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach([__('MTN Mobile Money'), __('Moov Money'), __('Carte de crédit')] as $method)
                                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-200">{{ $method }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Column 2: Client & Format -->
                <div class="space-y-6">
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            {{ __('Filtrage Client (Payer)') }}
                        </h4>
                        <input type="text" name="client_name"
                            class="block w-full rounded-md border-0 py-2.5 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-yellow-600 sm:text-sm sm:leading-6"
                            placeholder="{{ __('Rechercher par nom...') }}">
                    </div>

                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                            </svg>
                            {{ __('Format de sortie') }}
                        </h4>
                        <div class="grid grid-cols-2 gap-4">
                            <label
                                class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none ring-1 ring-yellow-600 border-transparent">
                                <input type="radio" name="format" value="excel" class="sr-only" checked>
                                <span class="flex flex-1">
                                    <span class="flex flex-col">
                                        <span class="block text-sm font-medium text-gray-900">Excel</span>
                                        <span class="mt-1 flex items-center text-sm text-gray-500">{{ __('Tableur (.xlsx)') }}</span>
                                    </span>
                                </span>
                                <svg class="h-5 w-5 text-yellow-600" viewBox="0 0 20 20" fill="currentColor"
                                    aria-hidden="true">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
                                        clip-rule="evenodd" />
                                </svg>
                            </label>
                            <label
                                class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none border-gray-300">
                                <input type="radio" name="format" value="pdf" class="sr-only">
                                <span class="flex flex-1">
                                    <span class="flex flex-col">
                                        <span class="block text-sm font-medium text-gray-900">PDF</span>
                                        <span class="mt-1 flex items-center text-sm text-gray-500">{{ __('Document (.pdf)') }}</span>
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end pt-6 border-t border-gray-100">
                <button type="submit"
                    class="inline-flex justify-center rounded-md bg-yellow-600 px-8 py-3 text-sm font-semibold text-white shadow-sm hover:bg-yellow-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-600 transition-all">
                    {{ __('Générer le rapport') }}
                </button>
            </div>
        </form>
    </div>

    <script>
        document.querySelectorAll('input[name="format"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                document.querySelectorAll('input[name="format"]').forEach(r => {
                    const label = r.closest('label');
                    const svg = label.querySelector('svg');
                    if (r.checked) {
                        label.classList.add('ring-1', 'ring-yellow-600', 'border-transparent');
                        label.classList.remove('border-gray-300');
                        if (!svg) {
                            const newSvg = document.createElement('div');
                            newSvg.innerHTML = `<svg class="h-5 w-5 text-yellow-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" /></svg>`;
                            label.appendChild(newSvg.firstChild);
                        }
                    } else {
                        label.classList.remove('ring-1', 'ring-yellow-600', 'border-transparent');
                        label.classList.add('border-gray-300');
                        if (svg) svg.remove();
                    }
                });
            });
        });
    </script>
@endsection
