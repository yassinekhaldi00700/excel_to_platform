@php use App\Support\Fmt; @endphp
<x-app-layout>
    <x-slot name="title">Années universitaires</x-slot>
    <x-slot name="header">Années universitaires</x-slot>

    <div class="grid gap-4 xl:grid-cols-3">
        <div class="space-y-3 xl:col-span-2">
            @forelse ($years as $y)
                @php $st = $stats[$y->id] ?? null; @endphp
                <div class="card p-5 {{ $y->is_current ? 'ring-2 ring-brand-500' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-slate-900">{{ $y->name }}</h2>
                                @if ($y->is_current)<span class="badge bg-brand-700 text-white">Année en cours</span>@endif
                                @if ($y->is_closed)
                                    <span class="badge bg-slate-200 text-slate-700">🔒 Clôturée — lecture seule</span>
                                @else
                                    <span class="badge bg-uemf-green-100 text-uemf-green-800">Ouverte</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                Du {{ $y->starts_on?->format('d/m/Y') ?? '—' }} au {{ $y->ends_on?->format('d/m/Y') ?? '—' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @unless ($y->is_closed)
                                <a href="{{ route('years.import', $y) }}" class="btn-primary btn-sm">Importer Excel</a>
                            @endunless
                            @unless ($y->is_current)
                                <form method="POST" action="{{ route('years.current', $y) }}">@csrf
                                    <button class="btn-secondary btn-sm">Définir comme année en cours</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('years.close', $y) }}"
                                  onsubmit="return confirm('{{ $y->is_closed ? 'Réouvrir' : 'Clôturer' }} l\'année {{ $y->name }} ?')">@csrf
                                <button class="btn-secondary btn-sm">{{ $y->is_closed ? 'Réouvrir' : 'Clôturer' }}</button>
                            </form>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
                        @foreach ([['Étudiants', $st ? number_format($st->n, 0, ',', ' ') : '0'], ['Paiements', number_format($payments[$y->id] ?? 0, 0, ',', ' ')],
                                   ['Net exigible', Fmt::money($st->net ?? 0, 0)], ['Encaissé', Fmt::money($st->enc ?? 0, 0)], ['Solde (pén. incl.)', Fmt::money($st->solde ?? 0, 0)]] as [$l, $v])
                            <div class="rounded-lg bg-slate-50 p-3 ring-1 ring-slate-100">
                                <dt class="text-[11px] text-slate-500">{{ $l }}</dt>
                                <dd class="mt-0.5 font-bold tabular-nums text-slate-900">{{ $v }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @unless ($y->is_current)
                        <details class="mt-3 text-sm">
                            <summary class="cursor-pointer text-xs text-rose-600 hover:underline">Supprimer cette année…</summary>
                            <form method="POST" action="{{ route('years.destroy', $y) }}" class="mt-2 flex flex-wrap items-center gap-2 rounded-lg bg-rose-50 p-3 ring-1 ring-rose-200">
                                @csrf @method('DELETE')
                                <span class="text-xs text-rose-800">Supprime définitivement les {{ $st->n ?? 0 }} étudiants et tous leurs paiements. Tapez <b>{{ $y->name }}</b> :</span>
                                <input name="confirm_name" class="input w-36 py-1.5" autocomplete="off">
                                <button class="btn-danger btn-sm">Supprimer</button>
                            </form>
                        </details>
                    @endunless
                </div>
            @empty
                <div class="card p-10 text-center text-slate-400">Aucune année. Créez la première à droite.</div>
            @endforelse
        </div>

        <div class="space-y-4">
            <form method="POST" action="{{ route('years.store') }}" class="card space-y-4 p-5">
                @csrf
                <h2 class="font-semibold text-slate-900">Nouvelle année universitaire</h2>
                <div>
                    <label class="label" for="name">Année</label>
                    <input id="name" name="name" value="{{ old('name', $next.'-'.($next + 1)) }}" class="input" placeholder="2026-2027" required>
                    <p class="mt-1 text-xs text-slate-400">Format 2026-2027 ou 26/27</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label" for="starts_on">Début</label><input type="date" id="starts_on" name="starts_on" value="{{ old('starts_on', $next.'-09-01') }}" class="input"></div>
                    <div><label class="label" for="ends_on">Fin</label><input type="date" id="ends_on" name="ends_on" value="{{ old('ends_on', ($next + 1).'-08-31') }}" class="input"></div>
                </div>
                <button class="btn-primary w-full">Créer l'année</button>
            </form>

            <div class="card p-5 text-sm text-slate-600">
                <h3 class="font-semibold text-slate-800">Comment ça marche ?</h3>
                <ol class="mt-2 list-decimal space-y-1.5 pl-5">
                    <li><b>Créez</b> l'année (ex. 2026-2027).</li>
                    <li><b>Importez</b> son fichier Excel : la feuille Fichier Global et, si disponible, la feuille des paiements.</li>
                    <li>Cliquez <b>« Définir comme année en cours »</b> : elle devient l'année affichée par défaut pour tous.</li>
                    <li><b>Clôturez</b> l'année précédente pour la passer en lecture seule.</li>
                </ol>
                <p class="mt-3 text-xs text-slate-400">Chaque utilisateur peut consulter une autre année avec le sélecteur « Année » en haut de l'écran.</p>
            </div>
        </div>
    </div>
</x-app-layout>
