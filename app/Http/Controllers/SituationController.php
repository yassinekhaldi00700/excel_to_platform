<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\Activity;
use App\Support\Situation;
use App\Support\Year;
use Illuminate\Http\Request;

class SituationController extends Controller
{
    public function index(Request $request)
    {
        $year = Year::selected();
        $q = trim((string) $request->input('matricule'));
        $student = null;
        $matches = collect();

        if ($q !== '' && $year) {
            $base = Student::where('academic_year_id', $year->id);
            $student = (clone $base)->where('matricule', $q)->first();
            if (! $student && mb_strlen($q) >= 3) {
                $matches = (clone $base)->where(fn ($w) => $w->where('nom_prenom', 'like', "%$q%")->orWhere('matricule', 'like', "$q%")->orWhere('cin', $q))
                    ->orderBy('nom_prenom')->limit(15)->get(['matricule', 'nom_prenom', 'ets', 'filiere', 'niveau']);
                if ($matches->count() === 1) {
                    $student = (clone $base)->where('matricule', $matches->first()->matricule)->first();
                    $matches = collect();
                }
            }
        }

        $current = $previous = null;
        if ($student) {
            $student->load('payments', 'year');
            $current = Situation::build($student);
            if ($prev = $student->previousYearRecord()) {
                $prev->load('payments', 'year');
                $previous = Situation::build($prev);
            }
            Activity::log('situation', 'Consultation de la situation financière ('.$year->name.')', 'student', $student->id, $student->label());
        }

        return view('situation.index', compact('year', 'q', 'student', 'matches', 'current', 'previous'));
    }
}
