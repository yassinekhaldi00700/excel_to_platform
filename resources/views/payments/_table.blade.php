@php use App\Support\Fmt; $me = auth()->user(); @endphp
<div class="overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="px-4 py-2 text-left">#</th>
                @if ($showStudent)<th class="px-4 py-2 text-left">Étudiant</th>@endif
                <th class="px-4 py-2 text-left">Type</th>
                <th class="px-4 py-2 text-right">Montant</th>
                <th class="px-4 py-2 text-left">Mode</th>
                <th class="px-4 py-2 text-left">Date</th>
                <th class="px-4 py-2 text-left">Échéance</th>
                <th class="px-4 py-2 text-left">Référence / commentaire</th>
                <th class="px-4 py-2 text-left">Saisi par</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($list as $i => $p)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-2 text-xs text-slate-400">{{ $p->slot ? 'P'.$p->slot : ($showStudent ? $p->id : $loop->iteration) }}</td>
                    @if ($showStudent)
                        <td class="px-4 py-2"><a href="{{ route('payments.index', ['q' => $p->matricule]) }}" class="text-brand-700 hover:underline"><span class="font-mono">{{ $p->matricule }}</span> {{ $p->student?->nom_prenom }}</a></td>
                    @endif
                    <td class="px-4 py-2"><span class="badge {{ $p->typeClass() }}">{{ $p->typeLabel() }}</span></td>
                    <td class="px-4 py-2 text-right font-semibold tabular-nums {{ $p->amount < 0 ? 'text-rose-600' : '' }}">{{ Fmt::money($p->amount) }}</td>
                    <td class="px-4 py-2">{{ $p->mode ?? '—' }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $p->paid_on?->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-500">{{ $p->due_on?->format('d/m/Y') }}</td>
                    <td class="max-w-xs truncate px-4 py-2 text-xs text-slate-500" title="{{ $p->reference }} {{ $p->comment }}">{{ $p->reference }}{{ $p->reference && $p->comment ? ' — ' : '' }}{{ $p->comment }}</td>
                    <td class="px-4 py-2 whitespace-nowrap text-xs text-slate-500">
                        @if ($p->source === 'import') <span class="text-slate-400">Import Excel</span>
                        @else {{ $p->creator?->name ?? '—' }} <span class="text-slate-400">· {{ $p->created_at->format('d/m H:i') }}{{ $p->source === 'lot' ? ' · lot' : '' }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right">
                        @if ($p->canBeDeletedBy($me))
                            <form method="POST" action="{{ route('payments.destroy', $p) }}" onsubmit="return confirm('Supprimer ce paiement ? Les soldes seront recalculés.')">
                                @csrf @method('DELETE')
                                <button class="rounded p-1 text-rose-500 hover:bg-rose-50" title="Supprimer">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 7h12M9 7V4h6v3m-7 0l1 13h6l1-13"/></svg>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-8 text-center text-slate-400">Aucun paiement.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
