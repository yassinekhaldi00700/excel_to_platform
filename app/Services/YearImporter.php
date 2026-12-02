<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Payment;
use App\Models\Student;
use App\Support\Activity;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imports one academic year from an Excel workbook:
 *   - the "Fichier Global" sheet (students, fees, scholarships, balances)
 *   - optionally the "Fichier des paiements" sheet (each payment line)
 *
 * Values are imported exactly as Excel computed them. Afterwards, ENCAISSEMENT
 * always equals the sum of the payment lines: when the payments sheet does not
 * explain the whole amount, an "Ajustement import" line is added.
 */
class YearImporter
{
    public function __construct(private XlsxSheetReader $reader) {}

    public function sheetNames(string $path): array
    {
        return $this->reader->sheetNames($path);
    }

    /** Best guess of the two sheets to use. */
    public function guessSheets(array $names, ?AcademicYear $year = null): array
    {
        $norm = fn ($s) => self::norm($s);
        $fg = collect($names)->first(fn ($n) => $norm($n) === 'fichier global')
            ?? collect($names)->first(fn ($n) => str_contains($norm($n), 'fichier global') || str_starts_with($norm($n), 'fg'));
        $pay = collect($names)->first(fn ($n) => $norm($n) === 'fichier des paiements')
            ?? collect($names)->first(fn ($n) => str_contains($norm($n), 'paiement'));
        if ($year) { // prefer the sheets carrying the year ("24-25")
            $short = $year->short();
            $fg = collect($names)->first(fn ($n) => str_starts_with($norm($n), 'fg') && str_contains($n, substr($short, 0, 2).'-') && str_contains($n, $year->start_year)) ?? $fg;
            $pay = collect($names)->first(fn ($n) => str_contains($norm($n), 'paiement') && str_contains($n, $short)) ?? $pay;
        }

        return ['fg' => $fg, 'pay' => $pay];
    }

    public function import(AcademicYear $year, string $path, string $fgSheet, ?string $paySheet = null, string $mode = 'upsert', ?string $originalName = null): array
    {
        if ($year->is_closed) {
            throw new RuntimeException("L'année {$year->name} est clôturée : réouvrez-la avant d'importer.");
        }

        [$records, $layout] = $this->readStudents($path, $fgSheet);
        if (! $records) {
            throw new RuntimeException("Aucune ligne étudiant trouvée dans la feuille « {$fgSheet} ».");
        }
        $payRows = $paySheet ? $this->readPayments($path, $paySheet) : null;

        $now = now();
        $userId = auth()->id();
        $summary = ['students' => count($records), 'created' => 0, 'updated' => 0, 'payments' => 0, 'adjustments' => 0,
            'payments_unknown' => 0, 'layout' => config("fichier_global.layouts.$layout.label")];

        Student::$logging = false;
        Payment::$events = false;
        try {
            DB::transaction(function () use ($year, $records, $payRows, $mode, $now, $userId, &$summary) {
                if ($mode === 'replace') {
                    $year->students()->delete(); // payments cascade
                }
                $existing = Student::where('academic_year_id', $year->id)->pluck('matricule')->flip();

                foreach (array_chunk(array_values($records), 400) as $chunk) {
                    foreach ($chunk as &$r) {
                        isset($existing[$r['matricule']]) ? $summary['updated']++ : $summary['created']++;
                        $r['academic_year_id'] = $year->id;
                        $r['created_at'] = $now;
                        $r['updated_at'] = $now;
                        $r['updated_by'] = $userId;
                    }
                    unset($r);
                    $update = array_values(array_diff(array_keys($chunk[0]), ['matricule', 'academic_year_id', 'created_at', 'commentaire_paiement']));
                    Student::query()->upsert($chunk, ['academic_year_id', 'matricule'], $update);
                }

                $ids = Student::where('academic_year_id', $year->id)->whereIn('matricule', array_keys($records))->pluck('id', 'matricule');

                // previous imported lines of these students are replaced; manual/batch payments are kept
                Payment::where('academic_year_id', $year->id)->whereIn('student_id', $ids->values())->where('source', 'import')->delete();

                $lines = [];
                $comments = [];
                if ($payRows !== null) {
                    foreach ($payRows as $matricule => $data) {
                        $sid = $ids[$matricule] ?? null;
                        if (! $sid) {
                            $summary['payments_unknown']++;

                            continue;
                        }
                        if ($data['comment']) {
                            $comments[$sid] = $data['comment'];
                        }
                        foreach ($data['lines'] as $l) {
                            $lines[] = $l + ['student_id' => $sid, 'academic_year_id' => $year->id, 'matricule' => (string) $matricule,
                                'source' => 'import', 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now];
                        }
                    }
                }
                foreach (array_chunk($lines, 1000) as $chunk) {
                    DB::table('payments')->insert($this->fillPaymentColumns($chunk));
                }
                $summary['payments'] = count($lines);

                foreach ($comments as $sid => $c) {
                    DB::table('students')->where('id', $sid)->update(['commentaire_paiement' => mb_substr($c, 0, 5000)]);
                }

                // Keep ENCAISSEMENT == sum of payment lines
                $sums = Payment::where('academic_year_id', $year->id)->groupBy('student_id')
                    ->selectRaw('student_id, SUM(amount) as total')->pluck('total', 'student_id');
                $adjust = [];
                foreach ($ids as $matricule => $sid) {
                    $diff = round($records[$matricule]['encaissement'] - (float) ($sums[$sid] ?? 0), 2);
                    if (abs($diff) >= 0.01) {
                        $adjust[] = ['student_id' => $sid, 'academic_year_id' => $year->id, 'matricule' => (string) $matricule,
                            'type' => 'ajustement', 'amount' => $diff, 'mode' => 'Import', 'paid_on' => null, 'due_on' => null,
                            'reference' => null, 'slot' => null,
                            'comment' => $payRows === null ? 'Encaissement importé du Fichier Global' : 'Écart entre le Fichier Global et le fichier des paiements',
                            'source' => 'import', 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now];
                    }
                }
                foreach (array_chunk($adjust, 1000) as $chunk) {
                    DB::table('payments')->insert($this->fillPaymentColumns($chunk));
                }
                $summary['adjustments'] = count($adjust);
            });
        } finally {
            Student::$logging = true;
            Payment::$events = true;
        }

        Activity::log('import', sprintf('Import %s (%s) : %d étudiants (%d créés, %d mis à jour), %d paiements, %d ajustements — %s%s',
            $year->name, $mode === 'replace' ? 'remplacement' : 'mise à jour', $summary['students'], $summary['created'], $summary['updated'],
            $summary['payments'], $summary['adjustments'], $fgSheet.($paySheet ? ' + '.$paySheet : ''),
            $originalName ? ' — '.$originalName : ''), 'year', $year->id, $year->name);

        return $summary;
    }

