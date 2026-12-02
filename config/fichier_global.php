<?php

/*
|--------------------------------------------------------------------------
| Fichier Global — column definitions
|--------------------------------------------------------------------------
| One entry per column of the Excel sheet "Fichier Global", in the same order.
|   letter   : Excel column letter (used by the importer)
|   label    : header shown in the UI (same as the Excel header)
|   type     : string | text | money | rate | int
|   group    : yellow (important, visible by default) | green | blue | other
|   computed : formula recalculated automatically when a row is edited
|   formula  : human-readable formula (shown as tooltip)
|   filter   : select => dropdown filter with distinct values
*/

return [

    'sheet' => 'Fichier Global',


    /*
    | Excel layouts recognised by the importer (column letters per field).
    | The layout is detected automatically from the header row ("anchors").
    | "fg_2025" = Fichier Global 2025-2026 (default, use it for new years too).
    | "fg_2024" = FG 2024-2025.
    */
    'layouts' => [
        'fg_2025' => [
            'label' => 'Fichier Global (format 2025-2026)',
            'anchors' => ['A' => 'matricule', 'AN' => 'net exigible', 'AT' => 'encaissement'],
            'map' => null, // null = use the "letter" of each column below
        ],
        'fg_2024' => [
            'label' => 'FG 2024-2025',
            'anchors' => ['A' => 'matricule', 'G' => 'nom et prenom', 'AU' => 'net exigible'],
            'map' => [
                'matricule' => 'A', 'cin' => 'D', 'fondation' => 'F', 'nom_prenom' => 'G', 'ets' => 'H', 'filiere' => 'I',
                'niveau' => 'J', 'email' => 'K', 'nationalite' => 'L', 'report_prev' => 'M', 'penalite_prev' => 'N',
                'report_global' => 'O', 'fs' => 'P', 'frais_divers' => 'Q', 'frais_ceremonie' => 'R', 'frais_concours' => 'S',
                'frais_complexe' => 'T', 'ajournement' => 'X', 'heb' => 'Z', 'rest' => 'AA', 'excellence' => 'AB', 'merite' => 'AC',
                'taux_global' => 'AD', 'bourse_scolarite' => 'AE', 'remise_5' => 'AF', 'rrr_accordes' => 'AG', 'type_reduction' => 'AH',
                'taux_reduction' => 'AI', 'reduction_corporation' => 'AJ', 'mobilite' => 'AK', 'pourcentage_fratrie' => 'AL',
                'matricule_frere' => 'AM', 'bourse_fratrie' => 'AN', 'exoneration_complexe' => 'AO', 'tranche_1' => 'AP',
                'frais_inscription_t1' => 'AQ', 'tranche_1_total' => 'AR', 'tranche_2' => 'AS', 'tranche_3' => 'AT',
                'net_exigible' => 'AU', 'encaissement' => 'AV', 'solde_prev' => 'AW', 'solde_cur' => 'AX', 'solde_global' => 'AY',
                'penalites_cur' => 'AZ', 'solde_global_penalites' => 'BA', 'reliquat_t1' => 'BB', 'reliquat_t2' => 'BC', 'reliquat_t3' => 'BD',
            ],
        ],
    ],

    // Payment methods offered in the forms (imported values are normalised to these when recognised)
    'payment_modes' => ['Espèces', 'Chèque', 'Virement', 'Cashpooling', 'CBB', 'CMI', 'TPE', 'E-COM', 'Autre'],

    'columns' => [
        'matricule'          => ['letter' => 'A',  'label' => 'Matricule',                 'type' => 'string', 'group' => 'yellow'],
        'cin'                => ['letter' => 'B',  'label' => 'CIN',                       'type' => 'string', 'group' => 'green'],
        'fondation'          => ['letter' => 'C',  'label' => 'Fondation / autre',         'type' => 'string', 'group' => 'yellow', 'filter' => 'select'],
        'declare_inscrit'    => ['letter' => 'D',  'label' => 'Déclaré inscrit',           'type' => 'string', 'group' => 'green',  'filter' => 'select'],
        'nom_prenom'         => ['letter' => 'E',  'label' => 'Nom et prénom',             'type' => 'string', 'group' => 'yellow'],
        'ets'                => ['letter' => 'F',  'label' => 'ETS',                       'type' => 'string', 'group' => 'yellow', 'filter' => 'select'],
        'filiere'            => ['letter' => 'G',  'label' => 'Filière',                   'type' => 'string', 'group' => 'yellow', 'filter' => 'select'],
        'niveau'             => ['letter' => 'H',  'label' => "Niveau d'étude",            'type' => 'string', 'group' => 'yellow', 'filter' => 'select'],
        'sexe'               => ['letter' => 'I',  'label' => 'Sexe',                      'type' => 'string', 'group' => 'green',  'filter' => 'select'],
        'nationalite'        => ['letter' => 'J',  'label' => 'Nationalité',               'type' => 'string', 'group' => 'green',  'filter' => 'select'],
        'email'              => ['letter' => 'K',  'label' => 'E-mail',                    'type' => 'string', 'group' => 'green'],
        'report_prev'        => ['letter' => 'L',  'label' => 'Report {prev}',              'type' => 'money',  'group' => 'green'],
        'penalite_prev'      => ['letter' => 'M',  'label' => 'Pénalité {prev}',            'type' => 'money',  'group' => 'green'],
        'report_global'      => ['letter' => 'N',  'label' => 'Report Global',             'type' => 'money',  'group' => 'yellow', 'computed' => true, 'formula' => 'Report {prev} + Pénalité {prev}'],
        'fs'                 => ['letter' => 'O',  'label' => 'FS',                        'type' => 'money',  'group' => 'yellow'],
        'frais_inscription'  => ['letter' => 'P',  'label' => "Frais d'inscription",       'type' => 'money',  'group' => 'yellow'],
        'frais_divers'       => ['letter' => 'Q',  'label' => 'Frais divers',              'type' => 'money',  'group' => 'yellow'],
        'frais_ceremonie'    => ['letter' => 'R',  'label' => 'Frais de cérémonie',        'type' => 'money',  'group' => 'yellow'],
        'frais_concours'     => ['letter' => 'S',  'label' => 'Frais de concours',         'type' => 'money',  'group' => 'yellow'],
        'frais_complexe'     => ['letter' => 'T',  'label' => 'Frais de complexe',         'type' => 'money',  'group' => 'yellow'],
        'ajournement'        => ['letter' => 'U',  'label' => 'Ajournement OUI/NON',       'type' => 'string', 'group' => 'green',  'filter' => 'select'],
        'montant_ajournement'=> ['letter' => 'V',  'label' => 'Montant',                   'type' => 'money',  'group' => 'yellow'],
        'heb'                => ['letter' => 'W',  'label' => 'HEB',                       'type' => 'int',    'group' => 'green'],
        'rest'               => ['letter' => 'X',  'label' => 'REST',                      'type' => 'int',    'group' => 'green'],
        'excellence'         => ['letter' => 'Y',  'label' => 'Excellence',                'type' => 'rate',   'group' => 'yellow'],
        'merite'             => ['letter' => 'Z',  'label' => 'Mérite',                    'type' => 'rate',   'group' => 'yellow'],
        'taux_global'        => ['letter' => 'AA', 'label' => 'Globale',                   'type' => 'rate',   'group' => 'green'],
        'bourse_scolarite'   => ['letter' => 'AB', 'label' => 'Montant de bourse de scolarité à déduire', 'type' => 'money', 'group' => 'green'],
        'remise_5'           => ['letter' => 'AC', 'label' => 'Remise 5%',                 'type' => 'rate',   'group' => 'green'],
        'rrr_accordes'       => ['letter' => 'AD', 'label' => 'RRR accordés en chiffres',  'type' => 'money',  'group' => 'yellow'],
        'type_reduction'     => ['letter' => 'AE', 'label' => 'Type de réduction conventionnée', 'type' => 'string', 'group' => 'yellow', 'filter' => 'select'],
        'taux_reduction'     => ['letter' => 'AF', 'label' => 'Taux de réduction conventionnée', 'type' => 'rate', 'group' => 'yellow'],
        'reduction_corporation' => ['letter' => 'AG', 'label' => 'Montant de réduction de corporation à déduire', 'type' => 'money', 'group' => 'yellow'],
        'mobilite'           => ['letter' => 'AH', 'label' => 'Mobilité',                  'type' => 'money',  'group' => 'green'],
        'pourcentage_fratrie'=> ['letter' => 'AI', 'label' => 'Pourcentage',               'type' => 'rate',   'group' => 'yellow'],
        'matricule_frere'    => ['letter' => 'AJ', 'label' => 'Matricule frère',           'type' => 'string', 'group' => 'yellow'],
        'bourse_fratrie'     => ['letter' => 'AK', 'label' => 'Montant de bourse de fratrie à déduire', 'type' => 'money', 'group' => 'yellow'],
        'bourse_unaoc'       => ['letter' => 'AL', 'label' => 'Bourse UNAOC',              'type' => 'money',  'group' => 'yellow'],
        'exoneration_complexe' => ['letter' => 'AM', 'label' => 'Exonération complexe',    'type' => 'money',  'group' => 'yellow'],
        'net_exigible'       => ['letter' => 'AN', 'label' => 'NET EXIGIBLE',              'type' => 'money',  'group' => 'yellow', 'computed' => true,
                                 'formula' => 'FS + Frais inscription + divers + cérémonie + concours + complexe − Bourse scolarité − RRR − Réduction corporation − Mobilité − Bourse fratrie − Exonération complexe − Montant ajournement − Bourse UNAOC'],
        'frais_inscription_t1' => ['letter' => 'AO', 'label' => "Frais d'inscription (T1)", 'type' => 'money', 'group' => 'yellow'],
        'tranche_1'          => ['letter' => 'AP', 'label' => 'Tranche 1',                 'type' => 'money',  'group' => 'yellow'],
        'tranche_1_total'    => ['letter' => 'AQ', 'label' => 'Tranche 1 (avant 02/09)','type' => 'money',  'group' => 'yellow'],
        'tranche_2'          => ['letter' => 'AR', 'label' => 'Tranche 2 (avant 31/12)', 'type' => 'money', 'group' => 'yellow'],
        'tranche_3'          => ['letter' => 'AS', 'label' => 'Tranche 3 (avant 31/03)', 'type' => 'money', 'group' => 'yellow', 'computed' => true, 'formula' => 'NET EXIGIBLE − Tranche 1 − Tranche 2'],
        'encaissement'       => ['letter' => 'AT', 'label' => 'ENCAISSEMENT',              'type' => 'money',  'group' => 'yellow', 'computed' => true, 'formula' => 'Somme des paiements enregistrés (paiements + remboursements + régularisations)'],
        'solde_prev'         => ['letter' => 'AU', 'label' => 'Solde {prev}',               'type' => 'money',  'group' => 'blue', 'computed' => true, 'formula' => 'SI Encaissement ≥ Report Global ALORS 0 SINON Report Global − Encaissement'],
        'solde_cur'          => ['letter' => 'AV', 'label' => 'Solde {cur}',               'type' => 'money',  'group' => 'blue', 'computed' => true, 'formula' => 'Report Global + NET EXIGIBLE − Encaissement − Solde {prev}'],
        'solde_global'       => ['letter' => 'AW', 'label' => 'Solde Global',              'type' => 'money',  'group' => 'blue', 'computed' => true, 'formula' => 'Solde {prev} + Solde {cur} + Ajustement (fichier paiements)'],
        'penalites_cur'      => ['letter' => 'AX', 'label' => 'Pénalités {cur}',           'type' => 'money',  'group' => 'blue'],
        'solde_global_penalites' => ['letter' => 'AY', 'label' => 'Solde Global incluant les pénalités {cur}', 'type' => 'money', 'group' => 'blue', 'computed' => true, 'formula' => 'Solde Global + Pénalités {cur}'],
        'reliquat_t1'        => ['letter' => 'AZ', 'label' => 'Reliquat T1',               'type' => 'money',  'group' => 'yellow', 'computed' => true, 'formula' => 'SI Encaissement ≥ Report Global + T1 ALORS 0 SINON Report Global + T1 − Encaissement'],
        'reliquat_t2'        => ['letter' => 'BA', 'label' => 'Reliquat T2',               'type' => 'money',  'group' => 'yellow', 'computed' => true, 'formula' => 'SI Encaissement ≥ Report + T1 + T2 ALORS 0 SINON Report + T1 + T2 − Encaissement − Reliquat T1'],
        'reliquat_t3'        => ['letter' => 'BB', 'label' => 'Reliquat T3',               'type' => 'money',  'group' => 'yellow', 'computed' => true, 'formula' => 'Report + T1 + T2 + T3 − Reliquat T1 − Reliquat T2 − Encaissement'],
        'observation'        => ['letter' => 'BC', 'label' => 'Observation',               'type' => 'text',   'group' => 'green'],
        'solde_hors_penalites' => ['letter' => 'BD', 'label' => 'Solde hors pénalités',    'type' => 'money',  'group' => 'other', 'computed' => true, 'formula' => 'Solde Global incl. pénalités − Pénalité {prev} − Pénalités {cur}'],
        'situation_26_27'    => ['letter' => 'BE', 'label' => 'Situation 26/27',           'type' => 'string', 'group' => 'other', 'filter' => 'select'],
        // Not an Excel column: part of "Solde Global" that comes from the payments file (5 students). Kept so totals match Excel exactly.
        'ajustement_solde'   => ['letter' => null, 'label' => 'Ajustement solde (paiements)', 'type' => 'money', 'group' => 'other'],
        // From the payments sheet ("COMMENTAIRE")
        'commentaire_paiement' => ['letter' => null, 'label' => 'Commentaire paiements', 'type' => 'text', 'group' => 'other'],
    ],

    'groups' => [
        'yellow' => ['label' => 'Colonnes importantes', 'class' => 'bg-yellow-300 text-yellow-950'],
        'green'  => ['label' => 'Informations complémentaires', 'class' => 'bg-emerald-500 text-white'],
        'blue'   => ['label' => 'Soldes', 'class' => 'bg-sky-600 text-white'],
        'other'  => ['label' => 'Autres', 'class' => 'bg-slate-200 text-slate-800'],
    ],

    // Sections used on the detail page & edit form
    'sections' => [
        'Identité' => ['matricule', 'cin', 'nom_prenom', 'sexe', 'nationalite', 'email', 'fondation', 'declare_inscrit', 'situation_26_27'],
        'Scolarité' => ['ets', 'filiere', 'niveau'],
        'Report année précédente' => ['report_prev', 'penalite_prev', 'report_global'],
        'Frais' => ['fs', 'frais_inscription', 'frais_divers', 'frais_ceremonie', 'frais_concours', 'frais_complexe', 'ajournement', 'montant_ajournement', 'heb', 'rest'],
        'Bourses & réductions' => ['excellence', 'merite', 'taux_global', 'bourse_scolarite', 'remise_5', 'rrr_accordes', 'type_reduction', 'taux_reduction', 'reduction_corporation', 'mobilite', 'pourcentage_fratrie', 'matricule_frere', 'bourse_fratrie', 'bourse_unaoc', 'exoneration_complexe'],
        'Échéancier' => ['net_exigible', 'frais_inscription_t1', 'tranche_1', 'tranche_1_total', 'tranche_2', 'tranche_3'],
        'Encaissement & soldes' => ['encaissement', 'solde_prev', 'solde_cur', 'ajustement_solde', 'solde_global', 'penalites_cur', 'solde_global_penalites', 'solde_hors_penalites'],
        'Reliquats' => ['reliquat_t1', 'reliquat_t2', 'reliquat_t3'],
        'Suivi' => ['observation', 'commentaire_paiement'],
    ],
];
