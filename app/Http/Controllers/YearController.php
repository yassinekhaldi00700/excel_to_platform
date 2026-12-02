<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Services\YearImporter;
use App\Support\Activity;
use App\Support\StudentFilter;
use App\Support\Year;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class YearController extends Controller
{
    public function index()
    {
        $years = AcademicYear::query()->orderByDesc('start_year')->get();
        $stats = DB::table('students')->selectRaw('academic_year_id, COUNT(*) n, SUM(net_exigible) net, SUM(encaissement) enc, SUM(solde_global_penalites) solde')
            ->groupBy('academic_year_id')->get()->keyBy('academic_year_id');
        $payments = DB::table('payments')->selectRaw('academic_year_id, COUNT(*) n')->groupBy('academic_year_id')->pluck('n', 'academic_year_id');

        $next = ($years->max('start_year') ?? (int) date('Y') - 1) + 1;

        return view('years.index', compact('years', 'stats', 'payments', 'next'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after:starts_on'],
        ], [], ['name' => 'année', 'starts_on' => 'date de début', 'ends_on' => 'date de fin']);

        $start = AcademicYear::parseStartYear($data['name']);
        if (! $start) {
            return back()->withErrors(['name' => 'Format attendu : 2026-2027 (ou 26/27).'])->withInput();
        }
        $name = $start.'-'.($start + 1);
        if (AcademicYear::where('name', $name)->exists()) {
            return back()->withErrors(['name' => "L'année {$name} existe déjà."])->withInput();
        }

        $year = AcademicYear::create([
            'name' => $name,
            'start_year' => $start,
            'starts_on' => $data['starts_on'] ?? "$start-09-01",
            'ends_on' => $data['ends_on'] ?? ($start + 1).'-08-31',
            'is_current' => AcademicYear::count() === 0,
        ]);
        Activity::log('year', "Année {$name} créée", 'year', $year->id, $name);

        return redirect()->route('years.import', $year)->with('success', "Année {$name} créée. Importez maintenant son fichier Excel.");
    }

    public function makeCurrent(AcademicYear $year)
    {
        $year->makeCurrent();
        Year::select($year);
        Activity::log('year', "Année {$year->name} définie comme année en cours", 'year', $year->id, $year->name);

        return back()->with('success', "{$year->name} est maintenant l'année en cours.");
    }

    public function toggleClose(AcademicYear $year)
    {
        $year->update(['is_closed' => ! $year->is_closed]);
        Activity::log('year', ($year->is_closed ? 'Année clôturée (lecture seule)' : 'Année réouverte').' : '.$year->name, 'year', $year->id, $year->name);

        return back()->with('success', $year->is_closed ? "{$year->name} est clôturée : plus aucune modification possible." : "{$year->name} est réouverte.");
    }

    public function destroy(Request $request, AcademicYear $year)
    {
        if ($year->is_current) {
            return back()->withErrors(['year' => "Impossible de supprimer l'année en cours."]);
        }
        if ($request->input('confirm_name') !== $year->name) {
            return back()->withErrors(['year' => "Tapez exactement « {$year->name} » pour confirmer la suppression."]);
        }
        $n = $year->students()->count();
        $year->delete();
        if (session('year_id') == $year->id) {
            session()->forget('year_id');
        }
        StudentFilter::flushOptions();
        Activity::log('year', "Année {$year->name} supprimée avec ses {$n} étudiants et leurs paiements", 'year', $year->id, $year->name);

        return redirect()->route('years.index')->with('success', "Année {$year->name} supprimée.");
    }

    // ---------------------------------------------------------------- import (2 steps)

    public function importForm(AcademicYear $year)
    {
        return view('years.import', ['year' => $year, 'step' => 1]);
    }

    public function importUpload(Request $request, AcademicYear $year, YearImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:102400']], [], ['file' => 'fichier']);

        $file = $request->file('file');
        $stored = $file->storeAs('imports', Str::uuid().'.xlsx', 'local');

        try {
            $sheets = $importer->sheetNames(Storage::disk('local')->path($stored));
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored);

            return back()->withErrors(['file' => $e->getMessage()]);
        }

        session(['year_import' => ['year' => $year->id, 'path' => $stored, 'name' => $file->getClientOriginalName()]]);

        return view('years.import', [
            'year' => $year,
            'step' => 2,
            'sheets' => $sheets,
            'guess' => $importer->guessSheets($sheets, $year),
            'fileName' => $file->getClientOriginalName(),
        ]);
    }

    public function importRun(Request $request, AcademicYear $year, YearImporter $importer)
    {
        $pending = session('year_import');
        abort_unless($pending && $pending['year'] === $year->id, 419, 'Session expirée : rechargez le fichier.');

        $data = $request->validate([
            'fg_sheet' => ['required', 'string'],
            'pay_sheet' => ['nullable', 'string'],
            'mode' => ['required', 'in:upsert,replace'],
        ]);
        if ($data['mode'] === 'replace' && ! $request->boolean('confirm_replace')) {
            return redirect()->route('years.import', $year)->withErrors(['mode' => 'Cochez la confirmation pour remplacer toutes les données de l\'année.']);
        }

        @set_time_limit(900);
        ini_set('memory_limit', '2048M');
        $path = Storage::disk('local')->path($pending['path']);

        try {
            $s = $importer->import($year, $path, $data['fg_sheet'], $data['pay_sheet'] ?: null, $data['mode'], $pending['name']);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('years.import', $year)->withErrors(['file' => "Échec de l'import : ".$e->getMessage()]);
        } finally {
            Storage::disk('local')->delete($pending['path']);
            session()->forget('year_import');
        }

        StudentFilter::flushOptions();
        Year::select($year);

        return redirect()->route('years.index')->with('success', sprintf(
            '%s : %d étudiants importés (%d créés, %d mis à jour), %d paiements, %d lignes d\'ajustement.%s',
            $year->name, $s['students'], $s['created'], $s['updated'], $s['payments'], $s['adjustments'],
            $s['payments_unknown'] ? " {$s['payments_unknown']} matricules du fichier des paiements absents du Fichier Global ont été ignorés." : ''));
    }

    /** Year selector in the top bar (all roles). */
    public function select(Request $request)
    {
        $year = AcademicYear::findOrFail($request->input('year_id'));
        Year::select($year);

        return back();
    }
}
