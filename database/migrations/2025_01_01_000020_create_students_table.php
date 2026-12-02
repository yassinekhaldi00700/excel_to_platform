<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            foreach (config('fichier_global.columns') as $key => $col) {
                $c = match ($col['type']) {
                    'money'  => $table->decimal($key, 14, 2)->default(0),
                    'rate'   => $table->decimal($key, 8, 4)->nullable(),
                    'int'    => $table->integer($key)->nullable(),
                    'text'   => $table->text($key)->nullable(),
                    default  => $table->string($key, 255)->nullable(),
                };
                if ($key === 'matricule') {
                    $c->nullable(false)->index();
                } elseif (($col['filter'] ?? null) === 'select' || in_array($key, ['nom_prenom', 'cin', 'email'])) {
                    $c->index();
                }
            }
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One row per student per academic year
            $table->unique(['academic_year_id', 'matricule']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
