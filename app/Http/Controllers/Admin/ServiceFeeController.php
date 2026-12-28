<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveServiceFeeRequest;
use App\Models\ServiceFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ServiceFeeController extends Controller
{
    public function index(): View
    {
        return view('admin.service-fees.index', [
            'fees' => ServiceFee::query()->orderBy('id')->paginate(config('libertas.admin_list_per_page')),
        ]);
    }

    public function create(): View
    {
        return view('admin.service-fees.form', ['serviceFee' => new ServiceFee(['is_published' => true])]);
    }

    public function store(SaveServiceFeeRequest $request): RedirectResponse
    {
        ServiceFee::create($request->validated());

        return redirect()->route('admin.service-fees.index')->with('success', __('Tarif ajouté.'));
    }

    public function edit(ServiceFee $serviceFee): View
    {
        return view('admin.service-fees.form', compact('serviceFee'));
    }

    public function update(SaveServiceFeeRequest $request, ServiceFee $serviceFee): RedirectResponse|Response
    {
        $serviceFee->update($request->validated());

        return $this->respondToAdminEdit($request, redirect()->route('admin.service-fees.index')
            ->with('success', __('Tarif mis à jour.')));
    }

    public function publication(Request $request, ServiceFee $serviceFee): RedirectResponse
    {
        $serviceFee->update($request->validate(['is_published' => ['required', 'boolean']]));
        $message = $serviceFee->is_published ? __('Tarif republié.') : __('Tarif désactivé.');

        return $this->redirectToCatalog($request->integer('page', 1))->with('success', $message);
    }

    public function destroy(Request $request, ServiceFee $serviceFee): RedirectResponse
    {
        $serviceFee->delete();

        $page = $request->integer('page', 1);
        if ($page > 1) {
            $lastPage = (int) ceil(ServiceFee::query()->count() / config('libertas.admin_list_per_page'));
            $page = min($page, $lastPage);
        }

        return $this->redirectToCatalog($page)->with('success', __('Tarif supprimé.'));
    }

    private function redirectToCatalog(int $page): RedirectResponse
    {
        return redirect()->route('admin.service-fees.index', $page > 1 ? ['page' => $page] : []);
    }
}
