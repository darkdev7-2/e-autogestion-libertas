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
use App\Services\ProfileService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Validators\ValidationException as SpreadsheetValidationException;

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
        $listContext = array_filter($validated, 'is_string');
        if ($clients->currentPage() > 1) {
            $listContext['page'] = $clients->currentPage();
        }

        return view('admin.clients.index', compact('clients', 'listContext'));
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

        $client = $this->clientService->create(
            name: $validated['name'],
            email: $validated['email'] ?? null,
            phone: $validated['phone'],
            address: $validated['address'] ?? null,
            city: $validated['city'] ?? null,
        );

        return redirect()->route('admin.clients.index')
            ->with('success', $client->usesPhoneAccess() ? __('commercial.phone_created') : __('Client créé. Invitation envoyée par email.'));
    }

    public function show(User $client): View
    {
        $this->authorize('viewClient', $client);

        $client = $this->clientService->loadForAdminShow($client);

        return view('admin.clients.show', compact('client'));
    }

    public function edit(Request $request, User $client): View
    {
        $this->authorize('updateClient', $client);

        $listContext = array_filter(Arr::only($request->query(), ['search', 'status', 'sort', 'page']), 'is_string');
        $cancelUrl = $request->query('from') === 'record'
            ? route('admin.clients.show', $client)
            : route('admin.clients.index', $listContext);

        return view('admin.clients.edit', compact('client', 'cancelUrl'));
    }

    public function update(UpdateClientRequest $request, User $client): RedirectResponse|Response
    {
        $this->authorize('updateClient', $client);

        $this->clientService->update($client, $request->validated(), (int) $request->user()->id);

        return $this->respondToAdminEdit($request, redirect()->route('admin.clients.index')
            ->with('success', __('Informations du client mises à jour.')));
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

    public function destroy(Request $request, User $client, ProfileService $profiles): RedirectResponse
    {
        $this->authorize('deleteClient', $client);

        $profiles->delete($client);

        $redirect = $this->redirectFromAdminList($request, 'admin.clients.index', ['search', 'status', 'sort'])
            ?? redirect()->route('admin.clients.index');

        return $redirect->with('success', __('Client et véhicules associés supprimés.'));
    }

    public function import(ImportClientsRequest $request): RedirectResponse
    {
        $redirect = redirect()->route('admin.clients.index');

        try {
            $failedInvitations = $this->clientService->import($request->file('file'));
        } catch (SpreadsheetValidationException $exception) {
            $failure = $exception->failures()[0];

            return $redirect->with('error', __('client_import.line_error', [
                'line' => $failure->row(),
                'message' => implode(' ', $failure->errors()),
            ]));
        } catch (ValidationException $exception) {
            return $redirect->with('error', $exception->errors()['file'][0]);
        } catch (UniqueConstraintViolationException) {
            return $redirect->with('error', __('client_import.existing_account'));
        } catch (\Exception $exception) {
            Log::warning('Échec de l’import administrateur des clients.', ['exception' => $exception::class]);

            return $redirect->with('error', __('client_import.cannot_read'));
        }

        return $failedInvitations > 0
            ? $redirect->with('warning', trans_choice('client_import.invitation_failed', $failedInvitations))
            : $redirect->with('success', __('Importation des clients réussie.'));
    }

    public function downloadTemplate(): \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\Response
    {
        $this->authorize('createClient', User::class);

        return $this->clientService->downloadTemplate();
    }
}
