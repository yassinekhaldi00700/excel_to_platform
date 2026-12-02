<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-800">
@php
    $u = auth()->user();
    $selYear = \App\Support\Year::selected();
    $allYears = \App\Models\AcademicYear::orderByDesc('start_year')->get(['id', 'name', 'is_current', 'is_closed']);
    $nav = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Tableau de bord', 'icon' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z', 'show' => $u->isAdmin()],
        ['route' => 'students.index', 'match' => 'students.*', 'label' => 'Fichier Global', 'icon' => 'M3 5h18M3 10h18M3 15h18M3 20h18M8 5v15M14 5v15', 'show' => $u->canSeeTable()],
        ['route' => 'payments.index', 'match' => 'payments.index', 'label' => 'Paiements', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'show' => $u->canPay()],
        ['route' => 'payments.batch', 'match' => 'payments.batch*', 'label' => 'Paiements par lot', 'icon' => 'M4 7v10c0 2 1 3 3 3h10c2 0 3-1 3-3V7M4 7c0-2 1-3 3-3h10c2 0 3 1 3 3M4 7h16M9 12l2 2 4-4', 'show' => $u->canPay()],
        ['route' => 'situation.index', 'match' => 'situation.*', 'label' => 'Situation étudiant', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z', 'show' => true],
        ['route' => 'years.index', 'match' => 'years.*', 'label' => 'Années universitaires', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'show' => $u->isAdmin()],
        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Utilisateurs', 'icon' => 'M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-4a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z', 'show' => $u->isAdmin()],
        ['route' => 'logs.index', 'match' => 'logs.*', 'label' => "Journal d'activité", 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'show' => $u->isAdmin()],
    ];
