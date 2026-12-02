<x-guest-layout>
    <img src="{{ asset('images/logo-uemf.png') }}" alt="UEMF — Euromed University of Fes" class="mx-auto mb-8 h-20 w-auto lg:hidden">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-brand-700">Connexion</h1>
        <div class="mt-2 h-1 w-12 rounded-full bg-uemf-green"></div>
        <p class="mt-1 text-sm text-slate-500">Accédez au Fichier Global avec votre compte.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="label">Adresse e-mail</label>
            <input id="email" class="input py-2.5" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nom@uemf.ma">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <label for="password" class="label">Mot de passe</label>
            <input id="password" class="input py-2.5" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <label for="remember_me" class="flex items-center gap-2 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-brand-700 focus:ring-brand-500" name="remember">
            Se souvenir de moi
        </label>
        <button class="btn-primary w-full py-2.5">Se connecter</button>
        <p class="text-center text-xs text-slate-400">Mot de passe oublié ? Contactez un administrateur.</p>
    </form>
</x-guest-layout>
