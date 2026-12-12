<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entrees', function (Blueprint $t) {
            $t->timestamp('entree_at')->nullable()->change();
            $t->string('anomalie')->nullable();
        });
        Schema::create('affichages', function (Blueprint $t) {
            $t->id();
            $t->string('jeton_hash', 64)->unique();
            $t->timestamp('revoque_at')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affichages');
        Schema::table('entrees', fn (Blueprint $t) => $t->dropColumn('anomalie'));
    }
};
