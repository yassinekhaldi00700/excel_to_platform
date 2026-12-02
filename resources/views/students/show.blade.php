@php use App\Support\Fmt; $user = auth()->user(); $sp = (float) $student->solde_global_penalites; @endphp
<x-app-layout>
    <x-slot name="title">{{ $student->nom_prenom }}</x-slot>
    <x-slot name="header">Fiche étudiant</x-slot>

    {{-- Header card --}}
    <div class="card p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-brand-100 text-xl font-bold text-brand-800">
                    {{ mb_strtoupper(mb_substr($student->nom_prenom, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $student->nom_prenom }}</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                        <span class="font-mono font-semibold text-brand-800">{{ $student->matricule }}</span>
                        <span>·</span><span class="badge bg-slate-100 text-slate-700">{{ $student->ets }}</span>
                        <span>{{ $student->filiere }}</span><span>·</span><span class="font-medium">{{ $student->niveau }}</span>
                        @if ($sp > 0.009)
                            <span class="badge bg-rose-100 text-rose-800">Débiteur</span>
                        @elseif ($sp < -0.009)
                            <span class="badge bg-sky-100 text-sky-800">Créditeur</span>
                        @else
                            <span class="badge bg-emerald-100 text-emerald-800">Soldé</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ url()->previous() !== url()->current() && str_contains(url()->previous(), '/etudiants') ? url()->previous() : route('students.index') }}" class="btn-secondary">← Retour</a>
                <a href="{{ route('situation.index', ['matricule' => $student->matricule]) }}" class="btn-secondary">Situation</a>
                @if ($user->canEdit() && ! $student->year?->is_closed)
                    <a href="{{ route('students.edit', $student) }}" class="btn-primary">Modifier</a>
                @endif
                @if ($user->isAdmin() && ! $student->year?->is_closed)
                    <form method="POST" action="{{ route('students.destroy', $student) }}" onsubmit="return confirm('Supprimer définitivement cet étudiant ? Cette action sera journalisée.')">
                        @csrf @method('DELETE')
                        <button class="btn-danger">Supprimer</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ([['NET EXIGIBLE', $student->net_exigible, 'bg-yellow-50 ring-yellow-200'], ['Encaissement', $student->encaissement, 'bg-emerald-50 ring-emerald-200'], ['Solde global', $student->solde_global, 'bg-sky-50 ring-sky-200'], ['Solde incl. pénalités', $student->solde_global_penalites, $sp > 0 ? 'bg-rose-50 ring-rose-200' : 'bg-emerald-50 ring-emerald-200']] as [$l, $v, $c])
                <div class="rounded-lg p-3 ring-1 {{ $c }}">
                    <div class="text-xs font-medium text-slate-500">{{ $l }}</div>
                    <div class="mt-1 text-xl font-bold tabular-nums">{{ Fmt::money($v) }} <span class="text-xs font-normal text-slate-400">MAD</span></div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            @foreach ($sections as $title => $keys)
                <div class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-700">{{ $title }}</div>
                    <dl class="grid sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($keys as $key)
                            @php $col = $columns[$key]; $v = $student->getAttribute($key); @endphp
                            <div class="border-b border-r border-slate-100 px-5 py-2.5 {{ $key === 'observation' ? 'sm:col-span-2 lg:col-span-3' : '' }}">
                                <dt class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500"
                                    @if (!empty($col['formula'])) title="Formule : {{ $col['formula'] }}" @endif>
                                    <span class="h-2 w-2 shrink-0 rounded-sm {{ config('fichier_global.groups.'.$col['group'].'.class') }}"></span>
                                    {{ $col['label'] }}
                                    @if (!empty($col['computed']))<span class="font-mono text-slate-400">ƒ</span>@endif
                                </dt>
                                <dd class="mt-0.5 text-sm {{ Fmt::isNumeric($key) ? 'tabular-nums font-semibold' : '' }} {{ Fmt::isNumeric($key) && (float) $v < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                    @php $f = Fmt::value($key, $v); @endphp
                                    {!! $f === '' ? '<span class="text-slate-300">—</span>' : nl2br(e($f)) !!}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endforeach

            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-5 py-2.5">
                    <span class="text-sm font-semibold text-slate-700">Paiements {{ $student->year?->name }} ({{ $student->payments->count() }})</span>
                    <span class="flex items-center gap-3 text-sm">
                        Total : <b class="tabular-nums">{{ Fmt::money($student->payments->sum('amount')) }} MAD</b>
                        @if ($user->canPay() && ! $student->year?->is_closed)
                            <a href="{{ route('payments.index', ['q' => $student->matricule]) }}" class="btn-success btn-sm">+ Paiement</a>
                        @endif
                    </span>
                </div>
                @include('payments._table', ['list' => $student->payments, 'showStudent' => false])
            </div>
        </div>

        <div class="space-y-4">
            <div class="card p-5 text-sm">
                <div class="font-semibold text-slate-700">Informations</div>
                <dl class="mt-3 space-y-2 text-slate-600">
                    <div class="flex justify-between"><dt>Créé le</dt><dd>{{ $student->created_at?->format('d/m/Y H:i') }}</dd></div>
                    <div class="flex justify-between"><dt>Dernière modif.</dt><dd>{{ $student->updated_at?->format('d/m/Y H:i') }}</dd></div>
                    <div class="flex justify-between"><dt>Par</dt><dd>{{ $student->updatedBy?->name ?? '—' }}</dd></div>
                </dl>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">Historique des modifications</div>
                <ol class="divide-y divide-slate-100">
                    @forelse ($history as $log)
                        <li class="px-5 py-3 text-sm" x-data="{ open: false }">
                            <div class="flex items-center gap-2">
                                <span class="badge {{ $log->actionClass() }}">{{ $log->actionLabel() }}</span>
                                <span class="font-medium">{{ $log->user_name ?? 'Système' }}</span>
                                <span class="ml-auto text-xs text-slate-400" title="{{ $log->created_at->format('d/m/Y H:i:s') }}">{{ $log->created_at->diffForHumans() }}</span>
                            </div>
                            @if ($log->changes)
                                <button @click="open=!open" class="mt-1 text-xs text-brand-700 hover:underline" x-text="open ? 'Masquer le détail' : '{{ count($log->changes) }} champ(s) modifié(s) — voir'"></button>
                                <table x-show="open" x-cloak class="mt-2 w-full text-xs">
                                    @foreach ($log->changes as $field => $c)
                                        <tr class="border-t border-slate-100">
                                            <td class="py-1 pr-2 text-slate-500">{{ $log->fieldLabel($field) }}</td>
                                            <td class="py-1 pr-2 text-rose-600 line-through">{{ Fmt::logValue('student', $field, $c['old'] ?? null) }}</td>
                                            <td class="py-1 text-emerald-700 font-semibold">{{ Fmt::logValue('student', $field, $c['new'] ?? null) }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-slate-400">Aucune modification depuis l'import.</li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>
</x-app-layout>
