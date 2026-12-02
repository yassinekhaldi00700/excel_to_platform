<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use App\Support\Year;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $yid = Year::id();
        $kpi = Student::query()->where('academic_year_id', $yid)->selectRaw('
            COUNT(*) as total,
            SUM(net_exigible) as net_exigible,
            SUM(encaissement) as encaissement,
            SUM(report_global) as report_global,
            SUM(solde_global) as solde_global,
            SUM(solde_global_penalites) as solde_penalites,
            SUM(penalites_cur) as penalites,
            SUM(reliquat_t1) as reliquat_t1,
            SUM(reliquat_t2) as reliquat_t2,
            SUM(reliquat_t3) as reliquat_t3,
            SUM(bourse_scolarite + bourse_fratrie + reduction_corporation + rrr_accordes + mobilite + bourse_unaoc) as avantages,
            SUM(CASE WHEN solde_global_penalites > 0.009 THEN 1 ELSE 0 END) as debiteurs,
            SUM(CASE WHEN solde_global_penalites BETWEEN -0.009 AND 0.009 THEN 1 ELSE 0 END) as soldes,
            SUM(CASE WHEN solde_global_penalites < -0.009 THEN 1 ELSE 0 END) as crediteurs
        ')->first();

        $du = (float) $kpi->net_exigible + (float) $kpi->report_global;
        $taux = $du > 0 ? min(100, (float) $kpi->encaissement / $du * 100) : 0;

        $byEts = Student::query()->where('academic_year_id', $yid)
            ->select('ets', DB::raw('COUNT(*) as n'), DB::raw('SUM(net_exigible) as net'), DB::raw('SUM(report_global) as report'),
                DB::raw('SUM(encaissement) as enc'), DB::raw('SUM(solde_global_penalites) as solde'),
                DB::raw('SUM(CASE WHEN solde_global_penalites > 0.009 THEN 1 ELSE 0 END) as debiteurs'))
            ->groupBy('ets')->orderByDesc('net')->get();

        $topDebiteurs = Student::query()->where('academic_year_id', $yid)->where('solde_global_penalites', '>', 0)
            ->orderByDesc('solde_global_penalites')->limit(10)
            ->get(['id', 'matricule', 'nom_prenom', 'ets', 'filiere', 'niveau', 'solde_global_penalites']);

        $byNiveau = Student::query()->where('academic_year_id', $yid)->select('niveau', DB::raw('COUNT(*) as n'))
            ->groupBy('niveau')->orderBy('niveau')->pluck('n', 'niveau');

        $recent = ActivityLog::query()->whereIn('action', ['created', 'updated', 'deleted', 'import', 'payment_added', 'payment_deleted', 'payment_batch'])
            ->latest('id')->limit(8)->get();

        return view('dashboard', compact('kpi', 'taux', 'byEts', 'topDebiteurs', 'byNiveau', 'recent'));
    }
}
