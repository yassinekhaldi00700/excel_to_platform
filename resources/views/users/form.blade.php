@php use App\Models\User; $isNew = ! $user->exists; @endphp
<x-app-layout>
    <x-slot name="title">{{ $isNew ? 'Nouvel utilisateur' : 'Modifier utilisateur' }}</x-slot>
    <x-slot name="header">{{ $isNew ? 'Nouvel utilisateur' : 'Modifier : '.$user->name }}</x-slot>

    <form method="POST" action="{{ $isNew ? route('users.store') : route('users.update', $user) }}" class="card max-w-2xl p-6 space-y-5">
        @csrf
        @unless ($isNew) @method('PUT') @endunless

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="name">Nom complet</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input">
            </div>
            <div>
                <label class="label" for="email">E-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="input">
            </div>
        </div>

        <div>
            <span class="label">Rôle</span>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ([User::ROLE_ADMIN => 'Tout faire : années, import, données, paiements, utilisateurs, journal.', User::ROLE_EDITOR => 'Voir et modifier le Fichier Global, exporter.', User::ROLE_CASHIER => 'Saisir les paiements (un par un ou par lot Excel).', User::ROLE_VIEWER => 'Consulter la situation d’un étudiant par matricule.'] as $r => $d)
                    <label class="cursor-pointer rounded-xl p-3 ring-1 ring-slate-200 has-[:checked]:ring-2 has-[:checked]:ring-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="role" value="{{ $r }}" @checked(old('role', $user->role) === $r) class="text-brand-700">
                        <span class="ml-1 text-sm font-semibold">{{ User::ROLES[$r] }}</span>
                        <p class="mt-1 text-xs text-slate-500">{{ $d }}</p>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="password">Mot de passe {{ $isNew ? '' : '(laisser vide pour conserver)' }}</label>
                <input id="password" type="password" name="password" class="input" autocomplete="new-password" @if($isNew) required @endif>
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirmation</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300 text-brand-700">
            Compte actif (un compte désactivé ne peut plus se connecter)
        </label>

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('users.index') }}" class="btn-secondary">Annuler</a>
            <button class="btn-primary">{{ $isNew ? 'Créer' : 'Enregistrer' }}</button>
        </div>
    </form>
</x-app-layout>
