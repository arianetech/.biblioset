<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'document_id', 'enregistre_par', 'emprunte_at', 'date_echeance', 'retourne_at', 'rappel_envoye'])]
class Emprunt extends Model
{
    protected function casts(): array
    {
        return [
            'emprunte_at' => 'datetime',
            'date_echeance' => 'datetime',
            'retourne_at' => 'datetime',
            'rappel_envoye' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function enregistrePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enregistre_par');
    }

    public function penalites(): HasMany
    {
        return $this->hasMany(Penalite::class);
    }

    public function enCours(): bool
    {
        return $this->retourne_at === null;
    }

    public function enRetard(): bool
    {
        return $this->enCours() && $this->date_echeance->isPast();
    }

    public function joursRetard(): int
    {
        $fin = ($this->retourne_at ?? now())->copy()->startOfDay();
        $echeance = $this->date_echeance->copy()->startOfDay();

        return $fin->greaterThan($echeance) ? (int) $echeance->diffInDays($fin) : 0;
    }
}
