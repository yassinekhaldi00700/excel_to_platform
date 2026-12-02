<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('matricule', 50)->index();
            // paiement | remboursement (negative) | regularisation | ajustement (import difference)
            $table->string('type', 20)->default('paiement')->index();
            $table->decimal('amount', 14, 2);
            $table->string('mode', 60)->nullable()->index();
            $table->date('paid_on')->nullable()->index();
            $table->date('due_on')->nullable();          // cheque due date / date d'encaissement
            $table->string('reference', 120)->nullable(); // cheque n°, transfer ref…
            $table->string('comment', 500)->nullable();
            $table->unsignedSmallInteger('slot')->nullable(); // position in the Excel sheet (paiement 1..20)
            $table->string('source', 20)->default('saisie'); // saisie | lot | import
            $table->uuid('batch_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_year_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
