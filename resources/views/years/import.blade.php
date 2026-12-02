<x-app-layout>
    <x-slot name="title">Import {{ $year->name }}</x-slot>
    <x-slot name="header">Importer les données de l'année {{ $year->name }}</x-slot>

    <div class="mb-4 flex items-center gap-3 text-sm">
        <a href="{{ route('years.index') }}" class="btn-secondary btn-sm">← Années</a>
        <span class="flex items-center gap-2">
            <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $step === 1 ? 'bg-brand-700 text-white' : 'bg-uemf-green text-white' }}">{{ $step === 1 ? '1' : '✓' }}</span> Fichier
            <span class="h-px w-8 bg-slate-300"></span>
            <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $step === 2 ? 'bg-brand-700 text-white' : 'bg-slate-200 text-slate-500' }}">2</span> Feuilles & lancement
        </span>
    </div>

    @if ($step === 1)
        <form method="POST" action="{{ route('years.import.upload', $year) }}" enctype="multipart/form-data" class="card max-w-3xl p-6"
              x-data="{ name: '', loading: false }" @submit="loading = true">
            @csrf
            <h2 class="font-semibold text-slate-900">1. Choisissez le classeur Excel de {{ $year->name }}</h2>
            <p class="mt-1 text-sm text-slate-500">Le fichier doit contenir une feuille au format « Fichier Global ». Une feuille « Fichier des paiements » est facultative.</p>
            <label class="mt-5 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center hover:border-brand-400 hover:bg-brand-50/40">
                <svg class="h-10 w-10 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                <span class="mt-2 text-sm font-semibold text-slate-700" x-text="name || 'Cliquez pour choisir le fichier .xlsx'"></span>
                <span class="text-xs text-slate-400">100 Mo maximum</span>
                <input type="file" name="file" accept=".xlsx" class="hidden" required @change="name = $event.target.files[0]?.name">
            </label>
            <div class="mt-5 flex justify-end">
                <button class="btn-primary" :disabled="loading"><span x-text="loading ? 'Lecture du fichier…' : 'Continuer →'"></span></button>
            </div>
        </form>
    @else
        <form method="POST" action="{{ route('years.import.run', $year) }}" class="card max-w-3xl space-y-5 p-6"
              x-data="{ mode: 'replace', loading: false }" @submit="loading = true">
            @csrf
            <h2 class="font-semibold text-slate-900">2. Feuilles à importer — <span class="text-brand-700">{{ $fileName }}</span></h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Feuille « Fichier Global » <span class="text-rose-500">*</span></label>
                    <select name="fg_sheet" class="input" required>
                        @foreach ($sheets as $s)<option @selected($guess['fg'] === $s)>{{ $s }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Feuille « Fichier des paiements »</label>
                    <select name="pay_sheet" class="input">
                        <option value="">— Aucune (pas de détail des paiements) —</option>
                        @foreach ($sheets as $s)<option @selected($guess['pay'] === $s)>{{ $s }}</option>@endforeach
                    </select>
                </div>
            </div>
            <p class="rounded-lg bg-sky-50 px-4 py-2.5 text-xs text-sky-800 ring-1 ring-sky-200">
                Les paiements (paiement 1 à 20, remboursements, régularisations) sont reliés aux étudiants par le <b>matricule</b>.
                L'ENCAISSEMENT de chaque étudiant sera toujours égal à la somme de ses paiements ; si le fichier des paiements ne correspond
                pas exactement au Fichier Global, une ligne « Ajustement import » est ajoutée pour conserver les montants d'Excel.
            </p>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="cursor-pointer rounded-xl p-4 ring-1 transition" :class="mode==='replace' ? 'ring-2 ring-brand-500 bg-brand-50' : 'ring-slate-200'">
                    <input type="radio" name="mode" value="replace" x-model="mode" class="text-brand-700">
                    <span class="ml-1 font-semibold">Remplacer l'année</span>
                    <p class="mt-1 text-xs text-slate-500">Supprime les étudiants et paiements actuels de {{ $year->name }}, puis importe le fichier. Recommandé pour un premier import.</p>
                </label>
                <label class="cursor-pointer rounded-xl p-4 ring-1 transition" :class="mode==='upsert' ? 'ring-2 ring-brand-500 bg-brand-50' : 'ring-slate-200'">
                    <input type="radio" name="mode" value="upsert" x-model="mode" class="text-brand-700">
                    <span class="ml-1 font-semibold">Mettre à jour</span>
                    <p class="mt-1 text-xs text-slate-500">Met à jour les étudiants existants (par matricule) et ajoute les nouveaux. Les paiements saisis dans l'application sont conservés.</p>
                </label>
            </div>
            <label x-show="mode==='replace'" class="flex items-center gap-2 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200">
                <input type="checkbox" name="confirm_replace" value="1" class="rounded border-rose-300 text-rose-600">
                Je confirme remplacer toutes les données de {{ $year->name }}.
            </label>

            <div class="flex justify-between border-t border-slate-100 pt-4">
                <a href="{{ route('years.import', $year) }}" class="btn-secondary">Changer de fichier</a>
                <button class="btn-primary" :disabled="loading">
                    <svg x-show="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" class="opacity-75"/></svg>
                    <span x-text="loading ? 'Import en cours (peut prendre 1 minute)…' : 'Lancer l\'import'"></span>
                </button>
            </div>
        </form>
    @endif
</x-app-layout>
