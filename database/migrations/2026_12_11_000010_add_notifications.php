<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('depots', fn (Blueprint $t) => $t->string('similarite_source')->nullable());
        Schema::table('users', fn (Blueprint $t) => $t->boolean('whatsapp')->default(true));
        Schema::table('reservations', fn (Blueprint $t) => $t->timestamp('rappel_at')->nullable());
        Schema::create('attentes', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attentes');
        Schema::table('reservations', fn (Blueprint $t) => $t->dropColumn('rappel_at'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('whatsapp'));
        Schema::table('depots', fn (Blueprint $t) => $t->dropColumn('similarite_source'));
    }
};
