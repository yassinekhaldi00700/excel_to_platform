@php use App\Models\User; @endphp
<x-app-layout>
    <x-slot name="title">Utilisateurs</x-slot>
    <x-slot name="header">Gestion des utilisateurs</x-slot>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([User::ROLE_ADMIN => 'Accès complet : années, import, données, paiements, utilisateurs, journal', User::ROLE_EDITOR => 'Fichier Global : consultation + modification, export', User::ROLE_CASHIER => 'Saisie des paiements (manuelle et par lot) + situation', User::ROLE_VIEWER => 'Situation d’un étudiant par matricule (lecture seule)'] as $r => $d)
            <div class="card p-4">
                <span class="badge {{ (new User(['role' => $r]))->roleClass() }}">{{ User::ROLES[$r] }}</span>
                <p class="mt-2 text-xs text-slate-500">{{ $d }}</p>
            </div>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <form class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Nom ou e-mail…" class="input max-w-xs">
            <select name="role" class="input w-auto" onchange="this.form.submit()">
                <option value="">Tous les rôles</option>
                @foreach (User::ROLES as $k => $l)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $l }}</option>@endforeach
            </select>
            <button class="btn-secondary">Filtrer</button>
            <a href="{{ route('users.create') }}" class="btn-primary ml-auto">+ Nouvel utilisateur</a>
        </form>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5 text-left">Utilisateur</th>
                        <th class="px-5 py-2.5 text-left">Rôle</th>
                        <th class="px-5 py-2.5 text-left">Statut</th>
                        <th class="px-5 py-2.5 text-left">Dernière connexion</th>
                        <th class="px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-800">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</div>
                                    <div>
                                        <div class="font-semibold text-slate-800">{{ $u->name }} @if($u->is(auth()->user()))<span class="text-xs font-normal text-slate-400">(vous)</span>@endif</div>
                                        <div class="text-xs text-slate-500">{{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3"><span class="badge {{ $u->roleClass() }}">{{ $u->roleLabel() }}</span></td>
                            <td class="px-5 py-3">
                                @if ($u->is_active)
                                    <span class="badge bg-emerald-100 text-emerald-800">Actif</span>
                                @else
                                    <span class="badge bg-slate-200 text-slate-600">Désactivé</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-500">{{ $u->last_login_at?->format('d/m/Y H:i') ?? 'Jamais' }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('logs.index', ['user_id' => $u->id]) }}" class="btn-secondary btn-sm">Activité</a>
                                    <a href="{{ route('users.edit', $u) }}" class="btn-secondary btn-sm">Modifier</a>
                                    @unless ($u->is(auth()->user()))
                                        <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Supprimer cet utilisateur ? Son historique sera conservé dans le journal.')">
                                            @csrf @method('DELETE')
                                            <button class="btn-sm btn bg-rose-50 text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100">Supprimer</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
    </div>
</x-app-layout>
