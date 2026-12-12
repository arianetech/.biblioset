<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'statut', 'telephone', 'filiere', 'matricule', 'prenom', 'justificatif_path', 'justificatif_expire_at', 'motif_rejet'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['etudiant', 'personnel', 'enseignant', 'bibliothecaire', 'scolarite', 'admin'];

    public const ROLES_EMPRUNTEURS = ['etudiant', 'personnel', 'enseignant'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'justificatif_expire_at' => 'date',
        ];
    }

    public function passages(): HasMany
    {
        return $this->hasMany(Passage::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function emprunts(): HasMany
    {
        return $this->hasMany(Emprunt::class);
    }

    public function penalites(): HasMany
    {
        return $this->hasMany(Penalite::class);
    }

    public function webauthnCredentials(): HasMany
    {
        return $this->hasMany(WebauthnCredential::class);
    }

    public function estValide(): bool
    {
        return $this->statut === 'valide';
    }

    public function estBibliothecaireOuAdmin(): bool
    {
        return in_array($this->role, ['bibliothecaire', 'admin'], true);
    }

    public function gereLesPv(): bool
    {
        return in_array($this->role, ['scolarite', 'admin'], true);
    }

    public function estAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function limiteEmprunts(): ?int
    {
        if ($this->estBibliothecaireOuAdmin()) {
            return null;
        }

        return (int) ($this->role === 'enseignant'
            ? Parametre::get('limite_enseignant')
            : Parametre::get('limite_etudiant'));
    }

    public function empruntsEnCours()
    {
        return $this->emprunts()->whereNull('retourne_at');
    }

    public function aBlocage(): bool
    {
        $retard = $this->empruntsEnCours()->where('date_echeance', '<', now())->exists();
        $penaliteImpayee = $this->penalites()->where('payee', false)->exists();

        return $retard || $penaliteImpayee;
    }
}
