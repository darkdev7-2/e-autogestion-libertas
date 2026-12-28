<?php

namespace App\Http\Controllers;

use App\Exports\CommercialClientsTemplateExport;
use App\Services\CommercialClientImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CommercialClientImportController extends Controller
{
    public function create(): View
    {
        return view('commercial.import-clients');
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(new CommercialClientsTemplateExport, 'modele_import_commercial.xlsx');
    }

    public function preview(Request $request, CommercialClientImportService $import): View|RedirectResponse
    {
        try {
            $request->validate([
                'file' => ['required', 'file', 'mimes:xlsx,xls', 'extensions:xlsx,xls', 'max:10240'],
            ]);

            return view('commercial.import-clients', $import->preview($request->user(), $request->file('file')));
        } catch (ValidationException $exception) {
            return redirect()->route('commercial.clients.import.create')->withErrors($exception->validator);
        }
    }

    public function confirm(Request $request, CommercialClientImportService $import): RedirectResponse
    {
        try {
            $count = $import->confirm($request->user(), $request->validate(['token' => ['required', 'uuid']])['token']);
        } catch (ValidationException $exception) {
            return redirect()->route('commercial.clients.import.create')->withErrors($exception->validator);
        }

        return redirect()->route('commercial.submissions.index', ['status' => 'pending'])
            ->with('success', trans_choice('client_import.submitted', $count));
    }
}
