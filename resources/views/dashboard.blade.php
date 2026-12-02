@php use App\Support\Fmt; @endphp
<x-app-layout>
    <x-slot name="header">Tableau de bord — {{ \App\Support\Year::selected()?->name }}</x-slot>

    @php
        $cards = [
            ['Étudiants', number_format($kpi->total, 0, ',', ' '), 'inscrits dans le fichier', 'text-brand-700 bg-brand-50', route('students.index')],
            ['Net exigible', Fmt::money($kpi->net_exigible, 0), 'MAD — année 25-26', 'text-amber-700 bg-amber-50', null],
            ['Encaissement', Fmt::money($kpi->encaissement, 0), 'MAD encaissés', 'text-emerald-700 bg-emerald-50', null],
            ['Solde global (pén. incl.)', Fmt::money($kpi->solde_penalites, 0), 'MAD restant dû', 'text-rose-700 bg-rose-50', route('students.index', ['statut' => 'debiteur', 'sort' => 'solde_global_penalites', 'dir' => 'desc'])],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as [$label, $value, $sub, $cls, $link])
            <a @if($link) href="{{ $link }}" @endif class="card p-5 {{ $link ? 'hover:ring-brand-300 transition' : '' }}">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ $value }}</div>
                <div class="mt-1 inline-flex rounded-md px-2 py-0.5 text-xs font-medium {{ $cls }}">{{ $sub }}</div>
            </a>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <div class="text-sm font-semibold text-slate-700">Taux de recouvrement</div>
            <p class="text-xs text-slate-500">Encaissement / (Report global + Net exigible)</p>
            <div class="mt-4 flex items-end gap-2">
                <span class="text-4xl font-extrabold text-slate-900">{{ number_format($taux, 1, ',', ' ') }}</span><span class="mb-1 text-lg text-slate-500">%</span>
            </div>
            <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-emerald-400" style="width: {{ $taux }}%"></div>
            </div>
            <dl class="mt-5 grid grid-cols-3 gap-2 text-center">
                <a href="{{ route('students.index', ['statut' => 'debiteur']) }}" class="rounded-lg bg-rose-50 p-2 hover:ring-1 ring-rose-200"><dt class="text-[11px] text-rose-700">Débiteurs</dt><dd class="text-lg font-bold text-rose-800">{{ $kpi->debiteurs }}</dd></a>
                <a href="{{ route('students.index', ['statut' => 'solde']) }}" class="rounded-lg bg-emerald-50 p-2 hover:ring-1 ring-emerald-200"><dt class="text-[11px] text-emerald-700">Soldés</dt><dd class="text-lg font-bold text-emerald-800">{{ $kpi->soldes }}</dd></a>
                <a href="{{ route('students.index', ['statut' => 'crediteur']) }}" class="rounded-lg bg-sky-50 p-2 hover:ring-1 ring-sky-200"><dt class="text-[11px] text-sky-700">Créditeurs</dt><dd class="text-lg font-bold text-sky-800">{{ $kpi->crediteurs }}</dd></a>
            </dl>
        </div>

        <div class="card p-5 lg:col-span-2">
            <div class="text-sm font-semibold text-slate-700">Reliquats & autres montants</div>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ([
                    ['Report global (24-25)', $kpi->report_global],
                    ['Pénalités 25-26', $kpi->penalites],
                    ['Bourses & réductions', $kpi->avantages],
                    ['Reliquat T1', $kpi->reliquat_t1],
                    ['Reliquat T2', $kpi->reliquat_t2],
                    ['Reliquat T3', $kpi->reliquat_t3],
                ] as [$l, $v])
                    <div class="rounded-lg bg-slate-50 p-3 ring-1 ring-slate-100">
                        <div class="text-xs text-slate-500">{{ $l }}</div>
                        <div class="mt-1 text-lg font-bold text-slate-900">{{ Fmt::money($v, 0) }} <span class="text-xs font-normal text-slate-400">MAD</span></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <div class="card overflow-hidden xl:col-span-2">
            <div class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">Situation par établissement</div>
            <div class="overflow-x-auto">
                @php $maxNet = max(1, (float) $byEts->max('net')); @endphp
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2 text-left">ETS</th>
                            <th class="px-4 py-2 text-right">Étudiants</th>
                            <th class="px-4 py-2 text-left w-1/4">Net exigible</th>
                            <th class="px-4 py-2 text-right">Encaissé</th>
                            <th class="px-4 py-2 text-right">Solde</th>
                            <th class="px-4 py-2 text-right">Recouvr.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($byEts as $row)
                            @php $d = $row->net + $row->report; $t = $d > 0 ? min(100, $row->enc / $d * 100) : 0; @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2 font-semibold"><a class="text-brand-700 hover:underline" href="{{ route('students.index', ['f' => ['ets' => $row->ets]]) }}">{{ $row->ets }}</a></td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ $row->n }}</td>
                                <td class="px-4 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-amber-400" style="width: {{ $row->net / $maxNet * 100 }}%"></div></div>
                                        <span class="w-24 text-right tabular-nums text-xs">{{ Fmt::money($row->net, 0) }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ Fmt::money($row->enc, 0) }}</td>
                                <td class="px-4 py-2 text-right tabular-nums {{ $row->solde > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ Fmt::money($row->solde, 0) }}</td>
                                <td class="px-4 py-2 text-right">
                                    <span class="badge {{ $t >= 95 ? 'bg-emerald-100 text-emerald-800' : ($t >= 85 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">{{ number_format($t, 1, ',', '') }} %</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-slate-700">Top 10 débiteurs</div>
            <ul class="divide-y divide-slate-100">
                @foreach ($topDebiteurs as $s)
                    <li>
                        <a href="{{ route('students.show', $s) }}" class="flex items-center justify-between gap-3 px-5 py-2.5 hover:bg-slate-50">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-slate-800">{{ $s->nom_prenom }}</div>
                                <div class="text-xs text-slate-500">{{ $s->matricule }} · {{ $s->ets }} · {{ $s->niveau }}</div>
                            </div>
                            <div class="shrink-0 text-sm font-bold tabular-nums text-rose-700">{{ Fmt::money($s->solde_global_penalites, 0) }}</div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-4 card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <span class="text-sm font-semibold text-slate-700">Dernières modifications</span>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('logs.index') }}" class="text-xs font-medium text-brand-700 hover:underline">Voir tout le journal →</a>
            @endif
        </div>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($recent as $log)
                <li class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-2.5">
                    <span class="badge {{ $log->actionClass() }}">{{ $log->actionLabel() }}</span>
                    <span class="font-medium">{{ $log->user_name ?? 'Système' }}</span>
                    @if ($log->subject_type === 'student' && $log->subject_id && $log->action !== 'deleted')
                        <a class="text-brand-700 hover:underline" href="{{ route('students.show', $log->subject_id) }}">{{ $log->subject_label }}</a>
                    @else
                        <span class="text-slate-600">{{ $log->subject_label }}</span>
                    @endif
                    <span class="truncate text-slate-500 max-w-xl">{{ $log->description }}</span>
                    <span class="ml-auto text-xs text-slate-400" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</span>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-slate-400">Aucune activité pour le moment.</li>
            @endforelse
        </ul>
    </div>
</x-app-layout>
