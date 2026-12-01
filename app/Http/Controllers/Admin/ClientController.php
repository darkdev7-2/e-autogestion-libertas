<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminClientIndexRequest;
use App\Http\Requests\ImportClientsRequest;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientLifecycleRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\User;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function __construct(private readonly ClientService $clientService) {}

    public function index(AdminClientIndexRequest $request): View
    {
        $this->authorize('viewAnyClient', User::class);

        $validated = $request->validated();
        $clients = $this->clientService->paginateForAdminIndex(
            search: $validated['search'] ?? null,
            status: $validated['status'] ?? null,
            sortField: $validated['sort'] ?? 'created_at',
        );

        $clients->withQueryString();

        return view('admin.clients.index', compact('clients'));
    }

    public function create(): View
    {
        $this->authorize('createClient', User::class);

        return view('admin.clients.create');
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $this->authorize('createClient', User::class);

        $validated = $request->validated();

        $this->clientService->create(
            name: $validated['name'],
            email: $validated['email'],
            phone: $validated['phone'],
            address: $validated['address'] ?? null,
            city: $validated['city'] ?? null,
        );

        return redirect()->route('admin.clients.index')
            ->with('success', __('Client créé. Invitation envoyée par email.'));
    }

    public function show(User $client): View
    {
        $this->authorize('viewClient', $client);

        $client = $this->clientService->loadForAdminShow($client);

        return view('admin.clients.show', compact('client'));
    }

    public function edit(User $client): View
    {
        $this->authorize('updateClient', $client);

        return view('admin.clients.edit', compact('client'));
    }

    public function update(UpdateClientRequest $request, User $client): RedirectResponse
    {
        $this->authorize('updateClient', $client);

        $this->clientService->update($client, $request->validated(), (int) $request->user()->id);

        return redirect()->route('admin.clients.index')
            ->with('success', __('Informations du client mises à jour.'));
    }

    public function updateLifecycle(UpdateClientLifecycleRequest $request, User $client): RedirectResponse
    {
        $this->authorize('updateClient', $client);

        $action = (string) $request->validated('action');
        $this->clientService->applyLifecycleAction($client, $action, (int) $request->user()->id);

        $message = match ($action) {
            'verify' => __('Compte client validé.'),
            'resend_verification' => __('Lien de vérification renvoyé.'),
            'resend_invitation' => __('Invitation d’activation renvoyée.'),
            'suspend' => __('Compte client suspendu.'),
            'reactivate' => __('Compte client réactivé.'),
            default => __('Compte client mis à jour.'),
        };

        return back()->with('success', $message);
    }

    public function destroy(User $client): RedirectResponse
    {
        $this->authorize('deleteClient', $client);

        $this->clientService->archive($client);

        return redirect()->route('admin.clients.index')
            ->with('success', __('Client supprimé et ses véhicules archivés.'));
    }

    public function import(ImportClientsRequest $request): RedirectResponse
    {
        $this->authorize('createClient', User::class);

        try {
            $this->clientService->import($request->file('file'));

            return redirect()->route('admin.clients.index')
                ->with('success', __('Importation des clients réussie.'));
        } catch (\Exception $e) {
            return redirect()->route('admin.clients.index')
                ->with('error', __('Une erreur est survenue lors de l\'importation : :message', ['message' => $e->getMessage()]));
        }
    }

    public function downloadTemplate(): \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\Response
    {
        $this->authorize('createClient', User::class);

        return $this->clientService->downloadTemplate();
    }
}
