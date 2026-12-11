<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['emprunt_id', 'user_id', 'montant', 'jours_retard', 'payee', 'payee_at', 'encaissee_par'])]
class Penalite extends Model
{
    protected function casts(): array
    {
        return [
            'payee' => 'boolean',
            'payee_at' => 'datetime',
        ];
    }

    public function emprunt(): BelongsTo
    {
        return $this->belongsTo(Emprunt::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function encaisseePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encaissee_par');
    }
}
