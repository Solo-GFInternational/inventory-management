<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('search'), fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$request->query('search')}%")
                ->orWhereLike('email', "%{$request->query('search')}%")))
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->enum('role', UserRole::class)))
            ->orderByDesc('active_yn')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('settings.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'search' => $request->query('search'),
            'roleFilter' => $request->query('role'),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        return redirect()->route('settings.users.index')->with('status', "{$user->name} can now sign in.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->except(blank($request->validated('password')) ? ['password'] : []);

        if ($user->is($request->user())) {
            // Admins cannot lock themselves out by demoting or deactivating their own account.
            $data = [...$data, 'role' => $user->role, 'active_yn' => true];
        }

        $user->update($data);

        if (! $user->active_yn) {
            $user->tokens()->delete();
        }

        return redirect()->route('settings.users.index')->with('status', "{$user->name} was updated.");
    }

    /**
     * Deactivate the account: the user can no longer sign in, but their history stays attributed to them.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, 'You cannot deactivate your own account.');

        $user->update(['active_yn' => false]);
        $user->tokens()->delete();

        return redirect()->route('settings.users.index')->with('status', "{$user->name} has been deactivated.");
    }
}
