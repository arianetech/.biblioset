<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Depot extends Model
{
    public const STATUTS = ['encadreur' => "Chez l'encadreur", 'bibliothecaire' => 'Chez le bibliothécaire', 'publie' => 'Publié', 'rejete' => 'Rejeté'];

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function encadreur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encadreur_id');
    }

    /** Vrai si cet utilisateur doit agir sur le dépôt à son étape actuelle. */
    public function attend(User $user): bool
    {
        return ($this->statut === 'encadreur' && $this->encadreur_id === $user->id)
            || ($this->statut === 'bibliothecaire' && $user->estBibliothecaireOuAdmin());
    }
}
