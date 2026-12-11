<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('encadreur_id')->constrained('users')->cascadeOnDelete();
            $t->string('type');
            $t->string('titre');
            $t->string('mots_cles')->nullable();
            $t->text('resume');
            $t->string('niveau_acces');
            $t->string('fichier_path');
            $t->string('statut')->default('encadreur');
            $t->unsignedTinyInteger('similarite')->nullable();
            $t->string('motif_rejet')->nullable();
            $t->timestamp('consentement_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depots');
    }
};
