@extends('layouts.admin')

@section('title', __('Rapport Clientèle'))

@section('content')
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">{{ __('Rapport Clientèle') }}</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div
            class="px-8 py-6 bg-gradient-to-r from-green-50 to-white border-b border-green-100 flex items-start justify-between">
            <div>
                <h3 class="font-bold text-green-900 text-xl">{{ __('Configuration du Rapport') }}</h3>
                <p class="text-sm text-green-600 mt-1">{{ __('Données démographiques et stats des clients.') }}</p>
            </div>
            <div class="p-2 bg-green-100 rounded-lg">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                    </path>
                </svg>
            </div>
        </div>

        <form action="{{ route('admin.reports.generate') }}" method="POST" class="p-8">
            @csrf
            <input type="hidden" name="report_type" value="clients">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                <!-- Column 1: Critères Principal -->
                <div class="space-y-6">
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4 flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            {{ __('Recherche Client') }}
                        </h4>
                        <input type="text" name="client_name"
                            class="block w-full rounded-md border-0 py-2.5 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-green-600 sm:text-sm sm:leading-6"
                            placeholder="{{ __('Rechercher par nom...') }}">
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
                                class="relative flex cursor-pointer rounded-lg border bg-white p-4 shadow-sm focus:outline-none ring-1 ring-green-600 border-transparent">
                                <input type="radio" name="format" value="excel" class="sr-only" checked>
                                <span class="flex flex-1">
                                    <span class="flex flex-col">
                                        <span class="block text-sm font-medium text-gray-900">Excel</span>
                                        <span class="mt-1 flex items-center text-sm text-gray-500">{{ __('Tableur (.xlsx)') }}</span>
                                    </span>
                                </span>
                                <svg class="h-5 w-5 text-green-600" viewBox="0 0 20 20" fill="currentColor"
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
                    class="inline-flex justify-center rounded-md bg-green-600 px-8 py-3 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600 transition-all">
                    {{ __('Générer le rapport') }}
                </button>
            </div>
        </form>
    </div>
@endsection
