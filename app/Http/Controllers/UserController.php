<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => User::ROLE_VIEWER, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = User::create($data + ['email_verified_at' => now()]);

        Activity::log('created', 'Utilisateur créé (rôle : '.$user->roleLabel().')', 'user', $user->id, $user->name.' <'.$user->email.'>');

        return redirect()->route('users.index')->with('success', 'Utilisateur créé.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        if ($user->is($request->user()) && ($data['role'] !== User::ROLE_ADMIN || ! $data['is_active'])) {
            return back()->withErrors(['role' => 'Vous ne pouvez pas retirer vos propres droits administrateur ni désactiver votre compte.'])->withInput();
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->fill($data);
        $changes = [];
        foreach ($user->getDirty() as $key => $new) {
            $changes[$key] = $key === 'password'
                ? ['old' => '••••', 'new' => '•••• (modifié)']
                : ['old' => $user->getOriginal($key), 'new' => $new];
        }
        $user->save();

        if ($changes) {
            Activity::log('updated', 'Utilisateur modifié', 'user', $user->id, $user->name.' <'.$user->email.'>', $changes);
        }

        return redirect()->route('users.index')->with('success', 'Utilisateur mis à jour.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }

        Activity::log('deleted', 'Utilisateur supprimé', 'user', $user->id, $user->name.' <'.$user->email.'>');
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Utilisateur supprimé.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [], ['name' => 'nom', 'email' => 'e-mail', 'role' => 'rôle', 'password' => 'mot de passe']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
