@extends('layouts.admin')

@section('title', __('Journal d\'Activité'))

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">{{ __('Journal d\'Activité') }}</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div
            class="px-8 py-6 bg-gradient-to-r from-gray-50 to-white border-b border-gray-200 flex items-start justify-between">
            <div>
                <h3 class="font-bold text-gray-900 text-xl">{{ __('Configuration du Rapport') }}</h3>
                <p class="text-sm text-gray-600 mt-1">{{ __('Export complet des logs système et de l\'historique d\'audit.') }}</p>
            </div>
            <div class="p-2 bg-gray-100 rounded-lg">
                <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                    </path>
                </svg>
            </div>
        </div>

        <form action="{{ route('admin.reports.generate') }}" method="POST" class="p-8">
            @csrf
            <input type="hidden" name="report_type" value="activity">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                <!-- Column 1: Période -->
                <div class="space-y-6">
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                </path>
                            </svg>
                            {{ __('Période d\'activité') }}
                        </h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="relative">
                                <label
                                    class="absolute -top-2 left-2 inline-block bg-white px-1 text-xs font-medium text-gray-500">{{ __('Du') }}</label>
                                <input type="date" name="date_from"
                                    class="block w-full rounded-md border-0 py-2.5 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-600 sm:text-sm sm:leading-6">
                            </div>
                            <div class="relative">
                                <label
                                    class="absolute -top-2 left-2 inline-block bg-white px-1 text-xs font-medium text-gray-500">{{ __('Au') }}</label>
                                <input type="date" name="date_to"
                                    class="block w-full rounded-md border-0 py-2.5 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-600 sm:text-sm sm:leading-6">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Column 2: Format -->
                <div class="space-y-6">
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                            </svg>
                            {{ __('Format de sortie') }}
                        </h4>
                        <div class="grid grid-cols-1">
                            <label
                                class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none ring-1 ring-gray-600 border-transparent">
                                <input type="radio" name="format" value="excel" class="sr-only" checked>
                                <span class="flex flex-1">
                                    <span class="flex flex-col">
                                        <span class="block text-sm font-medium text-gray-900">Excel</span>
                                        <span class="mt-1 flex items-center text-sm text-gray-500">{{ __('Tableur (.xlsx)') }}</span>
                                    </span>
                                </span>
                                <svg class="h-5 w-5 text-gray-600" viewBox="0 0 20 20" fill="currentColor"
                                    aria-hidden="true">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
                                        clip-rule="evenodd" />
                                </svg>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end pt-6 border-t border-gray-100">
                <button type="submit"
                    class="inline-flex justify-center rounded-md bg-gray-800 px-8 py-3 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-600 transition-all">
                    {{ __('Exporter les logs') }}
                </button>
            </div>
        </form>
    </div>
@endsection
