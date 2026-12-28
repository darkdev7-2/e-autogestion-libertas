<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserIndexRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\ProfileService;
use App\Services\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserAdminService $userAdminService) {}

    public function index(AdminUserIndexRequest $request): View
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validated();
        $search = $filters['search'] ?? null;
        $role = $filters['role'] ?? null;
        $users = $this->userAdminService->paginateForAdminIndex(
            search: $search,
            role: $role,
            status: $filters['status'] ?? null,
        )->appends($filters);

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'overview' => $this->userAdminService->adminStatusCounts($search, $role),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', User::class);

        if ($request->query('role') === 'commercial') {
            return redirect()->route('admin.commercials.create');
        }

        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validated();

        $this->userAdminService->create(
            name: $validated['name'],
            email: $validated['email'] ?? null,
            password: $validated['password'],
            role: $validated['role'],
            phone: $validated['phone'] ?? null,
        );

        return redirect()->route('admin.users.index')
            ->with('success', __('Utilisateur créé avec succès.'));
    }

    public function show(User $user): RedirectResponse
    {
        $this->authorize('view', $user);

        return redirect()->route('admin.users.edit', $user);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse|Response
    {
        $this->authorize('update', $user);

        $validated = $request->validated();

        $this->userAdminService->update(
            user: $user,
            name: $validated['name'],
            email: $validated['email'] ?? null,
            role: $validated['role'],
            phone: $validated['phone'] ?? null,
            password: $validated['password'] ?? null,
        );

        return $this->respondToAdminEdit($request, redirect()->route('admin.users.index')
            ->with('success', __('Utilisateur mis à jour.')));
    }

    public function destroy(Request $request, User $user, ProfileService $profiles): RedirectResponse
    {
        $this->authorize('delete', $user);

        $profiles->delete($user);

        $redirect = $this->redirectFromAdminList($request, 'admin.users.index', ['search', 'role', 'status'])
            ?? redirect()->route('admin.users.index');

        return $redirect->with('success', $user->hasAppRole('client')
            ? __('Client et véhicules associés supprimés.')
            : __('Utilisateur supprimé.'));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('toggleStatus', $user);

        $status = $request->validate(['status' => ['sometimes', 'in:active,inactive']])['status'] ?? null;
        $user = $this->userAdminService->toggleStatus($user, $status);
        $status = $user->status === 'active' ? __('activé') : __('désactivé');

        return back()->with('success', __('Compte utilisateur :status.', ['status' => $status]));
    }
}