    // ------------------------------------------------------------------ students

    private function readStudents(string $path, string $sheet): array
    {
        $columns = config('fichier_global.columns');
        $records = [];
        $map = null;
        $layout = null;
        $empty = 0;

        foreach ($this->reader->rows($path, $sheet) as $values) {
            if ($map === null) {
                [$layout, $map] = $this->detectLayout($values);
                continue;
            }
            $m = $values[0] ?? null;
            if ($m === null || ! preg_match('/^\s*\d+(\.0+)?\s*$/', (string) $m)) {
                if (++$empty > 500 && $records) {
                    break; // trailing empty rows
                }
                continue;
            }
            $empty = 0;

            $record = array_fill_keys(array_keys($columns), null);
            foreach ($columns as $key => $col) {
                $idx = $map[$key] ?? null;
                $record[$key] = $this->normalize($idx === null ? null : ($values[$idx] ?? null), $col['type'], $key);
            }
            unset($record['commentaire_paiement']);
            $record['matricule'] = (string) (int) $m;
            $record['ajustement_solde'] = round($record['solde_global'] - $record['solde_prev'] - $record['solde_cur'], 2);
            $records[$record['matricule']] = $record;
        }

        if ($map === null) {
            throw new RuntimeException("La feuille « {$sheet} » est vide.");
        }

        return [$records, $layout];
    }

