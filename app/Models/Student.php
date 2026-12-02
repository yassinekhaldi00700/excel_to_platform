<?php

namespace App\Models;

use App\Support\Activity;
use Illuminate\Database\Eloquent\Model;
use App\Support\Year;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Student extends Model
{
    protected $guarded = ['id', 'created_at', 'updated_at', 'updated_by'];

    /** Disabled by the bulk importer, which writes one summary log entry instead. */
    public static bool $logging = true;

    protected function casts(): array
    {
        $casts = [];
        foreach (config('fichier_global.columns') as $key => $col) {
            $casts[$key] = match ($col['type']) {
                'money' => 'decimal:2',
                'rate' => 'decimal:4',
                'int' => 'integer',
                default => 'string',
            };
        }

        return $casts;
    }

    /** @var array<string, array> labels resolved per year */
    private static array $columnsCache = [];

    /**
     * Column definitions with year-dependent labels resolved
     * ("Report {prev}" -> "Report 24-25" for the year 2025-2026).
     */
    public static function columns(?AcademicYear $year = null): array
    {
        $year ??= Year::selected();
        $key = $year?->id ?? 0;

        return self::$columnsCache[$key] ??= (function () use ($year) {
            $search = ['{prev}', '{cur}'];
            $replace = $year ? [$year->previousShort(), $year->short()] : ['N-1', 'N'];

            return array_map(function ($c) use ($search, $replace) {
                $c['label'] = str_replace($search, $replace, $c['label']);
                if (isset($c['formula'])) {
                    $c['formula'] = str_replace($search, $replace, $c['formula']);
                }

                return $c;
            }, config('fichier_global.columns'));
        })();
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function payments(): HasMany
    {
        // imported lines keep the Excel order (paiement 1, 2, 3…), then the ones entered in the app
        return $this->hasMany(Payment::class)->orderByRaw('slot IS NULL, slot')->orderBy('id');
    }

    /** The same student (same matricule) in the previous academic year, if any. */
    public function previousYearRecord(): ?self
    {
        $prev = $this->year?->previous();

        return $prev ? self::where('academic_year_id', $prev->id)->where('matricule', $this->matricule)->first() : null;
    }

    /** ENCAISSEMENT = sum of the recorded payments; then all formulas are re-applied. */
    public function refreshEncaissement(): void
    {
        $this->encaissement = round((float) $this->payments()->sum('amount'), 2);
        $this->recalculate();
        if ($this->isDirty()) {
            // the payment itself is logged; no duplicate "student updated" entry
            $previous = self::$logging;
            self::$logging = false;
            try {
                $this->save();
            } finally {
                self::$logging = $previous;
            }
        }
    }

    public static function column(string $key): ?array
    {
        return self::columns()[$key] ?? null;
    }

    public static function computedKeys(): array
    {
        return array_keys(array_filter(self::columns(), fn ($c) => $c['computed'] ?? false));
    }

    public static function editableKeys(): array
    {
        return array_keys(array_filter(self::columns(), fn ($c) => ! ($c['computed'] ?? false)));
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function label(): string
    {
        return $this->matricule.' — '.$this->nom_prenom;
    }

    /**
     * Re-apply the Excel formulas of the sheet "Fichier Global".
     * Only called when a row is created/edited in the application, so imported
     * values stay exactly as they were in Excel.
     */
    public function recalculate(): self
    {
        $n = fn ($k) => (float) ($this->{$k} ?? 0);

        $this->report_global = $n('report_prev') + $n('penalite_prev');

        $this->net_exigible = $n('fs') + $n('frais_inscription') + $n('frais_divers') + $n('frais_ceremonie')
            + $n('frais_concours') + $n('frais_complexe')
            - $n('bourse_scolarite') - $n('rrr_accordes') - $n('reduction_corporation') - $n('mobilite')
            - $n('bourse_fratrie') - $n('exoneration_complexe') - $n('montant_ajournement') - $n('bourse_unaoc');

        $this->tranche_3 = $n('net_exigible') - $n('tranche_1_total') - $n('tranche_2');

        $report = $n('report_global');
        $enc = $n('encaissement');
        $t1 = $n('tranche_1_total');
        $t2 = $n('tranche_2');
        $t3 = $n('tranche_3');

        $this->solde_prev = $enc >= $report ? 0 : $report - $enc;
        $this->solde_cur = $report + $n('net_exigible') - $enc - $n('solde_prev');
        $this->solde_global = $n('solde_prev') + $n('solde_cur') + $n('ajustement_solde');
        $this->solde_global_penalites = $n('solde_global') + $n('penalites_cur');

        $this->reliquat_t1 = $enc >= $report + $t1 ? 0 : $report + $t1 - $enc;
        $this->reliquat_t2 = $enc >= $report + $t1 + $t2 ? 0 : $report + $t1 + $t2 - $enc - $n('reliquat_t1');
        $this->reliquat_t3 = $report + $t1 + $t2 + $t3 - $n('reliquat_t1') - $n('reliquat_t2') - $enc;

        $this->solde_hors_penalites = $n('solde_global_penalites') - $n('penalite_prev') - $n('penalites_cur');

        return $this;
    }

    protected static function booted(): void
    {
        static::saving(function (Student $s) {
            if (Auth::id()) {
                $s->updated_by = Auth::id();
            }
        });

        static::created(function (Student $s) {
            if (self::$logging) {
                Activity::log('created', 'Étudiant ajouté', 'student', $s->id, $s->label());
            }
        });

        static::updated(function (Student $s) {
            if (! self::$logging) {
                return;
            }
            $changes = [];
            foreach ($s->getChanges() as $key => $new) {
                if (in_array($key, ['updated_at', 'updated_by'])) {
                    continue;
                }
                $old = $s->getOriginal($key);
                if ((string) $old === (string) $new) {
                    continue;
                }
                $changes[$key] = ['old' => $old, 'new' => $new];
            }
            if ($changes) {
                $labels = array_map(fn ($k) => self::column($k)['label'] ?? $k, array_keys($changes));
                Activity::log('updated', 'Champs modifiés : '.implode(', ', $labels), 'student', $s->id, $s->label(), $changes);
            }
        });

        static::deleted(function (Student $s) {
            if (self::$logging) {
                $snapshot = collect($s->getAttributes())
                    ->except(['id', 'created_at', 'updated_at', 'updated_by'])
                    ->filter(fn ($v) => $v !== null && $v !== '' && (string) $v !== '0.00')
                    ->map(fn ($v) => ['old' => $v, 'new' => null])->all();
                Activity::log('deleted', 'Étudiant supprimé', 'student', $s->id, $s->label(), $snapshot);
            }
        });
    }
}
