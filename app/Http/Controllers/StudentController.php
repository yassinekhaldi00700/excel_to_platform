<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Support\Activity;
use App\Support\StudentFilter;
use App\Support\Year;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $filter = new StudentFilter($request);
        [$sort, $dir] = $filter->sort();

        $perPage = (int) $request->input('per_page', 50);
        $perPage = in_array($perPage, [25, 50, 100, 250, 500]) ? $perPage : 50;

        $students = $filter->sorted()->paginate($perPage)->withQueryString();

        // Totals of all amount columns for the filtered set
        $moneyKeys = array_keys(array_filter(Student::columns(), fn ($c) => $c['type'] === 'money'));
        $totals = $filter->query()
            ->selectRaw(implode(', ', array_map(fn ($k) => "SUM(`$k`) as `$k`", $moneyKeys)))
            ->first()?->getAttributes() ?? [];

        return view('students.index', [
            'students' => $students,
            'columns' => Student::columns(),
            'groups' => config('fichier_global.groups'),
            'options' => StudentFilter::options(),
            'totals' => $totals,
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
            'activeFilters' => $filter->activeCount(),
        ]);
    }

    public function show(Student $student)
    {
        $history = ActivityLog::where('subject_type', 'student')->where('subject_id', $student->id)
            ->latest('id')->limit(50)->get();

        return view('students.show', [
            'student' => $student->load('updatedBy', 'year', 'payments.creator'),
            'columns' => Student::columns($student->year),
            'sections' => config('fichier_global.sections'),
            'history' => $history,
        ]);
    }

    public function create()
    {
        $this->ensureOpen(Year::selected());

        return view('students.form', [
            'student' => new Student(['frais_inscription' => 5000, 'ajournement' => 'NON', 'declare_inscrit' => 'OUI', 'situation_26_27' => 'Inscrit (e)']),
            'columns' => Student::columns(),
            'sections' => config('fichier_global.sections'),
            'options' => StudentFilter::options(),
        ]);
    }

    public function store(Request $request)
    {
        $year = Year::selected();
        $this->ensureOpen($year);
        $student = new Student($this->validated($request));
        $student->academic_year_id = $year->id;
        $student->recalculate()->save();
        StudentFilter::flushOptions();

        return redirect()->route('students.show', $student)->with('success', 'Étudiant ajouté avec succès.');
    }

    public function edit(Student $student)
    {
        $this->ensureOpen($student->year);

        return view('students.form', [
            'student' => $student,
            'columns' => Student::columns($student->year),
            'sections' => config('fichier_global.sections'),
            'options' => StudentFilter::options(),
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $this->ensureOpen($student->year);
        $student->fill($this->validated($request, $student));
        if ($request->boolean('recalculate', true)) {
            $student->recalculate();
        }

        if (! $student->isDirty()) {
            return redirect()->route('students.show', $student)->with('info', 'Aucune modification détectée.');
        }

        $student->save();
        StudentFilter::flushOptions();

        return redirect()->route('students.show', $student)->with('success', 'Modifications enregistrées et journalisées.');
    }

    public function destroy(Student $student)
    {
        $this->ensureOpen($student->year);
        $student->delete();
        StudentFilter::flushOptions();

        return redirect()->route('students.index')->with('success', 'Étudiant « '.$student->label().' » supprimé.');
    }

    /** Export of the filtered rows (all columns, Excel colours kept). */
    public function export(Request $request)
    {
        $filter = new StudentFilter($request);
        $columns = Student::columns();
        $count = $filter->query()->count();

        Activity::log('export', "Export Excel de {$count} lignes".($filter->activeCount() ? ' (avec filtres)' : ''), 'student');

        $filename = 'Fichier_Global_'.Year::selected()?->name.'_'.now()->format('Y-m-d_His').'.xlsx';

        return response()->streamDownload(function () use ($filter, $columns) {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Fichier Global');

            $fills = ['yellow' => 'FFFF00', 'green' => '00B050', 'blue' => '0070C0', 'other' => 'D9D9D9'];
            $cells = [];
            foreach ($columns as $key => $col) {
                $style = (new Style)->setFontBold()->setBackgroundColor($fills[$col['group']])
                    ->setFontColor($col['group'] === 'blue' ? Color::WHITE : Color::BLACK)
                    ->setShouldWrapText(true);
                $cells[] = \OpenSpout\Common\Entity\Cell::fromValue($col['label'], $style);
            }
            $writer->addRow(new Row($cells));

            $filter->sorted()->chunk(1000, function ($students) use ($writer, $columns) {
                foreach ($students as $s) {
                    $vals = [];
                    foreach ($columns as $key => $col) {
                        $v = $s->getRawOriginal($key);
                        $vals[] = in_array($col['type'], ['money', 'rate']) ? ($v === null ? null : (float) $v)
                            : ($col['type'] === 'int' ? ($v === null ? null : (int) $v) : $v);
                    }
                    $writer->addRow(Row::fromValues($vals));
                }
            });
            $writer->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Closed years are read-only. */
    private function ensureOpen(?\App\Models\AcademicYear $year): void
    {
        abort_if(! $year, 404, 'Aucune année universitaire. Créez-en une dans « Années universitaires ».');
        abort_if($year->is_closed, 403, "L'année {$year->name} est clôturée (lecture seule).");
    }

    private function validated(Request $request, ?Student $student = null): array
    {
        $rules = [];
        foreach (Student::columns() as $key => $col) {
            if ($col['computed'] ?? false) {
                continue;
            }
            $rules[$key] = match ($col['type']) {
                'money' => ['nullable', 'numeric', 'between:-999999999,999999999'],
                'rate' => ['nullable', 'numeric', 'between:-10,10'],
                'int' => ['nullable', 'integer'],
                'text' => ['nullable', 'string', 'max:5000'],
                default => ['nullable', 'string', 'max:255'],
            };
        }
        $yearId = $student?->academic_year_id ?? Year::id();
        $rules['matricule'] = ['required', 'string', 'max:50',
            Rule::unique('students', 'matricule')->where('academic_year_id', $yearId)->ignore($student?->id)];
        $rules['nom_prenom'] = ['required', 'string', 'max:255'];
        $rules['email'] = ['nullable', 'email', 'max:255'];

        $data = $request->validate($rules, [], collect(Student::columns())->map(fn ($c) => $c['label'])->all());

        // Amounts are never NULL (0 by default, like in Excel)
        foreach ($data as $key => $v) {
            if (Student::column($key)['type'] === 'money' && ($v === null || $v === '')) {
                $data[$key] = 0;
            }
        }

        return $data;
    }
}
