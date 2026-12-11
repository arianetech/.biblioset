<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('mots_cles')->nullable();
            $table->string('niveau_acces')->default('campus');
            $table->string('fichier_path')->nullable();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('encadreur_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('auteur_id');
            $table->dropConstrainedForeignId('encadreur_id');
            $table->dropColumn(['mots_cles', 'niveau_acces', 'fichier_path']);
        });
    }
};
