<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        return view('users.index', [
            'users' => User::with('department')
                ->search($request->string('q')->trim()->value(), ['full_name', 'email'])
                ->when(Role::tryFrom((string) $request->input('role')), fn ($query, Role $role) => $query->withRole($role))
                ->orderBy('full_name')
                ->paginate(config('mems.per_page'))
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User, 'departments' => $this->departments()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->except('password'));
        $user->password_hash = $request->validated('password');
        DB::transaction(fn () => $this->audit->saveAndRecord('user.created', $user));

        return redirect()->route('users.index')->with('status', "Account created for {$user->full_name}.");
    }

    public function edit(User $user): View
    {
        return view('users.form', ['user' => $user, 'departments' => $this->departments()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->fill($request->validated());
        DB::transaction(fn () => $this->audit->saveAndRecord($user->isDirty('role') ? 'user.role_changed' : 'user.updated', $user));

        return redirect()->route('users.index')->with('status', "Saved {$user->full_name}.");
    }

    /**
     * Activates or deactivates an account. Accounts are never deleted, because history refers to them.
     * Refusing your own account also guarantees that one active administrator always remains.
     */
    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['action' => 'You cannot deactivate your own account.']);
        }

        $user->is_active = ! $user->is_active;

        DB::transaction(function () use ($user) {
            $this->audit->saveAndRecord($user->is_active ? 'user.activated' : 'user.deactivated', $user);
            $this->signOutEverywhere($user);
        });

        return back()->with('status', $user->full_name.($user->is_active ? ' can sign in again.' : ' can no longer sign in.'));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['new_password' => ['required', 'confirmed', UserRequest::passwordRule()]]);

        DB::transaction(function () use ($user, $data) {
            $user->password_hash = $data['new_password'];
            $user->setRememberToken(Str::random(60));
            $user->save();
            $this->audit->record('user.password_reset', $user);
            $this->signOutEverywhere($user);
        });

        return redirect()->route('users.index')
            ->with('status', "Password reset for {$user->full_name}. Give them the new password in person and ask them to change it.");
    }

    private function signOutEverywhere(User $user): void
    {
        if (! $user->is(request()->user())) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }

    /** @return array<int, string> */
    private function departments(): array
    {
        return Department::orderBy('name')->pluck('name', 'id')->all();
    }
}
