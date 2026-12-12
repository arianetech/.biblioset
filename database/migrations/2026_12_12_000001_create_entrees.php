<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('matricule', 30)->nullable()->unique();
            $t->string('prenom')->nullable();
        });
        Schema::create('entrees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('entree_at');
            $t->timestamp('sortie_at')->nullable();
            $t->boolean('sortie_auto')->default(false);
            $t->index(['user_id', 'sortie_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entrees');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['matricule', 'prenom']));
    }
};
