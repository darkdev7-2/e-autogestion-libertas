@extends('layouts.admin')

@section('title', __('Rapport Parrainages'))

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">{{ __('Rapport Parrainages') }}</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div
            class="px-8 py-6 bg-gradient-to-r from-purple-50 to-white border-b border-purple-200 flex items-start justify-between">
            <div>
                <h3 class="font-bold text-purple-900 text-xl">{{ __('Configuration du Rapport') }}</h3>
                <p class="text-sm text-purple-600 mt-1">{{ __('Suivi détaillé du programme de parrainage et des commissions.') }}</p>
            </div>
            <div class="p-2 bg-purple-100 rounded-lg">
                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                    </path>
                </svg>
            </div>
        </div>

        <form action="{{ route('admin.reports.generate') }}" method="POST" class="p-8">
            @csrf
            <input type="hidden" name="report_type" value="referrals">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                <!-- Column 1: Statut -->
                <div class="space-y-6">
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            {{ __('Statut des Parrainages') }}
                        </h4>
                        <select name="status"
                            class="block w-full rounded-md border-0 py-3 text-gray-900 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-purple-600 sm:text-sm sm:leading-6">
                            <option value="">{{ __('Tous les statuts') }}</option>
                            <option value="validated">{{ __('Validés (Commission acquise)') }}</option>
                            <option value="pending">{{ __('En attente de validation') }}</option>
                        </select>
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
                                class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none ring-1 ring-purple-600 border-transparent">
                                <input type="radio" name="format" value="excel" class="sr-only" checked>
                                <span class="flex flex-1">
                                    <span class="flex flex-col">
                                        <span class="block text-sm font-medium text-gray-900">Excel</span>
                                        <span class="mt-1 flex items-center text-sm text-gray-500">{{ __('Tableur (.xlsx)') }}</span>
                                    </span>
                                </span>
                                <svg class="h-5 w-5 text-purple-600" viewBox="0 0 20 20" fill="currentColor"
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
                    class="inline-flex justify-center rounded-md bg-purple-600 px-8 py-3 text-sm font-semibold text-white shadow-sm hover:bg-purple-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-600 transition-all">
                    {{ __('Exporter le rapport') }}
                </button>
            </div>
        </form>
    </div>
@endsection
