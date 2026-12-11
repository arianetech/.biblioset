<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'titre', 'auteur', 'filiere', 'annee', 'cote', 'quantite', 'disponibles', 'resume', 'actif', 'mots_cles', 'niveau_acces', 'fichier_path', 'auteur_id', 'encadreur_id'])]
class Document extends Model
{
    public const TYPES = [
        'livre' => 'Livre',
        'memoire' => 'Mémoire',
        'rapport' => 'Rapport',
        'revue' => 'Revue scientifique',
        'support_cours' => 'Support de cours',
        'these' => 'Thèse',
        'pv_notes' => 'PV de notes',
    ];

    public const NIVEAUX = [
        'public' => 'Public',
        'campus' => 'Campus',
        'restreint' => 'Restreint',
        'embargo' => 'Embargo',
    ];

    /** Un PV de notes n'est visible que par son étudiant et le personnel de la bibliothèque. */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->gereLesPv()
            ? $query
            : $query->where(fn (Builder $q) => $q->where('type', '!=', 'pv_notes')->orWhere('auteur_id', $user->id));
    }

    public function peutEtreConsultePar(User $user): bool
    {
        if ($this->type === 'pv_notes') {
            return $user->gereLesPv() || ($this->actif && $this->auteur_id === $user->id);
        }
        if ($user->estBibliothecaireOuAdmin()) {
            return true;
        }
        if (! $this->actif) {
            return false;
        }
        return in_array($this->niveau_acces, ['public', 'campus'], true)
            || $this->auteur_id === $user->id
            || $this->encadreur_id === $user->id;
    }

    public function encadreur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encadreur_id');
    }

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function emprunts(): HasMany
    {
        return $this->hasMany(Emprunt::class);
    }

    public function estDisponible(): bool
    {
        return $this->actif && $this->disponibles > 0;
    }

    public function typeLibelle(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
