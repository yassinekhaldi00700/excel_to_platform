<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Connexion — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-slate-900">
<div class="flex min-h-screen">
    <div class="relative hidden w-1/2 overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900 lg:flex lg:flex-col lg:justify-between p-12">
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-brand-400/30 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-uemf-green/25 blur-3xl"></div>
        <div class="relative flex items-center gap-3">
            <div class="rounded-2xl bg-white px-5 py-3 shadow-lg">
                <img src="{{ asset('images/logo-uemf.png') }}" alt="UEMF — Euromed University of Fes" class="h-16 w-auto">
            </div>
        </div>
        <div class="relative">
            <h2 class="text-4xl font-extrabold leading-tight text-white">Suivi financier<br>des étudiants <span class="text-uemf-green">2025-2026</span></h2>
            <p class="mt-4 max-w-md text-brand-100">Frais, bourses, échéancier, encaissements et soldes — centralisés, filtrables et tracés.</p>
            <div class="mt-8 grid max-w-md grid-cols-3 gap-4 text-center">
                <div class="rounded-xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur"><div class="text-xl font-bold text-white">3 rôles</div><div class="text-xs text-brand-200">Admin · Éditeur · Lecteur</div></div>
                <div class="rounded-xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur"><div class="text-xl font-bold text-white">Filtres</div><div class="text-xs text-brand-200">Recherche avancée</div></div>
                <div class="rounded-xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur"><div class="text-xl font-bold text-white">Journal</div><div class="text-xs text-brand-200">Qui a fait quoi</div></div>
            </div>
        </div>
        <div class="relative text-xs text-brand-200">© {{ date('Y') }} UEMF — Direction des Systèmes d'Information</div>
    </div>
    <div class="flex w-full items-center justify-center bg-slate-50 px-6 lg:w-1/2">
        <div class="absolute left-0 right-0 top-0 h-1 bg-gradient-to-r from-brand-700 to-uemf-green lg:hidden"></div>
        <div class="w-full max-w-md">
            {{ $slot }}
        </div>
    </div>
</div>
</body>
</html>
