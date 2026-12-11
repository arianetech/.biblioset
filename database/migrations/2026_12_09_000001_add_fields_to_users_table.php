<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('etudiant');
            $table->string('statut')->default('en_attente');
            $table->string('telephone')->nullable();
            $table->string('filiere')->nullable();
            $table->string('justificatif_path')->nullable();
            $table->date('justificatif_expire_at')->nullable();
            $table->string('motif_rejet')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'statut', 'telephone', 'filiere', 'justificatif_path', 'justificatif_expire_at', 'motif_rejet']);
        });
    }
};
