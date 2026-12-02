@php use App\Models\ActivityLog; @endphp
<x-app-layout>
    <x-slot name="title">Journal d'activité</x-slot>
    <x-slot name="header">Journal d'activité — qui a fait quoi</x-slot>

    <div class="card overflow-hidden">
        <form class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="label">Recherche</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Étudiant, description, IP…" class="input">
            </div>
            <div>
                <label class="label">Utilisateur</label>
                <select name="user_id" class="input">
                    <option value="">Tous</option>
                    @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label">Action</label>
                <select name="action" class="input">
                    <option value="">Toutes</option>
                    @foreach (ActivityLog::ACTIONS as $k => [$l])<option value="{{ $k }}" @selected(request('action') === $k)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label">Du</label>
                <input type="date" name="from" value="{{ request('from') }}" class="input">
            </div>
            <div>
                <label class="label">Au</label>
                <input type="date" name="to" value="{{ request('to') }}" class="input">
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6 lg:justify-end">
                <select name="subject_type" class="input w-auto">
                    <option value="">Tous les objets</option>
                    <option value="student" @selected(request('subject_type') === 'student')>Étudiants</option>
                    <option value="user" @selected(request('subject_type') === 'user')>Utilisateurs</option>
                </select>
                <a href="{{ route('logs.index') }}" class="btn-secondary">Réinitialiser</a>
                <button class="btn-primary">Filtrer</button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Date</th>
                        <th class="px-4 py-2.5 text-left">Utilisateur</th>
                        <th class="px-4 py-2.5 text-left">Action</th>
                        <th class="px-4 py-2.5 text-left">Objet</th>
                        <th class="px-4 py-2.5 text-left">Description</th>
                        <th class="px-4 py-2.5 text-left">IP</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 font-medium">{{ $log->user_name ?? '—' }}</td>
                            <td class="px-4 py-2.5"><span class="badge {{ $log->actionClass() }}">{{ $log->actionLabel() }}</span></td>
                            <td class="px-4 py-2.5">
                                @if ($log->subject_type === 'student' && $log->subject_id && $log->action !== 'deleted' && \App\Models\Student::whereKey($log->subject_id)->exists())
                                    <a href="{{ route('students.show', $log->subject_id) }}" class="text-brand-700 hover:underline">{{ $log->subject_label }}</a>
                                @else
                                    {{ $log->subject_label }}
                                @endif
                            </td>
                            <td class="max-w-md truncate px-4 py-2.5 text-slate-600" title="{{ $log->description }}">{{ $log->description }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs text-slate-400">{{ $log->ip_address }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <a href="{{ route('logs.show', $log) }}" class="btn-secondary btn-sm">Détail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-slate-400">Aucune entrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
    </div>
</x-app-layout>
