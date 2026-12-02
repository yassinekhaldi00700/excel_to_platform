@php use App\Support\Fmt; $m = fn ($v) => $v == 0 ? '—' : Fmt::money($v); @endphp
<div class="card overflow-hidden break-inside-avoid">
    <div class="flex items-center justify-between px-5 py-3 {{ $muted ? 'bg-slate-600' : 'bg-brand-700' }} text-white">
        <div class="font-bold">SITUATION {{ $st['year']->name }}</div>
        <div class="text-xs opacity-80">{{ $st['student']->ets }} · {{ $st['student']->niveau }}</div>
    </div>

    {{-- Fees & deductions --}}
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-[11px] uppercase text-slate-500">
            <tr><th class="px-4 py-2 text-left">Rubrique</th><th class="px-4 py-2 text-right">À payer</th><th class="px-4 py-2 text-right">Déduction</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($st['lines'] as [$label, $debit, $credit, $detail])
                <tr>
                    <td class="px-4 py-1.5">{{ $label }} @if($detail)<div class="text-[11px] text-slate-400">{{ $detail }}</div>@endif</td>
                    <td class="px-4 py-1.5 text-right tabular-nums">{{ $m($debit) }}</td>
                    <td class="px-4 py-1.5 text-right tabular-nums text-emerald-700">{{ $credit ? '− '.Fmt::money($credit) : '—' }}</td>
                </tr>
            @endforeach
            <tr class="bg-slate-50 font-semibold">
                <td class="px-4 py-2">TOTAL</td>
                <td class="px-4 py-2 text-right tabular-nums">{{ Fmt::money($st['debit']) }}</td>
                <td class="px-4 py-2 text-right tabular-nums text-emerald-700">{{ $st['credit'] ? '− '.Fmt::money($st['credit']) : '—' }}</td>
            </tr>
            <tr class="bg-yellow-50 text-base font-bold">
                <td class="px-4 py-2.5">NET EXIGIBLE</td>
                <td colspan="2" class="px-4 py-2.5 text-right tabular-nums">{{ Fmt::money($st['net']) }} MAD</td>
            </tr>
        </tbody>
    </table>

    {{-- Payments --}}
    <div class="border-t border-slate-200 px-5 pt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Encaissements</div>
    <table class="min-w-full text-sm">
        <tbody class="divide-y divide-slate-100">
            @forelse ($st['payments'] as $i => $p)
                <tr>
                    <td class="px-4 py-1.5 text-slate-500">{{ $p->type === 'paiement' ? 'Encaissement '.($i + 1) : $p->typeLabel() }}</td>
                    <td class="px-4 py-1.5 text-right font-medium tabular-nums">{{ Fmt::money($p->amount) }}</td>
                    <td class="px-4 py-1.5 text-slate-600">{{ $p->mode }}</td>
                    <td class="px-4 py-1.5 text-right text-slate-500">{{ $p->paid_on?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-3 text-center text-slate-400">Aucun encaissement.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Totals --}}
    <table class="min-w-full border-t border-slate-200 text-sm">
        <tbody class="divide-y divide-slate-100">
            <tr class="bg-slate-50 font-semibold"><td class="px-4 py-2">TOTAL ENCAISSÉ</td><td class="px-4 py-2 text-right tabular-nums">{{ Fmt::money($st['paid']) }}</td></tr>
            <tr><td class="px-4 py-1.5">Reste à payer hors pénalités de retard</td><td class="px-4 py-1.5 text-right tabular-nums">{{ Fmt::money($st['reste']) }}</td></tr>
            <tr><td class="px-4 py-1.5">Pénalité de retard</td><td class="px-4 py-1.5 text-right tabular-nums">{{ $m($st['penalty']) }}</td></tr>
            <tr class="font-semibold"><td class="px-4 py-1.5">Montant total à payer</td><td class="px-4 py-1.5 text-right tabular-nums">{{ Fmt::money($st['totalDue']) }}</td></tr>
            @if ($st['refund'] != 0)
                <tr><td class="px-4 py-1.5">Remboursement
                        @foreach ($st['refunds'] as $r)<span class="text-[11px] text-slate-400"> · {{ $r->paid_on?->format('d/m/Y') }}</span>@endforeach
                    </td><td class="px-4 py-1.5 text-right tabular-nums">{{ Fmt::money($st['refund']) }}</td></tr>
            @endif
            @if ($st['adjust'] != 0)
                <tr><td class="px-4 py-1.5">Régularisation</td><td class="px-4 py-1.5 text-right tabular-nums">{{ Fmt::money($st['adjust']) }}</td></tr>
            @endif
            @php $rn = $st['resteNet']; @endphp
            <tr class="text-base font-bold {{ $rn > 0.009 ? 'bg-rose-50 text-rose-800' : ($rn < -0.009 ? 'bg-sky-50 text-sky-800' : 'bg-emerald-50 text-emerald-800') }}">
                <td class="px-4 py-2.5">RESTE NET</td><td class="px-4 py-2.5 text-right tabular-nums">{{ Fmt::money($rn) }} MAD</td>
            </tr>
        </tbody>
    </table>

    {{-- Schedule --}}
    <div class="border-t border-slate-200 px-5 pt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Échéancier</div>
    <table class="min-w-full text-sm">
        <thead class="text-[11px] uppercase text-slate-400">
            <tr><th class="px-4 py-1.5 text-left">Tranche</th><th class="px-4 py-1.5 text-right">Net exigible</th><th class="px-4 py-1.5 text-right">Payé</th><th class="px-4 py-1.5 text-right">Reste</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($st['tranches'] as $t)
                <tr>
                    <td class="px-4 py-1.5 font-medium">{{ $t['label'] }} <span class="text-[11px] text-slate-400">{{ $t['when'] }}</span></td>
                    <td class="px-4 py-1.5 text-right tabular-nums">{{ Fmt::money($t['due']) }}</td>
                    <td class="px-4 py-1.5 text-right tabular-nums text-emerald-700">{{ Fmt::money($t['paid']) }}</td>
                    <td class="px-4 py-1.5 text-right font-semibold tabular-nums {{ $t['left'] > 0.009 ? 'text-rose-700' : 'text-emerald-700' }}">{{ Fmt::money($t['left']) }}</td>
                </tr>
            @endforeach
            <tr class="bg-slate-50 font-bold">
                <td class="px-4 py-2" colspan="3">RESTE À PAYER (tranches)</td>
                <td class="px-4 py-2 text-right tabular-nums {{ $st['resteTranches'] > 0.009 ? 'text-rose-700' : 'text-emerald-700' }}">{{ Fmt::money($st['resteTranches']) }}</td>
            </tr>
        </tbody>
    </table>
</div>
