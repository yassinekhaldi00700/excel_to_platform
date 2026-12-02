@php
    use App\Support\Fmt;
    use App\Support\StudentFilter;
    $user = auth()->user();
    $selectCols = array_filter($columns, fn ($c) => ($c['filter'] ?? null) === 'select');
    $numericCols = array_filter($columns, fn ($c) => in_array($c['type'], ['money', 'rate', 'int']));
    $defaultVisible = array_keys(array_filter($columns, fn ($c) => in_array($c['group'], ['yellow', 'blue'])));
    $pinned = ['matricule', 'nom_prenom'];
    $soldeKeys = ['solde_prev', 'solde_cur', 'solde_global', 'solde_global_penalites', 'solde_hors_penalites', 'reliquat_t1', 'reliquat_t2', 'reliquat_t3'];
    $sortUrl = fn ($key) => request()->fullUrlWithQuery(['sort' => $key, 'dir' => ($sort === $key && $dir === 'asc') ? 'desc' : 'asc', 'page' => null]);
@endphp
<x-app-layout>
    <x-slot name="title">Fichier Global</x-slot>
    <x-slot name="header">Fichier Global — {{ number_format($students->total(), 0, ',', ' ') }} étudiant(s)</x-slot>

<div x-data="tableColumns(@js(array_keys($columns)), @js($defaultVisible), @js(array_map(fn ($c) => $c['group'], $columns)))" x-cloak>
    <style x-text="css"></style>

    {{-- Toolbar --}}
    <form method="GET" action="{{ route('students.index') }}" id="filters" x-data="{ panel: {{ $activeFilters > (request()->filled('q') ? 1 : 0) ? 'true' : 'false' }} }">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">

        <div class="card p-3">
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative min-w-[16rem] flex-1">
                    <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher : matricule, nom, CIN, e-mail, filière, observation…" class="input pl-9">
                </div>
                <button type="button" @click="panel=!panel" class="btn-secondary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 4h18l-7 8v6l-4 2v-8L3 4z"/></svg>
                    Filtres
                    @if ($activeFilters)<span class="rounded-full bg-brand-700 px-1.5 text-[11px] text-white">{{ $activeFilters }}</span>@endif
                </button>
                <button class="btn-primary">Rechercher</button>
                @if ($activeFilters)
                    <a href="{{ route('students.index') }}" class="btn-secondary text-rose-600">Réinitialiser</a>
                @endif

                <div class="ml-auto flex flex-wrap items-center gap-2">
                    {{-- Column chooser --}}
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open=!open" class="btn-secondary">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 4v16M15 4v16M4 4h16v16H4z"/></svg>
                            Colonnes <span class="text-xs text-slate-400" x-text="visible.length + '/' + all.length"></span>
                        </button>
                        <div x-show="open" @click.outside="open=false" x-transition
                             class="absolute right-0 z-50 mt-2 w-[22rem] rounded-xl bg-white p-3 shadow-xl ring-1 ring-slate-200">
                            <div class="mb-2 flex flex-wrap gap-1.5">
                                <button type="button" @click="preset('yellow')" class="btn-sm btn bg-yellow-300 text-yellow-950 hover:bg-yellow-400">Jaunes</button>
                                <button type="button" @click="preset('default')" class="btn-sm btn-secondary">Par défaut</button>
                                <button type="button" @click="preset('blue')" class="btn-sm btn bg-sky-600 text-white hover:bg-sky-700">Soldes</button>
                                <button type="button" @click="preset('all')" class="btn-sm btn-secondary">Toutes</button>
                                <button type="button" @click="preset('none')" class="btn-sm btn-secondary">Aucune</button>
                            </div>
                            <div class="max-h-80 space-y-0.5 overflow-y-auto pr-1">
                                @foreach ($columns as $key => $col)
                                    @continue(in_array($key, $pinned))
                                    <label class="flex cursor-pointer items-center gap-2 rounded px-2 py-1 text-sm hover:bg-slate-50">
                                        <input type="checkbox" class="rounded border-slate-300 text-brand-700" :checked="visible.includes('{{ $key }}')" @change="toggle('{{ $key }}')">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-sm {{ $groups[$col['group']]['class'] }}"></span>
                                        <span class="truncate">{{ $col['label'] }}</span>
                                        @if ($col['letter'])<span class="ml-auto text-[10px] text-slate-400">{{ $col['letter'] }}</span>@endif
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <select name="per_page" onchange="this.form.submit()" class="input w-auto py-2" title="Lignes par page">
                        @foreach ([25, 50, 100, 250, 500] as $n)
                            <option value="{{ $n }}" @selected($perPage == $n)>{{ $n }} / page</option>
                        @endforeach
                    </select>

                    @if ($user->canEdit())
                        <a href="{{ route('students.export', request()->query()) }}" class="btn-success" title="Exporter les lignes filtrées (toutes les colonnes)">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                            Export Excel
                        </a>
                    @endif
                    @if ($user->isAdmin())
                        <a href="{{ route('students.create') }}" class="btn-primary">+ Ajouter</a>
                    @endif
                </div>
            </div>

            {{-- Advanced filters --}}
            <div x-show="panel" x-transition class="mt-3 border-t border-slate-100 pt-3">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
                    @foreach ($selectCols as $key => $col)
                        <div>
                            <label class="label">{{ $col['label'] }}</label>
                            <select name="f[{{ $key }}]" class="input {{ request("f.$key") ? 'border-brand-500 ring-1 ring-brand-500' : '' }}">
                                <option value="">Tous</option>
                                @foreach ($options[$key] ?? [] as $opt)
                                    <option value="{{ $opt }}" @selected((string) request("f.$key") === (string) $opt)>{{ $opt === '__empty__' ? '(vide)' : $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div>
                        <label class="label">Statut de paiement</label>
                        <select name="statut" class="input {{ request('statut') ? 'border-brand-500 ring-1 ring-brand-500' : '' }}">
                            <option value="">Tous</option>
                            @foreach (StudentFilter::STATUTS as $k => $l)
                                <option value="{{ $k }}" @selected(request('statut') === $k)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Avantage / bourse</label>
                        <select name="avantage" class="input {{ request('avantage') ? 'border-brand-500 ring-1 ring-brand-500' : '' }}">
                            <option value="">Tous</option>
                            @foreach (StudentFilter::AVANTAGES as $k => $l)
                                <option value="{{ $k }}" @selected(request('avantage') === $k)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Plage de montant</label>
                        <div class="flex gap-2">
                            <select name="range_col" class="input">
                                <option value="">— Colonne —</option>
                                @foreach ($numericCols as $key => $col)
                                    <option value="{{ $key }}" @selected(request('range_col') === $key)>{{ $col['label'] }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="any" name="min" value="{{ request('min') }}" placeholder="Min" class="input w-28">
                            <input type="number" step="any" name="max" value="{{ request('max') }}" placeholder="Max" class="input w-28">
                        </div>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 pb-2 text-sm text-slate-700">
                            <input type="checkbox" name="modified" value="1" @checked(request('modified')) class="rounded border-slate-300 text-brand-700">
                            Modifiés depuis l'import
                        </label>
                    </div>
                </div>
                <div class="mt-3 flex justify-end gap-2">
                    <a href="{{ route('students.index') }}" class="btn-secondary">Réinitialiser</a>
                    <button class="btn-primary">Appliquer les filtres</button>
                </div>
            </div>
        </div>
    </form>

    {{-- Legend --}}
    <div class="my-3 flex flex-wrap items-center gap-3 text-xs text-slate-500">
        @foreach ($groups as $g)
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm {{ $g['class'] }}"></span>{{ $g['label'] }}</span>
        @endforeach
        <span class="flex items-center gap-1.5"><span class="font-mono text-slate-400">ƒ</span> Colonne calculée (formule Excel)</span>
        <span class="ml-auto">Cliquez sur un en-tête pour trier · cliquez sur une ligne pour ouvrir la fiche</span>
    </div>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="max-h-[calc(100vh-17rem)] overflow-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        @foreach ($columns as $key => $col)
                            @php $i = array_search($key, $pinned); @endphp
                            <th class="c-{{ $key }} {{ $groups[$col['group']]['class'] }} {{ $i === 0 ? 'sticky-col-1' : ($i === 1 ? 'sticky-col-2' : '') }} {{ Fmt::isNumeric($key) ? 'text-right' : '' }}"
                                style="{{ in_array($col['type'], ['string', 'text']) ? '' : 'min-width:7rem;' }}{{ $key === 'nom_prenom' ? 'min-width:15rem;' : '' }}"
                                @if (!empty($col['formula'])) title="Formule : {{ $col['formula'] }}" @endif>
                                <a href="{{ $sortUrl($key) }}" class="inline-flex items-end gap-1 hover:underline">
                                    @if (!empty($col['computed']))<span class="font-mono opacity-60">ƒ</span>@endif
                                    <span class="max-w-[11rem] whitespace-normal">{{ $col['label'] }}</span>
                                    @if ($sort === $key)<span>{{ $dir === 'asc' ? '▲' : '▼' }}</span>@endif
                                </a>
                            </th>
                        @endforeach
                        <th class="bg-slate-200 text-slate-700">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $s)
                        <tr class="cursor-pointer" onclick="if(!event.target.closest('a,button'))window.location='{{ route('students.show', $s) }}'">
                            @foreach ($columns as $key => $col)
                                @php
                                    $i = array_search($key, $pinned);
                                    $raw = $s->getAttribute($key);
                                    $num = Fmt::isNumeric($key);
                                    $cls = '';
                                    if ($num && (float) $raw < 0) $cls = 'text-rose-600';
                                    if (in_array($key, $soldeKeys) && (float) $raw > 0) $cls = 'text-rose-700 font-semibold';
                                    if ($key === 'net_exigible' || $key === 'encaissement') $cls .= ' font-semibold';
                                    if ($num && (float) $raw == 0) $cls .= ' text-slate-300';
                                @endphp
                                <td class="c-{{ $key }} {{ $i === 0 ? 'sticky-col-1 font-mono font-semibold text-brand-800' : ($i === 1 ? 'sticky-col-2 font-medium' : '') }} {{ $num ? 'text-right tabular-nums' : '' }} {{ $cls }}">
                                    @if ($key === 'observation' || $key === 'email' || $key === 'filiere')
                                        <span class="block max-w-[16rem] truncate" title="{{ $raw }}">{{ $raw }}</span>
                                    @else
                                        {{ Fmt::value($key, $raw) }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('students.show', $s) }}" class="rounded p-1 text-slate-500 hover:bg-slate-200 hover:text-slate-800" title="Voir">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    @if ($user->canEdit())
                                        <a href="{{ route('students.edit', $s) }}" class="rounded p-1 text-brand-600 hover:bg-brand-100" title="Modifier">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4v16h16v-7M18.5 2.5a2.1 2.1 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 1 }}" class="py-16 text-center text-slate-400">Aucun étudiant ne correspond à ces critères.</td></tr>
                    @endforelse
                </tbody>
                @if ($students->total())
                    <tfoot>
                        <tr>
                            @foreach ($columns as $key => $col)
                                @php $i = array_search($key, $pinned); @endphp
                                <td class="c-{{ $key }} {{ $i === 0 ? 'sticky-col-1' : ($i === 1 ? 'sticky-col-2' : '') }} {{ $col['type'] === 'money' ? 'text-right tabular-nums' : '' }}">
                                    @if ($i === 0) TOTAL
                                    @elseif ($i === 1) <span class="text-xs font-normal text-slate-500">{{ number_format($students->total(), 0, ',', ' ') }} ligne(s) filtrée(s)</span>
                                    @elseif ($col['type'] === 'money') {{ Fmt::money($totals[$key] ?? 0) }}
                                    @endif
                                </td>
                            @endforeach
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">
            {{ $students->onEachSide(1)->links() }}
        </div>
    </div>
</div>

<script>
    function tableColumns(all, defaults, groups) {
        const KEY = 'fg-visible-columns-v1';
        let saved = null;
        try { saved = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
        return {
            all, groups,
            visible: Array.isArray(saved) ? saved.filter(k => all.includes(k)) : [...defaults],
            get css() {
                const pinned = ['matricule', 'nom_prenom'];
                return all.filter(k => !pinned.includes(k) && !this.visible.includes(k)).map(k => `.c-${k}{display:none}`).join('');
            },
            save() { try { localStorage.setItem(KEY, JSON.stringify(this.visible)); } catch (e) {} },
            toggle(k) { this.visible = this.visible.includes(k) ? this.visible.filter(x => x !== k) : [...this.visible, k]; this.save(); },
            preset(p) {
                if (p === 'all') this.visible = [...all];
                else if (p === 'none') this.visible = [];
                else if (p === 'default') this.visible = [...defaults];
                else this.visible = all.filter(k => groups[k] === p);
                this.save();
            },
        };
    }
</script>
</x-app-layout>
