<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();      // kept even if the user is deleted
            $table->string('action', 40)->index();         // created, updated, deleted, login, logout, login_failed, import, export...
            $table->string('subject_type', 40)->nullable()->index(); // student, user
            $table->unsignedBigInteger('subject_id')->nullable()->index();
            $table->string('subject_label')->nullable();   // e.g. "0000001 — NOM Prénom"
            $table->string('description')->nullable();
            $table->json('changes')->nullable();           // {field: {old, new}}
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
