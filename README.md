# Fichier Global — UEMF

Application Laravel 12 de suivi financier des étudiants : années universitaires, Fichier Global,
paiements (saisie manuelle et par lot), situation financière par matricule, 4 rôles et journal d'activité.

## Lancer le projet (Windows + XAMPP)

1. Démarrer **MySQL** depuis le panneau XAMPP.
2. Dans ce dossier :

```bash
composer install
npm install && npm run build
php -d memory_limit=2048M artisan migrate:fresh --seed   # tables + comptes + import 2024-2025 et 2025-2026 (≈ 40 s)
php artisan serve
```

3. Ouvrir http://127.0.0.1:8000 — base MySQL `fichier_global` (voir `.env`).

## Rôles

| Rôle | Compte | Accès |
|---|---|---|
| Administrateur | admin@uemf.ma | Tout : tableau de bord, années, import, Fichier Global, paiements, utilisateurs, journal |
| Éditeur | editeur@uemf.ma | Fichier Global : consulter, modifier, exporter + situation |
| Agent de paiement | caisse@uemf.ma | Saisir des paiements (un par un ou par lot Excel/CSV) + situation |
| Lecteur | lecteur@uemf.ma | Situation d'un étudiant : taper le matricule → relevé imprimable |

Les mots de passe ne sont pas écrits ici. Sur une base vide, `--seed` génère un mot de passe aléatoire par compte et l'affiche une seule fois dans le terminal. Chaque utilisateur peut changer le sien (menu en haut à droite).

## Années universitaires (admin → « Années universitaires »)

1. **Créer** l'année (ex. `2026-2027` ou `26/27`).
2. **Importer** son classeur Excel : choisir la feuille Fichier Global et, si disponible, la feuille des paiements.
   Formats reconnus automatiquement : Fichier Global 2025-2026 (à utiliser pour les nouvelles années) et FG 2024-2025.
3. **Définir comme année en cours** → elle s'affiche par défaut pour tout le monde.
4. **Clôturer** l'ancienne année → lecture seule (aucune modification, aucun paiement).

Le sélecteur « Année » en haut de l'écran permet à chacun de consulter une autre année.
Les libellés suivent l'année (« Report 24-25 » en 2025-2026, « Report 25-26 » en 2026-2027…).

## Paiements

- Chaque paiement est une ligne : montant, mode, date, échéance (chèque), référence, commentaire, saisi par.
- **ENCAISSEMENT = somme des paiements** de l'étudiant (paiements + régularisations − remboursements).
  À chaque ajout/suppression, l'encaissement, les soldes et les reliquats T1/T2/T3 sont recalculés.
- Agent de paiement : ajoute des paiements ; peut supprimer **ses** paiements le jour même. L'admin peut tout corriger
  et saisir des remboursements / régularisations.
- **Par lot** : fichier `.xlsx` ou `.csv` (colonnes Matricule, Montant, Mode, Date, [Echeance, Reference, Commentaire]) →
  aperçu avec contrôles (matricule inconnu, montant/date invalides, doublon possible) → validation. Modèle téléchargeable.
- Import Excel : les colonnes « paiement 1…20 », « Remboursement », « Regularisation de penalite » deviennent des lignes de paiement.
  Si le fichier des paiements ne correspond pas exactement au Fichier Global, une ligne « Ajustement import » conserve le montant d'Excel
  (2025-2026 : 0 écart ; 2024-2025 : 16 écarts).

## Situation étudiant

Reprend la feuille « Situation Fin 24-25&25-26 » : année précédente et année sélectionnée côte à côte —
droits et frais, déductions (bourses, réductions, fratrie…), NET EXIGIBLE, liste des encaissements, reste à payer,
pénalités, remboursement, reste net, échéancier T1/T2/T3. Bouton « Imprimer » (avec logo).

## Journal d'activité

Connexions, modifications champ par champ, paiements ajoutés/supprimés, lots, imports, années, consultations de situation, exports.

## Tests

```bash
php artisan test
```
