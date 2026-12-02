<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Services\XlsxSheetReader;
use App\Services\YearImporter;
use App\Support\Activity;
use App\Support\Fmt;
use App\Support\Year;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $year = Year::selected();
        abort_if(! $year, 404, 'Aucune année universitaire.');

        // 1) student lookup
        $student = null;
        $matches = collect();
        if ($q = trim((string) $request->input('q'))) {
            $base = Student::where('academic_year_id', $year->id);
            $student = (clone $base)->where('matricule', $q)->first();
            if (! $student) {
                $matches = (clone $base)->where(fn ($w) => $w->where('matricule', 'like', "%$q%")->orWhere('nom_prenom', 'like', "%$q%")->orWhere('cin', $q))
                    ->orderBy('nom_prenom')->limit(20)->get(['id', 'matricule', 'nom_prenom', 'ets', 'filiere', 'niveau', 'solde_global_penalites']);
                if ($matches->count() === 1) {
                    $student = Student::find($matches->first()->id);
                    $matches = collect();
                }
            }
            $student?->load('payments.creator');
        }

        // 2) journal of payments recorded in the app for the year
        $payments = Payment::with(['student:id,matricule,nom_prenom', 'creator:id,name'])
            ->where('academic_year_id', $year->id)
            ->where('source', '!=', 'import')
            ->when($request->from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->mode, fn ($q, $v) => $q->where('mode', $v))
            ->when($request->user_id, fn ($q, $v) => $q->where('created_by', $v))
            ->when($request->boolean('mine'), fn ($q) => $q->where('created_by', $request->user()->id))
            ->latest('id');
        $journalTotal = (clone $payments)->sum('amount');
        $journalCount = (clone $payments)->count();
        $payments = $payments->paginate(25, ['*'], 'jp')->withQueryString();

        $todayTotal = Payment::where('academic_year_id', $year->id)->where('source', '!=', 'import')
            ->whereDate('created_at', today())->where('created_by', $request->user()->id)->sum('amount');

        $cashiers = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_CASHIER])->orderBy('name')->get(['id', 'name']);

        return view('payments.index', compact('year', 'student', 'matches', 'payments', 'journalTotal', 'journalCount', 'todayTotal', 'cashiers'));
    }

    public function store(Request $request, Student $student)
    {
        $this->ensureOpen($student);
        $user = $request->user();
        $types = $user->isAdmin() ? ['paiement', 'remboursement', 'regularisation'] : ['paiement'];

        $data = $request->validate([
            'type' => ['required', Rule::in($types)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'mode' => ['required', 'string', 'max:60'],
            'paid_on' => ['required', 'date', 'before_or_equal:'.now()->addDays(1)->toDateString()],
            'due_on' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], [], ['amount' => 'montant', 'mode' => 'mode de paiement', 'paid_on' => 'date de paiement', 'due_on' => "date d'échéance", 'type' => 'type']);

        $amount = round((float) $data['amount'], 2);
        if ($data['type'] === 'remboursement') {
            $amount = -$amount; // a refund decreases ENCAISSEMENT
        }

        Payment::create(array_merge($data, [
            'amount' => $amount,
            'student_id' => $student->id,
            'academic_year_id' => $student->academic_year_id,
            'matricule' => $student->matricule,
            'source' => 'saisie',
            'created_by' => $user->id,
        ]));

        return redirect()->route('payments.index', ['q' => $student->matricule])
            ->with('success', sprintf('%s de %s MAD enregistré pour %s. Nouveau solde : %s MAD.',
                ucfirst(Payment::TYPES[$data['type']][0]), Fmt::money(abs($amount)), $student->nom_prenom,
                Fmt::money($student->fresh()->solde_global_penalites)));
    }

    public function destroy(Request $request, Payment $payment)
    {
        abort_unless($payment->canBeDeletedBy($request->user()), 403,
            "Vous ne pouvez supprimer que vos propres paiements saisis aujourd'hui (l'administrateur peut tout corriger).");
        $matricule = $payment->matricule;
        $payment->delete();

        return redirect()->route('payments.index', ['q' => $matricule])->with('success', 'Paiement supprimé, encaissement et soldes recalculés.');
    }

    // ------------------------------------------------------------------ batch

    public function batchForm()
    {
        $year = Year::selected();
        $batches = Payment::query()->where('academic_year_id', $year?->id)->whereNotNull('batch_id')
            ->selectRaw('batch_id, MIN(created_at) created_at, COUNT(*) n, SUM(amount) total, MIN(created_by) created_by')
            ->groupBy('batch_id')->orderByDesc('created_at')->limit(10)->get();
        $users = User::whereIn('id', $batches->pluck('created_by'))->pluck('name', 'id');

        return view('payments.batch', ['year' => $year, 'preview' => null, 'batches' => $batches, 'users' => $users]);
    }

    public function batchPreview(Request $request, XlsxSheetReader $reader)
    {
        $year = Year::selected();
        abort_if(! $year || $year->is_closed, 403, 'Année clôturée ou inexistante.');
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:20480']], [], ['file' => 'fichier']);

        try {
            $rows = $this->readBatchFile($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension(), $reader);
        } catch (Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        if (! $rows) {
            return back()->withErrors(['file' => 'Aucune ligne trouvée dans le fichier.']);
        }

        $students = Student::where('academic_year_id', $year->id)->whereIn('matricule', array_unique(array_column($rows, 'matricule')))
            ->get(['id', 'matricule', 'nom_prenom', 'solde_global_penalites'])->keyBy('matricule');
        $existing = Payment::whereIn('student_id', $students->pluck('id'))->get(['student_id', 'amount', 'paid_on'])
            ->map(fn ($p) => $p->student_id.'|'.(float) $p->amount.'|'.$p->paid_on?->toDateString())->flip();

        $preview = [];
        $seen = [];
        foreach ($rows as $r) {
            $errors = [];
            $warnings = [];
            $s = $students[$r['matricule']] ?? null;
            if (! $s) {
                $errors[] = "Matricule introuvable en {$year->name}";
            }
            if (! is_numeric($r['amount']) || (float) $r['amount'] <= 0) {
                $errors[] = 'Montant invalide';
            }
            if (! $r['paid_on']) {
                $errors[] = 'Date invalide';
            }
            if (! $r['mode']) {
                $errors[] = 'Mode manquant';
            }
            if ($s && ! $errors) {
                $key = $s->id.'|'.(float) $r['amount'].'|'.$r['paid_on'];
                if (isset($existing[$key])) {
                    $warnings[] = 'Déjà enregistré ? (même montant, même date)';
                }
                if (isset($seen[$key])) {
                    $warnings[] = 'Doublon dans le fichier';
                }
                $seen[$key] = true;
            }
            $preview[] = $r + [
                'student_id' => $s?->id,
                'nom' => $s?->nom_prenom,
                'solde' => $s?->solde_global_penalites,
                'errors' => $errors,
                'warnings' => $warnings,
            ];
        }

        $token = (string) Str::uuid();
        session(['payment_batch' => ['token' => $token, 'year' => $year->id, 'rows' => $preview,
            'file' => $request->file('file')->getClientOriginalName()]]);

        return view('payments.batch', ['year' => $year, 'preview' => $preview, 'token' => $token, 'batches' => collect(), 'users' => collect(),
            'fileName' => $request->file('file')->getClientOriginalName()]);
    }

    public function batchConfirm(Request $request)
    {
        $pending = session('payment_batch');
        abort_unless($pending && $pending['token'] === $request->input('token'), 419, 'Session expirée : rechargez le fichier.');
        $year = Year::selected();
        abort_if($year->id !== $pending['year'] || $year->is_closed, 403);

        $selected = array_flip(array_map('intval', (array) $request->input('rows', [])));
        $rows = array_values(array_filter($pending['rows'], fn ($r, $i) => ! $r['errors'] && isset($selected[$i]), ARRAY_FILTER_USE_BOTH));
        if (! $rows) {
            return redirect()->route('payments.batch')->withErrors(['file' => 'Aucune ligne valide sélectionnée.']);
        }

        $batchId = (string) Str::uuid();
        $userId = $request->user()->id;
        $total = 0;

        Payment::$events = false;
        try {
            DB::transaction(function () use ($rows, $batchId, $userId, $year, &$total) {
                foreach ($rows as $r) {
                    Payment::create([
                        'student_id' => $r['student_id'], 'academic_year_id' => $year->id, 'matricule' => $r['matricule'],
                        'type' => 'paiement', 'amount' => round((float) $r['amount'], 2), 'mode' => $r['mode'],
                        'paid_on' => $r['paid_on'], 'due_on' => $r['due_on'], 'reference' => $r['reference'], 'comment' => $r['comment'],
                        'source' => 'lot', 'batch_id' => $batchId, 'created_by' => $userId,
                    ]);
                    $total += (float) $r['amount'];
                }
                foreach (Student::whereIn('id', array_unique(array_column($rows, 'student_id')))->get() as $s) {
                    $s->refreshEncaissement();
                }
            });
        } finally {
            Payment::$events = true;
        }

        Activity::log('payment_batch', sprintf('Lot de %d paiements — total %s MAD — fichier %s', count($rows), Fmt::money($total), $pending['file']),
            'payment_batch', null, 'Lot '.substr($batchId, 0, 8), collect($rows)->mapWithKeys(fn ($r, $i) => [
                $r['matricule'].' #'.($i + 1) => ['old' => null, 'new' => Fmt::money($r['amount']).' MAD — '.$r['mode'].' — '.$r['paid_on']],
            ])->all());
        session()->forget('payment_batch');

        return redirect()->route('payments.batch')->with('success', sprintf('%d paiements enregistrés (total %s MAD). Encaissements et soldes recalculés.', count($rows), Fmt::money($total)));
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $w = new Writer;
            $w->openToFile('php://output');
            $w->getCurrentSheet()->setName('Paiements');
            $h = (new Style)->setFontBold()->setBackgroundColor('005696')->setFontColor('FFFFFF');
            $w->addRow(new Row(array_map(fn ($t) => Cell::fromValue($t, $h),
                ['Matricule', 'Montant', 'Mode', 'Date', 'Echeance', 'Reference', 'Commentaire'])));
            $w->addRow(Row::fromValues(['0000001', 15000, 'Espèces', date('d/m/Y'), '', '', 'Exemple — supprimez cette ligne']));
            $w->addRow(Row::fromValues(['0000002', 20000, 'Chèque', date('d/m/Y'), date('d/m/Y', strtotime('+30 days')), 'CHQ 1234567', '']));
            $w->close();
        }, 'modele_paiements.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    // ------------------------------------------------------------------ helpers

    private function readBatchFile(string $path, string $ext, XlsxSheetReader $reader): array
    {
        $raw = [];
        if (strtolower($ext) === 'xlsx') {
            $first = $reader->sheetNames($path)[0] ?? null;
            foreach ($reader->rows($path, $first) as $r) {
                $raw[] = $r;
                if (count($raw) > 5001) {
                    break;
                }
            }
        } else {
            $h = fopen($path, 'r');
            $line = fgets($h);
            $delim = substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
            rewind($h);
            while (($r = fgetcsv($h, 0, $delim)) !== false) {
                $raw[] = array_map(fn ($v) => mb_check_encoding((string) $v, 'UTF-8') ? $v : mb_convert_encoding($v, 'UTF-8', 'Windows-1252'), $r);
            }
            fclose($h);
        }
        if (! $raw) {
            return [];
        }

        $header = array_map(fn ($v) => YearImporter::norm((string) $v), array_shift($raw));
        $find = function (array $names) use ($header) {
            foreach ($header as $i => $h) {
                foreach ($names as $n) {
                    if ($h === $n || str_starts_with($h, $n)) {
                        return $i;
                    }
                }
            }

            return null;
        };
        $col = [
            'matricule' => $find(['matricule']),
            'amount' => $find(['montant', 'amount']),
            'mode' => $find(['mode']),
            'date' => $find(['date de paiement', 'date']),
            'due' => $find(['echeance', 'date echeance', 'date d echeance']),
            'reference' => $find(['reference', 'ref', 'n cheque', 'numero']),
            'comment' => $find(['commentaire', 'observation']),
        ];
        foreach (['matricule' => 'Matricule', 'amount' => 'Montant', 'mode' => 'Mode', 'date' => 'Date'] as $k => $label) {
            if ($col[$k] === null) {
                throw new \RuntimeException("Colonne « {$label} » introuvable. Utilisez le modèle : Matricule, Montant, Mode, Date, Echeance, Reference, Commentaire.");
            }
        }

        $rows = [];
        foreach ($raw as $i => $r) {
            $m = trim((string) ($r[$col['matricule']] ?? ''));
            if ($m === '') {
                continue;
            }
            $amount = $r[$col['amount']] ?? null;
            if (is_string($amount)) {
                $amount = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], $amount);
            }
            $get = fn ($k) => $col[$k] === null ? null : (trim((string) ($r[$col[$k]] ?? '')) ?: null);
            $rows[] = [
                'line' => $i + 2,
                'matricule' => preg_match('/^\d+(\.0+)?$/', $m) ? (string) (int) $m : $m,
                'amount' => is_numeric($amount) ? round((float) $amount, 2) : $amount,
                'mode' => Payment::normalizeMode($get('mode')),
                'paid_on' => YearImporter::excelDate($r[$col['date']] ?? null),
                'due_on' => $col['due'] === null ? null : YearImporter::excelDate($r[$col['due']] ?? null),
                'reference' => $get('reference') ? mb_substr($get('reference'), 0, 120) : null,
                'comment' => $get('comment') ? mb_substr($get('comment'), 0, 500) : null,
            ];
            if (count($rows) >= 5000) {
                break;
            }
        }

        return $rows;
    }

    private function ensureOpen(Student $student): void
    {
        abort_if($student->year?->is_closed, 403, "L'année {$student->year->name} est clôturée : aucun paiement ne peut être ajouté.");
    }
}
