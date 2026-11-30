<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('users.form', ['account' => new User(['role' => 'sales', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(array_keys(config('eau.roles')))],
        ]);

        User::query()->create([
            'name' => trim($data['name']),
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('users.index')->with('success', 'Utilisateur créé.');
    }

    public function edit(User $user): View
    {
        return view('users.form', ['account' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(array_keys(config('eau.roles')))],
        ]);

        $active = $request->boolean('is_active');
        if ($user->is($request->user()) && ! $active) {
            throw new BusinessException('Vous ne pouvez pas désactiver votre propre compte.');
        }

        $removesAdmin = $user->role === 'admin' && $user->is_active && ($data['role'] !== 'admin' || ! $active);
        if ($removesAdmin && User::query()->where('role', 'admin')->where('is_active', true)->count() <= 1) {
            throw new BusinessException('Il doit rester au moins un administrateur actif.');
        }

        $user->fill([
            'name' => trim($data['name']),
            'email' => mb_strtolower($data['email']),
            'role' => $data['role'],
            'is_active' => $active,
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('users.index')->with('success', 'Utilisateur mis à jour.');
    }
}
