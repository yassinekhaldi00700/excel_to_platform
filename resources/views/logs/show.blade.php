@php use App\Support\Fmt; @endphp
<x-app-layout>
    <x-slot name="title">Détail du journal</x-slot>
    <x-slot name="header">Entrée du journal #{{ $log->id }}</x-slot>

    <div class="mb-4"><a href="{{ url()->previous() }}" class="btn-secondary">← Retour</a></div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5 text-sm">
            <dl class="space-y-3">
                <div><dt class="label">Date</dt><dd>{{ $log->created_at->format('d/m/Y H:i:s') }} <span class="text-slate-400">({{ $log->created_at->diffForHumans() }})</span></dd></div>
                <div><dt class="label">Utilisateur</dt><dd class="font-medium">{{ $log->user_name ?? '—' }}</dd></div>
                <div><dt class="label">Action</dt><dd><span class="badge {{ $log->actionClass() }}">{{ $log->actionLabel() }}</span></dd></div>
                <div><dt class="label">Objet</dt><dd>{{ $log->subject_label ?? '—' }}</dd></div>
                <div><dt class="label">Description</dt><dd>{{ $log->description }}</dd></div>
                <div><dt class="label">Adresse IP</dt><dd class="font-mono">{{ $log->ip_address ?? '—' }}</dd></div>
                <div><dt class="label">Navigateur</dt><dd class="break-all text-xs text-slate-500">{{ $log->user_agent ?? '—' }}</dd></div>
            </dl>
        </div>

        <div class="card overflow-hidden lg:col-span-2">
            <div class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">Valeurs modifiées</div>
            @if ($log->changes)
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-2 text-left">Champ</th>
                            <th class="px-5 py-2 text-left">Ancienne valeur</th>
                            <th class="px-5 py-2 text-left">Nouvelle valeur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($log->changes as $field => $c)
                            <tr>
                                <td class="px-5 py-2 font-medium text-slate-700">{{ $log->fieldLabel($field) }}</td>
                                <td class="px-5 py-2 text-rose-700">{{ Fmt::logValue($log->subject_type, $field, $c['old'] ?? null) }}</td>
                                <td class="px-5 py-2 font-semibold text-emerald-700">{{ Fmt::logValue($log->subject_type, $field, $c['new'] ?? null) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="px-5 py-8 text-center text-sm text-slate-400">Aucun détail de champ pour cette action.</p>
            @endif
        </div>
    </div>
</x-app-layout>
