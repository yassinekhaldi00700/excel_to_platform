@php use App\Support\Fmt; @endphp
<x-app-layout>
    <x-slot name="title">Situation étudiant</x-slot>
    <x-slot name="header">Situation financière de l'étudiant</x-slot>

    <div class="card p-5 print:hidden">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[18rem] flex-1">
                <svg class="pointer-events-none absolute left-3 top-3.5 h-5 w-5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                <input name="matricule" value="{{ $q }}" autofocus placeholder="Tapez le matricule de l'étudiant (ou son nom)…"
                       class="input py-3 pl-10 text-lg font-semibold tracking-wide">
            </div>
            <button class="btn-primary px-6 py-3">Afficher la situation</button>
            @if ($student)
                <button type="button" onclick="window.print()" class="btn-secondary py-3">🖨 Imprimer</button>
            @endif
        </form>
        <p class="mt-2 text-xs text-slate-400">Année affichée : <b>{{ $year?->name }}</b>{{ $previous ? ' et '.$previous['year']->name : '' }} — changez d'année avec le sélecteur en haut.</p>
    </div>

    @if ($q !== '' && ! $student && $matches->isEmpty())
        <div class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
            Aucun étudiant trouvé pour « {{ $q }} » en {{ $year?->name }}.
        </div>
    @endif

    @if ($matches->isNotEmpty())
        <div class="card mt-4 overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700">Plusieurs étudiants correspondent — choisissez :</div>
            <ul class="divide-y divide-slate-100">
                @foreach ($matches as $m)
                    <li><a href="{{ route('situation.index', ['matricule' => $m->matricule]) }}" class="block px-5 py-2.5 hover:bg-brand-50">
                        <span class="font-mono font-semibold text-brand-800">{{ $m->matricule }}</span> — {{ $m->nom_prenom }}
                        <span class="text-xs text-slate-500">· {{ $m->ets }} · {{ $m->filiere }} · {{ $m->niveau }}</span>
                    </a></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($student)
        @php $rn = $current['resteNet']; @endphp
        {{-- Identity --}}
        <div class="card mt-4 p-5">
            <div class="hidden print:mb-4 print:flex print:items-center print:justify-between">
                <img src="{{ asset('images/logo-uemf.png') }}" class="h-14" alt="UEMF">
                <div class="text-right text-xs text-slate-500">Situation financière éditée le {{ now()->format('d/m/Y à H:i') }}</div>
            </div>
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Matricule</div>
                    <div class="font-mono text-2xl font-bold text-brand-700">{{ $student->matricule }}</div>
                    <div class="mt-1 text-xl font-bold text-slate-900">{{ $student->nom_prenom }}</div>
                    <div class="mt-1 text-sm text-slate-600">{{ $student->ets }} · {{ $student->filiere }} · {{ $student->niveau }}</div>
                    @if ($student->fondation && $student->fondation !== '-')<div class="text-xs text-slate-500">Fondation / partenaire : {{ $student->fondation }}</div>@endif
                </div>
                <div class="rounded-xl px-6 py-4 text-right ring-1 {{ $rn > 0.009 ? 'bg-rose-50 ring-rose-200' : ($rn < -0.009 ? 'bg-sky-50 ring-sky-200' : 'bg-emerald-50 ring-emerald-200') }}">
                    <div class="text-xs font-semibold uppercase tracking-wide {{ $rn > 0.009 ? 'text-rose-700' : ($rn < -0.009 ? 'text-sky-700' : 'text-emerald-700') }}">
                        {{ $rn > 0.009 ? 'Reste à payer' : ($rn < -0.009 ? 'Crédit en faveur de l\'étudiant' : 'Situation soldée') }}
                    </div>
                    <div class="text-3xl font-extrabold tabular-nums {{ $rn > 0.009 ? 'text-rose-700' : ($rn < -0.009 ? 'text-sky-700' : 'text-emerald-700') }}">{{ Fmt::money(abs($rn)) }} <span class="text-base font-semibold">MAD</span></div>
                    <div class="text-xs text-slate-500">au titre de {{ $year->name }} (pénalités incluses)</div>
                </div>
            </div>
        </div>

        {{-- Statements side by side --}}
        <div class="mt-4 grid gap-4 {{ $previous ? 'xl:grid-cols-2' : '' }} print:grid-cols-2">
            @if ($previous)
                @include('situation._statement', ['st' => $previous, 'muted' => true])
            @endif
            @include('situation._statement', ['st' => $current, 'muted' => false])
        </div>
    @endif
</x-app-layout>
