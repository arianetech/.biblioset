<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at');
        });
        foreach (['recherches_vides', 'suggestions'] as $nom) {
            Schema::create($nom, function (Blueprint $t) {
                $t->id();
                $t->string('texte');
                $t->timestamp('created_at');
            });
        }
    }

    public function down(): void
    {
        foreach (['consultations', 'recherches_vides', 'suggestions'] as $nom) {
            Schema::dropIfExists($nom);
        }
    }
};