@endphp
<div x-data="{ sidebar: false, collapsed: JSON.parse(localStorage.getItem('sb-collapsed') ?? 'false') }"
     x-init="$watch('collapsed', v => localStorage.setItem('sb-collapsed', v))" class="min-h-screen">

    {{-- Mobile overlay --}}
    <div x-show="sidebar" x-cloak @click="sidebar=false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside :class="[sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', collapsed ? 'lg:w-20' : 'lg:w-64']"
           class="print:hidden fixed inset-y-0 left-0 z-50 w-64 transform bg-gradient-to-b from-brand-700 to-brand-900 text-brand-100 shadow-xl transition-all duration-200 flex flex-col">
        <a href="{{ route('home') }}" class="flex h-16 items-center gap-3 border-b border-white/10 px-4 hover:bg-white/5">
            <span class="flex h-9 shrink-0 items-center rounded-lg bg-white px-2 shadow" :class="collapsed ? 'w-9 justify-center px-1' : ''">
                <img x-show="!collapsed" src="{{ asset('images/wordmark-uemf.png') }}" alt="UEMF" class="h-5 w-auto">
                <img x-show="collapsed" x-cloak src="{{ asset('images/emblem-uemf.png') }}" alt="UEMF" class="h-6 w-6">
            </span>
            <span x-show="!collapsed" class="leading-tight">
                <span class="block text-sm font-bold text-white">Fichier Global</span>
                <span class="block text-[11px] text-brand-200">2025-2026</span>
            </span>
        </a>
        <nav class="flex-1 space-y-1 p-3">
            @foreach ($nav as $item)
                @continue(! $item['show'])
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                   class="group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $active ? 'bg-white/15 text-white shadow-sm' : 'text-brand-100 hover:bg-white/10 hover:text-white' }}">
                    @if ($active)<span class="absolute inset-y-1.5 left-0 w-1 rounded-r bg-uemf-green"></span>@endif
                    <svg class="h-5 w-5 shrink-0 {{ $active ? 'text-uemf-green' : 'text-brand-200 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                    <span x-show="!collapsed">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <button @click="collapsed=!collapsed" class="hidden lg:flex w-full items-center gap-3 rounded-lg px-3 py-2 text-xs text-brand-200 hover:bg-white/10 hover:text-white">
                <svg class="h-4 w-4 transition" :class="collapsed && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                <span x-show="!collapsed">Réduire le menu</span>
            </button>
        </div>
    </aside>

    {{-- Main --}}
    <div :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'" class="transition-all duration-200 print:!pl-0">
        <header class="print:hidden sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button @click="sidebar=true" class="lg:hidden rounded-md p-2 text-slate-500 hover:bg-slate-100">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="min-w-0 flex-1">
                @isset($header)
                    <h1 class="truncate text-lg font-bold text-slate-900">{{ $header }}</h1>
                @endisset
            </div>

            {{-- Academic year selector --}}
            @if ($allYears->count())
                <form method="POST" action="{{ route('years.select') }}" class="flex items-center gap-2">
                    @csrf
                    <label for="year_id" class="hidden text-xs font-semibold uppercase tracking-wide text-slate-500 md:block">Année</label>
                    <select id="year_id" name="year_id" onchange="this.form.submit()"
                            class="rounded-lg border-brand-200 bg-brand-50 py-1.5 pl-3 pr-8 text-sm font-semibold text-brand-800 focus:border-brand-500 focus:ring-brand-500">
                        @foreach ($allYears as $y)
                            <option value="{{ $y->id }}" @selected($selYear?->id === $y->id)>{{ $y->name }}{{ $y->is_current ? ' (en cours)' : '' }}{{ $y->is_closed ? ' — clôturée' : '' }}</option>
                        @endforeach
                    </select>
                </form>
            @endif

            <div x-data="{ open: false }" class="relative">
                <button @click="open=!open" class="flex items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-slate-100">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white ring-2 ring-uemf-green">
                        {{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}
                    </div>
                    <div class="hidden text-left sm:block leading-tight">
                        <div class="text-sm font-semibold text-slate-800">{{ $u->name }}</div>
                        <span class="badge {{ $u->roleClass() }} mt-0.5">{{ $u->roleLabel() }}</span>
                    </div>
                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" x-cloak @click.outside="open=false" x-transition
                     class="absolute right-0 mt-2 w-56 rounded-xl bg-white py-1 shadow-lg ring-1 ring-slate-200">
                    <div class="px-4 py-2 text-xs text-slate-500 border-b border-slate-100">{{ $u->email }}</div>
                    <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm hover:bg-slate-50">Mon profil</a>
                    <a href="{{ route('profile.edit') }}#password" class="block px-4 py-2 text-sm hover:bg-slate-50">Changer mon mot de passe</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="block w-full px-4 py-2 text-left text-sm text-rose-600 hover:bg-rose-50">Se déconnecter</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="p-4 sm:p-6">
            @if ($selYear && ! $selYear->is_current)
                <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg bg-amber-50 px-4 py-2.5 text-sm text-amber-900 ring-1 ring-amber-200 print:hidden">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                    Vous consultez l'année <b>{{ $selYear->name }}</b>{{ $selYear->is_closed ? ' (clôturée — lecture seule)' : '' }}, qui n'est pas l'année en cours.
                </div>
            @endif
            {{-- Flash messages --}}
            @foreach (['success' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'info' => 'bg-sky-50 text-sky-800 ring-sky-200', 'error' => 'bg-rose-50 text-rose-800 ring-rose-200'] as $type => $cls)
                @if (session($type))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition
                         class="mb-4 flex items-start justify-between gap-4 rounded-lg px-4 py-3 text-sm ring-1 {{ $cls }}">
                        <span>{{ session($type) }}</span>
                        <button @click="show=false" class="opacity-60 hover:opacity-100">&times;</button>
                    </div>
                @endif
            @endforeach
            @if ($errors->any() && ! ($hideErrorSummary ?? false))
                <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200">
                    <div class="font-semibold mb-1">Veuillez corriger les erreurs suivantes :</div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