    private function detectLayout(array $header): array
    {
        foreach (config('fichier_global.layouts') as $name => $layout) {
            $ok = true;
            foreach ($layout['anchors'] as $letter => $text) {
                if (! str_starts_with(self::norm($header[self::col($letter)] ?? ''), $text)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $letters = $layout['map'] ?? array_filter(array_map(fn ($c) => $c['letter'], config('fichier_global.columns')));

                return [$name, array_map(fn ($l) => self::col($l), $letters)];
            }
        }

        throw new RuntimeException("Format de feuille non reconnu : la ligne d'en-tête doit correspondre au Fichier Global (colonne A = Matricule, colonne AN = NET EXIGIBLE, colonne AT = ENCAISSEMENT).");
    }

    private function normalize(mixed $v, string $type, string $key): mixed
    {
        if (is_string($v)) {
            $v = trim($v);
            if ($v === '' || str_starts_with($v, '#')) {
                $v = null;
            }
        }

        return match ($type) {
            'money' => is_numeric($v) ? round((float) $v, 2) : 0,
            'rate' => is_numeric($v) ? round((float) $v, 4) : null,
            'int' => is_numeric($v) ? (int) $v : null,
            default => $v === null ? null : $this->cleanString($v, $key),
        };
    }

    private function cleanString(mixed $v, string $key): string
    {
        if (is_float($v) && floor($v) == $v) {
            $v = (int) $v;
        }
        $v = (string) $v;

        return $key === 'sexe' ? mb_strtoupper($v) : $v;
    }

    // ------------------------------------------------------------------ payments

    /**
     * @return array<string, array{lines: array, comment: ?string}> keyed by matricule
     */
    private function readPayments(string $path, string $sheet): array
    {
        $out = [];
        $header = null;
        $slots = [];
        $special = [];
        $rowNo = 0;
        $empty = 0;

        foreach ($this->reader->rows($path, $sheet) as $values) {
            $rowNo++;
            if ($header === null) {
                if (self::norm($values[0] ?? '') === 'matricule') {
                    $header = array_map(fn ($h) => self::norm($h ?? ''), $values);
                    [$slots, $special] = $this->paymentColumns($header);
                    if (! $slots) {
                        throw new RuntimeException("Aucune colonne « paiement 1, paiement 2… » trouvée dans la feuille « {$sheet} ».");
                    }
                } elseif ($rowNo > 5) {
                    throw new RuntimeException("Ligne d'en-tête (Matricule…) introuvable dans la feuille « {$sheet} ».");
                }
                continue;
            }

            $m = $values[0] ?? null;
            if ($m === null || ! preg_match('/^\s*\d+(\.0+)?\s*$/', (string) $m)) {
                if (++$empty > 500 && $out) {
                    break;
                }
                continue;
            }
            $empty = 0;
            $m = (string) (int) $m;
            $out[$m] ??= ['lines' => [], 'comment' => null];

            foreach ($slots as $s) {
                $amount = $values[$s['amount']] ?? null;
                if (! is_numeric($amount) || abs((float) $amount) < 0.005) {
                    continue;
                }
                $out[$m]['lines'][] = [
                    'type' => $s['type'],
                    'amount' => round((float) $amount, 2),
                    'mode' => $s['mode'] !== null ? Payment::normalizeMode(is_scalar($values[$s['mode']] ?? null) ? (string) $values[$s['mode']] : null) : null,
                    'paid_on' => $s['date'] !== null ? self::excelDate($values[$s['date']] ?? null) : null,
                    'due_on' => $s['due'] !== null ? self::excelDate($values[$s['due']] ?? null) : null,
                    'slot' => $s['slot'],
                ];
            }
            if (isset($special['comment']) && ($c = trim((string) ($values[$special['comment']] ?? ''))) !== '') {
                $out[$m]['comment'] = $out[$m]['comment'] ? $out[$m]['comment'].' | '.$c : $c;
            }
        }

        if ($header === null) {
            throw new RuntimeException("La feuille « {$sheet} » est vide.");
        }

        return $out;
    }

    private function paymentColumns(array $h): array
    {
        $slots = [];
        $special = [];
        foreach ($h as $i => $name) {
            if (preg_match('/^paiement (\d+)$/', $name, $mm)) {
                $slots[] = ['type' => 'paiement', 'slot' => (int) $mm[1], 'amount' => $i,
                    'mode' => str_contains($h[$i + 1] ?? '', 'mode') ? $i + 1 : null,
                    'date' => str_contains($h[$i + 2] ?? '', 'date') ? $i + 2 : null,
                    // unnamed 4th column = cheque due date
                    'due' => (! isset($h[$i + 3]) || $h[$i + 3] === '') ? $i + 3 : null];
            } elseif ($name === 'regularisation de penalite') {
                $slots[] = ['type' => 'regularisation', 'slot' => null, 'amount' => $i,
                    'mode' => str_contains($h[$i + 1] ?? '', 'mode') ? $i + 1 : null,
                    'date' => str_contains($h[$i + 2] ?? '', 'date') ? $i + 2 : null, 'due' => null];
            } elseif ($name === 'remboursement') {
                $dateIdx = array_search('date de remboursement', $h, true);
                $slots[] = ['type' => 'remboursement', 'slot' => null, 'amount' => $i, 'mode' => null,
                    'date' => $dateIdx === false ? null : $dateIdx, 'due' => null];
            } elseif ($name === 'commentaire') {
                $special['comment'] = $i;
            }
        }

        return [$slots, $special];
    }

    private function fillPaymentColumns(array $rows): array
    {
        $defaults = ['type' => 'paiement', 'mode' => null, 'paid_on' => null, 'due_on' => null, 'reference' => null,
            'comment' => null, 'slot' => null, 'batch_id' => null];

        return array_map(fn ($r) => array_merge($defaults, $r), $rows);
    }

    // ------------------------------------------------------------------ helpers

    public static function excelDate(mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            $n = (float) $v;
            if ($n < 1 || $n > 80000) { // 0 = empty time cell
                return null;
            }

            return Carbon::create(1899, 12, 30)->addDays((int) floor($n))->toDateString();
        }
        $s = trim((string) $v);
        foreach (['d/m/Y', 'd/m/y', 'Y-m-d', 'd-m-Y', 'd.m.Y'] as $f) {
            try {
                $d = Carbon::createFromFormat('!'.$f, $s);
                if ($d && $d->year > 1990 && $d->year < 2100) {
                    return $d->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    public static function norm(?string $s): string
    {
        $s = Str::ascii((string) $s);
        $s = strtolower(preg_replace('/\s+/', ' ', $s));

        return trim(str_replace(['"', "'"], ['', ' '], $s));
    }

    public static function col(string $letters): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
