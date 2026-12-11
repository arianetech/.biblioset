<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('titre');
            $table->string('auteur')->nullable();
            $table->string('filiere')->nullable();
            $table->unsignedSmallInteger('annee')->nullable();
            $table->string('cote')->unique();
            $table->unsignedInteger('quantite')->default(1);
            $table->unsignedInteger('disponibles')->default(1);
            $table->text('resume')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
