<?php

namespace App\Support;

use App\Models\Student;

/**
 * Builds the financial statement of one student for one year,
 * following the Excel sheet "Situation Fin 24-25&25-26".
 */
class Situation
{
    public static function build(Student $s): array
    {
        $n = fn ($k) => (float) ($s->{$k} ?? 0);
        $report = $n('report_global');

        $bourseType = $n('excellence') > 0 ? 'Excellence' : ($n('merite') > 0 ? 'Mérite' : null);
        $frere = $s->matricule_frere && $s->matricule_frere !== '-'
            ? Student::where('academic_year_id', $s->academic_year_id)->where('matricule', $s->matricule_frere)->value('nom_prenom')
            : null;

        // [label, débit, crédit, detail]
        $lines = [
            ['Droit annuel', $n('fs') + $n('frais_inscription'), 0, null],
            ['Frais divers', $n('frais_divers'), 0, null],
            ['Frais de concours', $n('frais_concours'), 0, null],
            ['Report années antérieures', max($report, 0), max(-$report, 0), $report < 0 ? 'Crédit reporté' : null],
            ['Ajournement', 0, $n('montant_ajournement'), $s->ajournement ? 'Ajournement : '.$s->ajournement : null],
            ['Frais de cérémonie', $n('frais_ceremonie'), 0, null],
            ['Frais de complexe', $n('frais_complexe'), 0, null],
            ['Bourse de scolarité', 0, $n('bourse_scolarite'), $bourseType ? $bourseType.' — '.Fmt::rate($s->taux_global) : null],
            ['Remise paiement total', 0, $n('rrr_accordes'), $n('remise_5') > 0 ? Fmt::rate($s->remise_5) : null],
            ['Réduction de corporation', 0, $n('reduction_corporation'), $s->type_reduction && $s->type_reduction !== '-' ? $s->type_reduction.' — '.Fmt::rate($s->taux_reduction) : null],
            ['Mobilité', 0, $n('mobilite'), null],
            ['Bourse fratrie', 0, $n('bourse_fratrie'), $frere ? 'Frère/sœur : '.$s->matricule_frere.' — '.$frere : null],
            ['Exonération complexe', 0, $n('exoneration_complexe'), null],
            ['Bourse UNAOC', 0, $n('bourse_unaoc'), null],
        ];
        // hide empty optional lines, keep the main ones
        $always = ['Droit annuel', 'Frais divers', 'Frais de concours', 'Report années antérieures', 'Frais de cérémonie', 'Frais de complexe'];
        $lines = array_values(array_filter($lines, fn ($l) => in_array($l[0], $always) || $l[1] != 0 || $l[2] != 0));

        $debit = array_sum(array_column($lines, 1));
        $credit = array_sum(array_column($lines, 2));
        $net = $debit - $credit;

        $payments = $s->payments->where('type', '!=', 'remboursement')->values();
        $refunds = $s->payments->where('type', 'remboursement')->values();
        $paid = (float) $payments->sum('amount');
        $refund = -(float) $refunds->sum('amount'); // positive amount given back to the student

        $reste = $net - $paid;
        $penalty = $n('penalites_cur');
        $totalDue = $reste + $penalty;
        $adjust = $n('ajustement_solde');
        $resteNet = $totalDue + $refund + $adjust;

        $tranches = [];
        foreach ([
            ['T1', $report + $n('tranche_1_total'), $n('reliquat_t1'), 'avant 02/09'],
            ['T2', $n('tranche_2'), $n('reliquat_t2'), 'avant 31/12'],
            ['T3', $n('tranche_3'), $n('reliquat_t3'), 'avant 31/03'],
        ] as [$label, $due, $left, $when]) {
            $tranches[] = ['label' => $label, 'when' => $when, 'due' => $due, 'paid' => $due - $left, 'left' => $left];
        }

        return [
            'student' => $s,
            'year' => $s->year,
            'lines' => $lines,
            'debit' => $debit,
            'credit' => $credit,
            'net' => $net,
            'payments' => $payments,
            'refunds' => $refunds,
            'paid' => $paid,
            'reste' => $reste,
            'penalty' => $penalty,
            'totalDue' => $totalDue,
            'refund' => $refund,
            'adjust' => $adjust,
            'resteNet' => $resteNet,
            'tranches' => $tranches,
            'resteTranches' => array_sum(array_column($tranches, 'left')),
        ];
    }
}
