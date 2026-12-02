<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\User;
use App\Services\YearImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Administrateur', 'email' => 'admin@uemf.ma', 'role' => User::ROLE_ADMIN],
            ['name' => 'Éditeur', 'email' => 'editeur@uemf.ma', 'role' => User::ROLE_EDITOR],
            ['name' => 'Agent de paiement', 'email' => 'caisse@uemf.ma', 'role' => User::ROLE_CASHIER],
            ['name' => 'Lecteur', 'email' => 'lecteur@uemf.ma', 'role' => User::ROLE_VIEWER],
        ];
        foreach ($users as $u) {
            // Existing accounts keep their password; new ones get a random one, shown once here.
            if (User::where('email', $u['email'])->exists()) {
                continue;
            }
            $password = Str::password(14, symbols: false);
            User::create($u + ['password' => $password, 'is_active' => true, 'email_verified_at' => now()]);
            $this->command->info("Compte créé : {$u['email']} — mot de passe : {$password}");
        }

        $y2024 = AcademicYear::updateOrCreate(['name' => '2024-2025'], ['start_year' => 2024, 'starts_on' => '2024-09-01', 'ends_on' => '2025-08-31']);
        $y2025 = AcademicYear::updateOrCreate(['name' => '2025-2026'], ['start_year' => 2025, 'starts_on' => '2025-09-01', 'ends_on' => '2026-08-31']);
        $y2025->makeCurrent();

        $file = database_path('data/fichier_global.xlsx');
        if (! is_file($file)) {
            $this->command->warn("Fichier {$file} introuvable — aucune donnée importée.");

            return;
        }

        $importer = app(YearImporter::class);
        foreach ([
            [$y2024, 'FG 2024-2025 31-08-25', 'Fichier Paiement 24-25 31-08-25'],
            [$y2025, 'Fichier Global', 'Fichier des paiements'],
        ] as [$year, $fg, $pay]) {
            $start = microtime(true);
            $s = $importer->import($year, $file, $fg, $pay, 'replace', 'fichier_global.xlsx');
            $this->command->info(sprintf('%s : %d étudiants, %d paiements, %d ajustements (%.1fs)',
                $year->name, $s['students'], $s['payments'], $s['adjustments'], microtime(true) - $start));
        }

        $y2024->update(['is_closed' => true]); // last year is closed (read-only)
    }
}
