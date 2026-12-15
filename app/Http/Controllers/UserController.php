<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a filtered list of users and their assigned roles.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $usersQuery = User::query()->with('roles');

        if ($search !== '') {
            $usersQuery->where(function ($query) use ($search): void {
                $likeOperator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $term = '%'.$search.'%';

                $query->where('name', $likeOperator, $term)
                    ->orWhere('username', $likeOperator, $term)
                    ->orWhere('email', $likeOperator, $term);
            });
        }

        if ($roleFilter !== '') {
            $usersQuery->whereHas('roles', fn ($query) => $query->where('name', $roleFilter));
        }

        if ($statusFilter === 'active') {
            $usersQuery->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $usersQuery->where('is_active', false);
        }

        $users = $usersQuery->orderBy('name')->paginate(10)->withQueryString();
        $roles = Role::query()->orderBy('id')->get();

        $totalUsers = User::query()->count();
        $activeUsers = User::query()->where('is_active', true)->count();

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $roles = Role::query()->orderBy('id')->get();

        return view('users.create', [
            'roles' => $roles,
        ]);
    }

    /**
     * Store a newly created user and assign a role.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $createdUser = DB::transaction(function () use ($validated, $request): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_active' => (bool) ($validated['is_active'] ?? true),
                'email_verified_at' => now(),
            ]);

            $user->syncRoles([$validated['role']]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => AuditLog::ACTION_CREATE,
                'module' => 'users',
                'record_id' => $user->id,
                'new_values' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $validated['role'],
                    'is_active' => $user->is_active,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $user;
        });

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$createdUser->name} berhasil ditambahkan dengan role {$validated['role']}.");
    }

    /**
     * Show the form for editing an existing user.
     */
    public function edit(User $user): View
    {
        $user->load('roles');
        $roles = Role::query()->orderBy('id')->get();

        return view('users.edit', [
            'user' => $user,
            'roles' => $roles,
            'currentRole' => $user->getRoleNames()->first(),
        ]);
    }

    /**
     * Update the user details and assigned role.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $isSelf = $request->user()->id === $user->id;
        $requestedActive = (bool) ($validated['is_active'] ?? false);
        $previousRole = $user->getRoleNames()->first();

        if ($isSelf && ! $requestedActive) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if ($isSelf && $validated['role'] !== 'Super Admin') {
            return back()
                ->withInput()
                ->withErrors(['role' => 'Anda tidak dapat menurunkan peran Super Admin milik Anda sendiri.']);
        }

        if ($previousRole === 'Super Admin' && ($validated['role'] !== 'Super Admin' || ! $requestedActive)) {
            $otherActiveSuperAdmins = User::role('Super Admin')
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->count();

            if ($otherActiveSuperAdmins === 0) {
                return back()
                    ->withInput()
                    ->withErrors(['role' => 'Minimal harus ada satu Super Admin aktif di sistem.']);
            }
        }

        DB::transaction(function () use ($validated, $user, $requestedActive, $previousRole, $request): void {
            $oldValues = [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $previousRole,
                'is_active' => $user->is_active,
            ];

            $payload = [
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'is_active' => $requestedActive,
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = Hash::make($validated['password']);
            }

            $user->update($payload);
            $user->syncRoles([$validated['role']]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => AuditLog::ACTION_UPDATE,
                'module' => 'users',
                'record_id' => $user->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $validated['role'],
                    'is_active' => $user->is_active,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Toggle user active status quickly from the list view.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->hasRole('Super Admin') && $user->is_active) {
            $otherActiveSuperAdmins = User::role('Super Admin')
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->count();

            if ($otherActiveSuperAdmins === 0) {
                return redirect()
                    ->route('users.index')
                    ->with('error', 'Minimal harus ada satu Super Admin aktif di sistem.');
            }
        }

        $oldStatus = $user->is_active;
        $newStatus = ! $oldStatus;

        DB::transaction(function () use ($user, $oldStatus, $newStatus, $request): void {
            $user->update(['is_active' => $newStatus]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => AuditLog::ACTION_UPDATE,
                'module' => 'users',
                'record_id' => $user->id,
                'old_values' => ['is_active' => $oldStatus],
                'new_values' => ['is_active' => $newStatus],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        $statusLabel = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }

    /**
     * Soft-delete a user while protecting self and the last Super Admin.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->hasRole('Super Admin')) {
            $otherActiveSuperAdmins = User::role('Super Admin')
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->count();

            if ($otherActiveSuperAdmins === 0) {
                return redirect()
                    ->route('users.index')
                    ->with('error', 'Super Admin aktif terakhir tidak dapat dihapus.');
            }
        }

        DB::transaction(function () use ($user, $request): void {
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => AuditLog::ACTION_DELETE,
                'module' => 'users',
                'record_id' => $user->id,
                'old_values' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->getRoleNames()->first(),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $user->delete();
        });

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$user->name} berhasil dihapus.");
    }
}
