<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserIndexRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserAdminService $userAdminService) {}

    public function index(AdminUserIndexRequest $request): View
    {
        $this->authorize('viewAny', User::class);

        $validated = $request->validated();
        $users = $this->userAdminService->paginateForAdminIndex(
            search: $validated['search'] ?? null,
            role: $validated['role'] ?? null,
        );

        $users->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validated();

        $this->userAdminService->create(
            name: $validated['name'],
            email: $validated['email'],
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

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validated();

        $this->userAdminService->update(
            user: $user,
            name: $validated['name'],
            email: $validated['email'],
            role: $validated['role'],
            phone: $validated['phone'] ?? null,
            password: $validated['password'] ?? null,
        );

        return redirect()->route('admin.users.index')
            ->with('success', __('Utilisateur mis à jour.'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->userAdminService->delete($user);

        return redirect()->route('admin.users.index')
            ->with('success', __('Utilisateur supprimé.'));
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $this->authorize('toggleStatus', $user);

        $user = $this->userAdminService->toggleStatus($user);
        $status = $user->status === 'active' ? __('activé') : __('désactivé');

        return back()->with('success', __('Compte utilisateur :status.', ['status' => $status]));
    }
}
