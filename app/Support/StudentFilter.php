<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Support\Year;

/**
 * Builds the filtered/sorted query used by the table, the totals row and the export.
 */
class StudentFilter
{
    public const STATUTS = [
        'debiteur' => 'Débiteur (solde > 0)',
        'solde' => 'Soldé (= 0)',
        'crediteur' => 'Créditeur (solde < 0)',
    ];

    public const AVANTAGES = [
        'bourse' => 'Bourse excellence / mérite',
        'fratrie' => 'Bourse fratrie',
        'convention' => 'Réduction conventionnée',
        'rrr' => 'Remise RRR',
        'mobilite' => 'Mobilité',
        'unaoc' => 'Bourse UNAOC',
        'ajournement' => 'Ajourné',
        'aucun' => 'Aucun avantage',
    ];

    public function __construct(private Request $request) {}

    public function query(): Builder
    {
        $r = $this->request;
        $q = Student::query()->where('academic_year_id', Year::id());
        $columns = Student::columns();

        // Global search
        if ($s = trim((string) $r->input('q'))) {
            $q->where(function ($w) use ($s) {
                foreach (explode(' ', $s) as $term) {
                    if ($term === '') {
                        continue;
                    }
                    $w->where(function ($x) use ($term) {
                        $like = '%'.$term.'%';
                        $x->where('matricule', 'like', $like)
                            ->orWhere('nom_prenom', 'like', $like)
                            ->orWhere('cin', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('filiere', 'like', $like)
                            ->orWhere('matricule_frere', 'like', $like)
                            ->orWhere('observation', 'like', $like);
                    });
                }
            });
        }

        // Dropdown filters (f[ets]=FEM ...). "__empty__" = empty value.
        foreach ((array) $r->input('f', []) as $key => $value) {
            if (! isset($columns[$key]) || $value === null || $value === '') {
                continue;
            }
            $values = (array) $value;
            $q->where(function ($w) use ($key, $values) {
                foreach ($values as $v) {
                    $v === '__empty__'
                        ? $w->orWhereNull($key)->orWhere($key, '')
                        : $w->orWhere($key, $v);
                }
            });
        }

        // Payment status on "Solde global incluant les pénalités"
        match ($r->input('statut')) {
            'debiteur' => $q->where('solde_global_penalites', '>', 0.009),
            'solde' => $q->whereBetween('solde_global_penalites', [-0.009, 0.009]),
            'crediteur' => $q->where('solde_global_penalites', '<', -0.009),
            default => null,
        };

        // Advantages
        match ($r->input('avantage')) {
            'bourse' => $q->where(fn ($w) => $w->where('excellence', '>', 0)->orWhere('merite', '>', 0)->orWhere('bourse_scolarite', '>', 0)),
            'fratrie' => $q->where('bourse_fratrie', '>', 0),
            'convention' => $q->where('reduction_corporation', '>', 0),
            'rrr' => $q->where('rrr_accordes', '>', 0),
            'mobilite' => $q->where('mobilite', '>', 0),
            'unaoc' => $q->where('bourse_unaoc', '>', 0),
            'ajournement' => $q->where('ajournement', 'OUI'),
            'aucun' => $q->where('bourse_scolarite', 0)->where('bourse_fratrie', 0)->where('reduction_corporation', 0)
                ->where('rrr_accordes', 0)->where('mobilite', 0)->where('bourse_unaoc', 0),
            default => null,
        };

        // Numeric range on any amount column
        $rangeCol = $r->input('range_col');
        if ($rangeCol && isset($columns[$rangeCol]) && in_array($columns[$rangeCol]['type'], ['money', 'rate', 'int'])) {
            if (is_numeric($r->input('min'))) {
                $q->where($rangeCol, '>=', (float) $r->input('min'));
            }
            if (is_numeric($r->input('max'))) {
                $q->where($rangeCol, '<=', (float) $r->input('max'));
            }
        }

        if ($r->filled('modified')) {
            $q->whereColumn('updated_at', '>', 'created_at');
        }

        return $q;
    }

    public function sorted(): Builder
    {
        [$sort, $dir] = $this->sort();

        return $this->query()->orderBy($sort, $dir)->orderBy('id');
    }

    public function sort(): array
    {
        $sort = $this->request->input('sort', 'nom_prenom');
        if (! isset(Student::columns()[$sort]) && $sort !== 'updated_at') {
            $sort = 'nom_prenom';
        }
        $dir = $this->request->input('dir') === 'desc' ? 'desc' : 'asc';

        return [$sort, $dir];
    }

    public function activeCount(): int
    {
        $r = $this->request;
        $n = collect((array) $r->input('f', []))->filter(fn ($v) => $v !== null && $v !== '')->count();
        foreach (['q', 'statut', 'avantage', 'modified'] as $k) {
            $n += $r->filled($k) ? 1 : 0;
        }
        if ($r->filled('range_col') && ($r->filled('min') || $r->filled('max'))) {
            $n++;
        }

        return $n;
    }

    /** Distinct values for every dropdown filter (cached 10 min, flushed on any write). */
    public static function options(): array
    {
        return Cache::remember('student_filter_options_'.Year::id(), 600, function () {
            $opts = [];
            foreach (Student::columns() as $key => $col) {
                if (($col['filter'] ?? null) === 'select') {
                    $opts[$key] = Student::query()->where('academic_year_id', Year::id())->select($key)->distinct()->orderBy($key)->pluck($key)
                        ->map(fn ($v) => $v === null || $v === '' ? '__empty__' : $v)->unique()->values()->all();
                }
            }

            return $opts;
        });
    }

    public static function flushOptions(): void
    {
        foreach (\App\Models\AcademicYear::pluck('id') as $id) {
            Cache::forget('student_filter_options_'.$id);
        }
    }
}
