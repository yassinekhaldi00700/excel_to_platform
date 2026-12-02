@php
    use App\Support\Fmt;
    $isNew = ! $student->exists;
    $datalists = $options; // suggestions for text fields that have filter values
@endphp
<x-app-layout>
    <x-slot name="title">{{ $isNew ? 'Nouvel étudiant' : 'Modifier '.$student->nom_prenom }}</x-slot>
    <x-slot name="header">{{ $isNew ? 'Nouvel étudiant' : 'Modifier : '.$student->matricule.' — '.$student->nom_prenom }}</x-slot>

    <form method="POST" action="{{ $isNew ? route('students.store') : route('students.update', $student) }}">
        @csrf
        @unless ($isNew) @method('PUT') @endunless

        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
            <div>
                <span class="font-semibold">Colonnes calculées (ƒ)</span> : Report global, NET EXIGIBLE, Tranche 3, Soldes et Reliquats sont
                recalculés automatiquement avec les formules du fichier Excel à l'enregistrement.
            </div>
            @unless ($isNew)
                <label class="flex items-center gap-2 font-medium">
                    <input type="hidden" name="recalculate" value="0">
                    <input type="checkbox" name="recalculate" value="1" checked class="rounded border-amber-400 text-amber-600">
                    Recalculer
                </label>
            @endunless
        </div>

        <div class="space-y-4">
            @foreach ($sections as $title => $keys)
                <div class="card">
                    <div class="border-b border-slate-100 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-700 rounded-t-xl">{{ $title }}</div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($keys as $key)
                            @php
                                $col = $columns[$key];
                                $computed = $col['computed'] ?? false;
                                $value = old($key, $student->getRawOriginal($key) ?? $student->getAttribute($key));
                                if (in_array($col['type'], ['money', 'rate']) && is_string($value) && str_contains($value, '.')) { $value = rtrim(rtrim((string) $value, '0'), '.'); }
                            @endphp
                            <div class="{{ $col['type'] === 'text' ? 'sm:col-span-2 lg:col-span-3 xl:col-span-4' : '' }} {{ $key === 'nom_prenom' || $key === 'filiere' || $key === 'email' ? 'sm:col-span-2' : '' }}">
                                <label for="{{ $key }}" class="label flex items-center gap-1.5" @if(!empty($col['formula'])) title="Formule : {{ $col['formula'] }}" @endif>
                                    <span class="h-2 w-2 rounded-sm {{ config('fichier_global.groups.'.$col['group'].'.class') }}"></span>
                                    {{ $col['label'] }}
                                    @if ($computed)<span class="font-mono normal-case text-slate-400">ƒ auto</span>@endif
                                    @if (in_array($key, ['matricule', 'nom_prenom']))<span class="text-rose-500">*</span>@endif
                                </label>

                                @if ($computed)
                                    <div class="input bg-slate-100 text-right tabular-nums text-slate-500 cursor-not-allowed py-2">{{ Fmt::value($key, $student->getAttribute($key)) ?: '—' }}</div>
                                @elseif ($col['type'] === 'text')
                                    <textarea id="{{ $key }}" name="{{ $key }}" rows="3" class="input">{{ $value }}</textarea>
                                @elseif (in_array($key, ['ajournement', 'declare_inscrit']))
                                    <select id="{{ $key }}" name="{{ $key }}" class="input">
                                        <option value=""></option>
                                        @foreach (['OUI', 'NON'] as $o)<option @selected($value === $o)>{{ $o }}</option>@endforeach
                                    </select>
                                @elseif ($key === 'sexe')
                                    <select id="{{ $key }}" name="{{ $key }}" class="input">
                                        <option value=""></option>
                                        <option value="F" @selected($value === 'F')>F</option>
                                        <option value="M" @selected($value === 'M')>M</option>
                                    </select>
                                @else
                                    <div class="relative">
                                        <input id="{{ $key }}" name="{{ $key }}" value="{{ $value }}"
                                               @if (in_array($col['type'], ['money', 'rate', 'int'])) type="number" step="any" class="input text-right tabular-nums {{ $col['type'] === 'rate' ? 'pr-16' : '' }}"
                                               @else type="{{ $key === 'email' ? 'email' : 'text' }}" class="input" @endif
                                               @if (isset($datalists[$key])) list="dl-{{ $key }}" @endif
                                               @if (in_array($key, ['matricule', 'nom_prenom'])) required @endif>
                                        @if ($col['type'] === 'rate')
                                            <span class="pointer-events-none absolute right-3 top-2 text-xs text-slate-400">0.5 = 50%</span>
                                        @endif
                                    </div>
                                    @if (isset($datalists[$key]))
                                        <datalist id="dl-{{ $key }}">
                                            @foreach ($datalists[$key] as $opt)
                                                @if ($opt !== '__empty__')<option value="{{ $opt }}">@endif
                                            @endforeach
                                        </datalist>
                                    @endif
                                @endif
                                @error($key)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="sticky bottom-0 z-20 -mx-4 mt-4 flex justify-end gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
            <a href="{{ $isNew ? route('students.index') : route('students.show', $student) }}" class="btn-secondary">Annuler</a>
            <button class="btn-primary">{{ $isNew ? 'Créer l\'étudiant' : 'Enregistrer les modifications' }}</button>
        </div>
    </form>
</x-app-layout>
