<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->query('q'), function ($query, $value) {
                $query->where(function ($search) use ($value) {
                    $search->where('name', 'like', "%{$value}%")
                        ->orWhere('email', 'like', "%{$value}%");
                });
            })
            ->when($request->query('role'), fn ($query, $value) => $query->where('role', $value))
            ->orderBy('name')
            ->paginate(config('cargotrace.per_page'))
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => Role::cases(),
            'edit' => $request->query('edit')
                ? User::find($request->query('edit'))
                : null,
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'company' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', Password::min(8)],
        ]);

        $user = new User(collect($data)->except('role')->all());
        $user->role = Role::from($data['role']);
        $user->save();

        $audit->log(
            $request->user(),
            'user.created',
            $user,
            null,
            $user->only(['email', 'role'])
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'User created.');
    }

    public function update(
        Request $request,
        User $user,
        AuditService $audit
    ): RedirectResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'company' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['nullable', Password::min(8)],
        ]);

        // Mencegah admin menghapus role admin miliknya sendiri.
        if (
            $user->id === $request->user()->id
            && $data['role'] !== Role::Admin->value
        ) {
            return back()->withErrors([
                'role' => 'You cannot remove your own admin role.',
            ]);
        }

        // Mencegah admin terakhir diturunkan menjadi role lain.
        if (
            $user->role === Role::Admin
            && $data['role'] !== Role::Admin->value
            && User::where('role', Role::Admin->value)->count() <= 1
        ) {
            return back()->withErrors([
                'role' => 'The last administrator cannot be demoted.',
            ]);
        }

        $old = $user->only(['name', 'email', 'role']);

        $user->fill(
            collect($data)->except(['role', 'password'])->all()
        );

        $user->role = Role::from($data['role']);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        $audit->log(
            $request->user(),
            'user.updated',
            $user,
            $old,
            $user->only(['name', 'email', 'role'])
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated.');
    }

    public function destroy(
        Request $request,
        User $user,
        AuditService $audit
    ): RedirectResponse {
        // Mencegah pengguna menghapus akunnya sendiri.
        if ($user->id === $request->user()->id) {
            return back()->withErrors([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        // Mencegah penghapusan admin terakhir.
        if (
            $user->role === Role::Admin
            && User::where('role', Role::Admin->value)->count() <= 1
        ) {
            return back()->withErrors([
                'user' => 'The last administrator cannot be deleted.',
            ]);
        }

        // Mencegah penghapusan pengguna yang masih memiliki pengiriman.
        if ($user->shipments()->exists()) {
            return back()->withErrors([
                'user' => 'This user owns shipments and cannot be deleted.',
            ]);
        }

        $audit->log(
            $request->user(),
            'user.deleted',
            $user,
            $user->only(['email', 'role'])
        );

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted.');
    }
}
