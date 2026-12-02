@php use App\Support\Fmt; @endphp
<x-app-layout>
    <x-slot name="title">Paiements par lot</x-slot>
    <x-slot name="header">Paiements par lot — {{ $year?->name }}</x-slot>

    @if (! $preview)
        <div class="grid gap-4 lg:grid-cols-3">
            <form method="POST" action="{{ route('payments.batch.preview') }}" enctype="multipart/form-data" class="card p-6 lg:col-span-2"
                  x-data="{ name: '' }">
                @csrf
                <h2 class="font-semibold text-slate-900">Importer un fichier de paiements</h2>
                <p class="mt-1 text-sm text-slate-500">Fichier Excel (.xlsx) ou CSV avec les colonnes : <b>Matricule, Montant, Mode, Date</b> (obligatoires), Echeance, Reference, Commentaire (facultatives).
                    Vous verrez un aperçu avant validation.</p>
                <label class="mt-5 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center hover:border-brand-400 hover:bg-brand-50/40">
                    <svg class="h-10 w-10 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                    <span class="mt-2 text-sm font-semibold text-slate-700" x-text="name || 'Cliquez pour choisir le fichier (.xlsx ou .csv)'"></span>
                    <input type="file" name="file" accept=".xlsx,.csv" class="hidden" required @change="name = $event.target.files[0]?.name">
                </label>
                <div class="mt-5 flex flex-wrap justify-between gap-2">
                    <a href="{{ route('payments.template') }}" class="btn-secondary">⬇ Télécharger le modèle Excel</a>
                    <button class="btn-primary" @if($year?->is_closed) disabled @endif>Voir l'aperçu →</button>
                </div>
                @if ($year?->is_closed)<p class="mt-3 text-sm text-rose-600">🔒 L'année {{ $year->name }} est clôturée.</p>@endif
            </form>

            <div class="card overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">Derniers lots</div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($batches as $b)
                        <li class="px-5 py-3">
                            <div class="flex justify-between"><span class="font-medium">{{ $b->n }} paiements</span><span class="font-bold tabular-nums">{{ Fmt::money($b->total) }}</span></div>
                            <div class="text-xs text-slate-500">{{ $users[$b->created_by] ?? '—' }} · {{ \Illuminate\Support\Carbon::parse($b->created_at)->format('d/m/Y H:i') }}</div>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-slate-400">Aucun lot.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @else
        @php
            $ok = collect($preview)->filter(fn ($r) => ! $r['errors']);
            $err = count($preview) - $ok->count();
        @endphp
        <form method="POST" action="{{ route('payments.batch.confirm') }}" x-data="{ all: true }">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="card mb-4 flex flex-wrap items-center gap-4 p-4">
                <div class="mr-auto">
                    <div class="font-semibold text-slate-900">Aperçu — {{ $fileName }}</div>
                    <div class="text-sm text-slate-500">
                        <span class="text-emerald-700 font-semibold">{{ $ok->count() }} ligne(s) valide(s)</span> — total {{ Fmt::money($ok->sum('amount')) }} MAD
                        @if ($err) · <span class="font-semibold text-rose-700">{{ $err }} en erreur (ignorées)</span>@endif
                    </div>
                </div>
                <a href="{{ route('payments.batch') }}" class="btn-secondary">Annuler</a>
                <button class="btn-success" onclick="return confirm('Enregistrer les paiements cochés ?')">Valider et enregistrer</button>
            </div>

            <div class="card overflow-hidden">
                <div class="max-h-[65vh] overflow-auto">
                    <table class="min-w-full text-sm">
                        <thead class="sticky top-0 bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2"><input type="checkbox" checked @change="all=$event.target.checked; document.querySelectorAll('.row-cb').forEach(c => c.checked = all)" class="rounded border-slate-300"></th>
                                <th class="px-3 py-2 text-left">Ligne</th>
                                <th class="px-3 py-2 text-left">Matricule</th>
                                <th class="px-3 py-2 text-left">Étudiant</th>
                                <th class="px-3 py-2 text-right">Montant</th>
                                <th class="px-3 py-2 text-left">Mode</th>
                                <th class="px-3 py-2 text-left">Date</th>
                                <th class="px-3 py-2 text-left">Référence</th>
                                <th class="px-3 py-2 text-left">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($preview as $i => $r)
                                <tr class="{{ $r['errors'] ? 'bg-rose-50/60' : ($r['warnings'] ? 'bg-amber-50/60' : '') }}">
                                    <td class="px-3 py-1.5 text-center">
                                        @unless ($r['errors'])<input type="checkbox" name="rows[]" value="{{ $i }}" checked class="row-cb rounded border-slate-300 text-uemf-green-600">@endunless
                                    </td>
                                    <td class="px-3 py-1.5 text-xs text-slate-400">{{ $r['line'] }}</td>
                                    <td class="px-3 py-1.5 font-mono">{{ $r['matricule'] }}</td>
                                    <td class="px-3 py-1.5">{{ $r['nom'] ?? '—' }}</td>
                                    <td class="px-3 py-1.5 text-right font-semibold tabular-nums">{{ is_numeric($r['amount']) ? Fmt::money($r['amount']) : $r['amount'] }}</td>
                                    <td class="px-3 py-1.5">{{ $r['mode'] }}</td>
                                    <td class="px-3 py-1.5">{{ $r['paid_on'] ? \Illuminate\Support\Carbon::parse($r['paid_on'])->format('d/m/Y') : '—' }}</td>
                                    <td class="px-3 py-1.5 text-xs text-slate-500">{{ $r['reference'] }}</td>
                                    <td class="px-3 py-1.5 text-xs">
                                        @foreach ($r['errors'] as $e)<span class="badge bg-rose-100 text-rose-800">{{ $e }}</span> @endforeach
                                        @foreach ($r['warnings'] as $w)<span class="badge bg-amber-100 text-amber-800">{{ $w }}</span> @endforeach
                                        @if (! $r['errors'] && ! $r['warnings'])<span class="badge bg-emerald-100 text-emerald-800">OK</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </form>
    @endif
</x-app-layout>
