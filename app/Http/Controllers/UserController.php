<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'users' => User::orderBy('name')->get(),
            'roles' => collect(config('permissions.roles'))->map(fn ($r) => $r['label']),
            'permissions' => config('permissions.permissions'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(config('permissions.roles')))],
            'password' => ['required', Password::min(8)],
        ]);
        User::create($data + ['is_active' => true]);

        return back()->with('success', 'Pengguna ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(config('permissions.roles')))],
            'password' => ['nullable', Password::min(8)],
        ]);
        if ($user->id === auth()->id() && ($data['role'] !== $user->role || ! $request->boolean('is_active'))) {
            return back()->with('error', 'Anda tidak dapat mengubah level atau menonaktifkan akun sendiri.');
        }
        $user->fill(collect($data)->except('password')->all());
        $user->is_active = $request->boolean('is_active');
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('success', 'Pengguna diperbarui.');
    }
}
