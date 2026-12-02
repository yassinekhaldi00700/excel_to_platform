@php
    use App\Models\Payment;
    use App\Support\Fmt;
    $user = auth()->user();
    $modes = config('fichier_global.payment_modes');
@endphp
<x-app-layout>
    <x-slot name="title">Paiements</x-slot>
    <x-slot name="header">Paiements — {{ $year->name }}</x-slot>

    {{-- Search --}}
    <div class="card p-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[18rem] flex-1">
                <svg class="pointer-events-none absolute left-3 top-3 h-5 w-5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                <input name="q" value="{{ request('q') }}" autofocus placeholder="Matricule, nom ou CIN de l'étudiant…" class="input py-2.5 pl-10 text-base">
            </div>
            <button class="btn-primary py-2.5">Rechercher</button>
            <a href="{{ route('payments.batch') }}" class="btn-secondary py-2.5">Saisie par lot (Excel)</a>
            <div class="ml-auto rounded-lg bg-uemf-green-50 px-4 py-2 text-right ring-1 ring-uemf-green-200">
                <div class="text-[11px] font-semibold uppercase text-uemf-green-800">Mes encaissements aujourd'hui</div>
                <div class="text-lg font-bold tabular-nums text-uemf-green-800">{{ Fmt::money($todayTotal) }} MAD</div>
            </div>
        </form>
    </div>

    @if (request('q') && ! $student && $matches->isEmpty())
        <div class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">Aucun étudiant trouvé pour « {{ request('q') }} » en {{ $year->name }}.</div>
    @endif

    @if ($matches->isNotEmpty())
        <div class="card mt-4 overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-700">{{ $matches->count() }} étudiant(s) trouvé(s) — choisissez :</div>
            <ul class="divide-y divide-slate-100">
                @foreach ($matches as $m)
                    <li><a href="{{ route('payments.index', ['q' => $m->matricule]) }}" class="flex items-center justify-between gap-3 px-5 py-2.5 hover:bg-brand-50">
                        <span><span class="font-mono font-semibold text-brand-800">{{ $m->matricule }}</span> — {{ $m->nom_prenom }}
                            <span class="text-xs text-slate-500">· {{ $m->ets }} · {{ $m->filiere }} · {{ $m->niveau }}</span></span>
                        <span class="text-sm font-semibold tabular-nums {{ $m->solde_global_penalites > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ Fmt::money($m->solde_global_penalites) }}</span>
                    </a></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($student)
        @php $sp = (float) $student->solde_global_penalites; @endphp
        <div class="mt-4 grid gap-4 xl:grid-cols-5">
            {{-- Student summary --}}
            <div class="card p-5 xl:col-span-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-lg font-bold text-slate-900">{{ $student->nom_prenom }}</div>
                        <div class="mt-0.5 text-sm text-slate-500">
                            <span class="font-mono font-semibold text-brand-800">{{ $student->matricule }}</span> · {{ $student->ets }} · {{ $student->filiere }} · {{ $student->niveau }}
                        </div>
                    </div>
                    <span class="badge {{ $sp > 0.009 ? 'bg-rose-100 text-rose-800' : ($sp < -0.009 ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800') }}">
                        {{ $sp > 0.009 ? 'Débiteur' : ($sp < -0.009 ? 'Créditeur' : 'Soldé') }}
                    </span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ([['Report', $student->report_global, 'bg-slate-50 ring-slate-200'], ['Net exigible', $student->net_exigible, 'bg-yellow-50 ring-yellow-200'],
                               ['Encaissé', $student->encaissement, 'bg-emerald-50 ring-emerald-200'], ['Reste à payer', $sp, $sp > 0 ? 'bg-rose-50 ring-rose-200' : 'bg-emerald-50 ring-emerald-200']] as [$l, $v, $c])
                        <div class="rounded-lg p-3 ring-1 {{ $c }}">
                            <div class="text-[11px] font-medium text-slate-500">{{ $l }}</div>
                            <div class="mt-0.5 text-lg font-bold tabular-nums">{{ Fmt::money($v) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 grid grid-cols-3 gap-3 text-center text-xs">
                    @foreach (['T1' => $student->reliquat_t1, 'T2' => $student->reliquat_t2, 'T3' => $student->reliquat_t3] as $t => $v)
                        <div class="rounded-lg bg-slate-50 px-2 py-1.5 ring-1 ring-slate-100">Reliquat {{ $t }} : <b class="tabular-nums {{ $v > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ Fmt::money($v) }}</b></div>
                    @endforeach
                </div>
            </div>

            {{-- New payment --}}
            <div class="card p-5 xl:col-span-2">
                @if ($year->is_closed)
                    <p class="text-sm text-slate-500">🔒 L'année {{ $year->name }} est clôturée : aucun paiement ne peut être ajouté.</p>
                @else
                    <form method="POST" action="{{ route('payments.store', $student) }}" class="space-y-3" x-data="{ mode: '{{ old('mode', 'Espèces') }}', type: '{{ old('type', 'paiement') }}' }">
                        @csrf
                        <h3 class="font-semibold text-slate-900">Nouveau paiement</h3>
                        @if ($user->isAdmin())
                            <div class="flex gap-2 text-sm">
                                @foreach (['paiement' => 'Paiement', 'remboursement' => 'Remboursement', 'regularisation' => 'Régularisation'] as $k => $l)
                                    <label class="flex-1 cursor-pointer rounded-lg px-2 py-1.5 text-center ring-1" :class="type==='{{ $k }}' ? 'ring-2 ring-brand-500 bg-brand-50 font-semibold' : 'ring-slate-200'">
                                        <input type="radio" name="type" value="{{ $k }}" x-model="type" class="sr-only">{{ $l }}
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <input type="hidden" name="type" value="paiement">
                        @endif
                        <div class="grid grid-cols-2 gap-3">
                            <div class="col-span-2">
                                <label class="label">Montant (MAD) <span class="text-rose-500">*</span></label>
                                <input type="number" name="amount" step="0.01" min="0.01" value="{{ old('amount') }}" required class="input py-2.5 text-right text-lg font-bold tabular-nums" placeholder="0,00">
                                <p x-show="type==='remboursement'" class="mt-1 text-xs text-rose-600">Le remboursement diminue l'encaissement de l'étudiant.</p>
                            </div>
                            <div>
                                <label class="label">Mode <span class="text-rose-500">*</span></label>
                                <select name="mode" x-model="mode" class="input" required>
                                    @foreach ($modes as $m)<option>{{ $m }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label">Date <span class="text-rose-500">*</span></label>
                                <input type="date" name="paid_on" value="{{ old('paid_on', date('Y-m-d')) }}" required class="input">
                            </div>
                            <div x-show="mode==='Chèque'">
                                <label class="label">Échéance chèque</label>
                                <input type="date" name="due_on" value="{{ old('due_on') }}" class="input">
                            </div>
                            <div :class="mode==='Chèque' ? '' : 'col-span-2'">
                                <label class="label">Référence</label>
                                <input name="reference" value="{{ old('reference') }}" class="input" placeholder="N° chèque, virement…">
                            </div>
                            <div class="col-span-2">
                                <label class="label">Commentaire</label>
                                <input name="comment" value="{{ old('comment') }}" class="input">
                            </div>
                        </div>
                        <button class="btn-success w-full py-2.5" onclick="return confirm('Confirmer l\'enregistrement de ce paiement ?')">Enregistrer le paiement</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Payment history of the student --}}
        <div class="card mt-4 overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <span class="text-sm font-semibold text-slate-700">Paiements de {{ $student->nom_prenom }} — {{ $year->name }}</span>
                <span class="text-sm">Total : <b class="tabular-nums">{{ Fmt::money($student->payments->sum('amount')) }} MAD</b></span>
            </div>
            @include('payments._table', ['list' => $student->payments, 'showStudent' => false])
        </div>
    @endif

    {{-- Journal --}}
    <div class="card mt-6 overflow-hidden">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
            <input type="hidden" name="q" value="{{ request('q') }}">
            <div class="mr-auto">
                <div class="text-sm font-semibold text-slate-700">Paiements saisis dans l'application — {{ $year->name }}</div>
                <div class="text-xs text-slate-500">{{ number_format($journalCount, 0, ',', ' ') }} paiement(s) · total {{ Fmt::money($journalTotal) }} MAD</div>
            </div>
            <div><label class="label">Du</label><input type="date" name="from" value="{{ request('from') }}" class="input py-1.5"></div>
            <div><label class="label">Au</label><input type="date" name="to" value="{{ request('to') }}" class="input py-1.5"></div>
            <div><label class="label">Mode</label>
                <select name="mode" class="input py-1.5"><option value="">Tous</option>@foreach ($modes as $m)<option @selected(request('mode') === $m)>{{ $m }}</option>@endforeach</select>
            </div>
            <div><label class="label">Saisi par</label>
                <select name="user_id" class="input py-1.5"><option value="">Tous</option>@foreach ($cashiers as $c)<option value="{{ $c->id }}" @selected(request('user_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            </div>
            <button class="btn-secondary py-1.5">Filtrer</button>
        </form>
        @include('payments._table', ['list' => $payments, 'showStudent' => true])
        <div class="border-t border-slate-100 px-4 py-3">{{ $payments->links() }}</div>
    </div>
</x-app-layout>
