<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Emprunt;
use App\Models\Journal;
use App\Models\Parametre;
use App\Models\Passage;
use App\Models\Penalite;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BibliothequeService
{
    public function dureeEmprunt(): int
    {
        return (int) Parametre::get('duree_emprunt_jours');
    }

    public function penaliteParJour(): int
    {
        return (int) Parametre::get('penalite_par_jour');
    }

    public function expirationReservation(): int
    {
        return (int) Parametre::get('expiration_reservation_heures');
    }

    public function limitePour(User $user): int
    {
        if ($user->estBibliothecaireOuAdmin()) {
            return 999;
        }

        return $user->role === 'enseignant'
            ? (int) Parametre::get('limite_enseignant')
            : (int) Parametre::get('limite_etudiant');
    }

    private function verifierEligibilite(User $user): void
    {
        throw_unless($user->estValide() || $user->estBibliothecaireOuAdmin(),
            ValidationException::withMessages(['compte' => "Ce compte n'est pas validé."]));

    }

    public function reserver(User $user, Document $document): Reservation
    {
        $this->verifierEligibilite($user);

        throw_if($document->type === 'pv_notes',
            ValidationException::withMessages(['document' => 'Un PV de notes ne se réserve pas.']));

        $actifs = $user->empruntsEnCours()->count()
            + $user->reservations()->where('statut', 'active')->count();

        throw_if($actifs >= $this->limitePour($user),
            ValidationException::withMessages(['document' => "Limite de {$this->limitePour($user)} documents atteinte."]));

        throw_if($user->reservations()->where('statut', 'active')->where('document_id', $document->id)->exists(),
            ValidationException::withMessages(['document' => 'Vous avez déjà une réservation active sur ce document.']));

        return DB::transaction(function () use ($user, $document) {
            $document = Document::lockForUpdate()->findOrFail($document->id);

            throw_unless($document->estDisponible(),
                ValidationException::withMessages(['document' => "Ce document n'est pas disponible."]));

            $document->decrement('disponibles');

            $reservation = Reservation::create([
                'user_id' => $user->id,
                'document_id' => $document->id,
                'statut' => 'active',
                'expire_at' => now()->addHours($this->expirationReservation()),
            ]);

            Journal::enregistrer('reservation', "Réservation #{$reservation->id} du document « {$document->titre} » par {$user->name}");

            return $reservation;
        });
    }

    public function annulerReservation(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            $reservation->update(['statut' => 'annulee']);
            $reservation->document->increment('disponibles');
            Journal::enregistrer('reservation_annulee', "Réservation #{$reservation->id} annulée");
        });
    }

    public function expirerReservations(): int
    {
        $expirees = Reservation::where('statut', 'active')->where('expire_at', '<=', now())->get();

        foreach ($expirees as $reservation) {
            DB::transaction(function () use ($reservation) {
                $reservation->update(['statut' => 'expiree']);
                $reservation->document->increment('disponibles');
                Journal::enregistrer('reservation_expiree', "Réservation #{$reservation->id} expirée (non retirée sous {$this->expirationReservation()} h)", $reservation->user_id);
            });
        }

        return $expirees->count();
    }

    public function emprunter(User $usager, Document $document, User $bibliothecaire, ?Reservation $reservation = null): Emprunt
    {
        $this->verifierEligibilite($usager);

        $actifs = $usager->empruntsEnCours()->count()
            + $usager->reservations()->where('statut', 'active')
                ->when($reservation, fn ($q) => $q->where('id', '!=', $reservation->id))
                ->count();
        throw_if($actifs >= $this->limitePour($usager),
            ValidationException::withMessages(['usager' => "Limite de {$this->limitePour($usager)} documents atteinte pour {$usager->name}."]));

        return DB::transaction(function () use ($usager, $document, $bibliothecaire, $reservation) {
            $document = Document::lockForUpdate()->findOrFail($document->id);

            if ($reservation) {
                throw_if($reservation->statut !== 'active',
                    ValidationException::withMessages(['reservation' => 'Cette réservation n\'est plus active.']));
                throw_if($reservation->user_id !== $usager->id || $reservation->document_id !== $document->id,
                    ValidationException::withMessages(['reservation' => 'Cette réservation ne correspond pas à cet usager ou à ce document.']));
                $reservation->update(['statut' => 'honoree', 'honoree_at' => now()]);
            } else {
                throw_unless($document->disponibles > 0 && $document->actif,
                    ValidationException::withMessages(['document' => "Ce document n'est pas disponible."]));
                $document->decrement('disponibles');
            }

            $emprunt = Emprunt::create([
                'user_id' => $usager->id,
                'document_id' => $document->id,
                'enregistre_par' => $bibliothecaire->id,
                'emprunte_at' => now(),
                'date_echeance' => now()->addDays($this->dureeEmprunt())->endOfDay(),
            ]);

            Journal::enregistrer('emprunt', "Emprunt #{$emprunt->id} : « {$document->titre} » par {$usager->name}");

            return $emprunt;
        });
    }

    public function retourner(Emprunt $emprunt, User $bibliothecaire): ?Penalite
    {
        return DB::transaction(function () use ($emprunt) {
            $emprunt->update(['retourne_at' => now()]);
            $emprunt->document->increment('disponibles');

            $penalite = null;
            $jours = $emprunt->joursRetard();
            if ($jours > 0) {
                $penalite = Penalite::create([
                    'emprunt_id' => $emprunt->id,
                    'user_id' => $emprunt->user_id,
                    'montant' => $jours * $this->penaliteParJour(),
                    'jours_retard' => $jours,
                ]);
            }

            Journal::enregistrer('retour', "Retour de l'emprunt #{$emprunt->id}".($penalite ? " — pénalité {$penalite->montant} FCFA ({$jours} j)" : ''));

            return $penalite;
        });
    }

    public function enregistrerPassage(User $user, ?User $operateur = null, ?string $note = null): Passage
    {
        $dernier = $user->passages()->whereDate('created_at', today())->latest('id')->first();
        $sens = ($dernier && $dernier->sens === 'entree') ? 'sortie' : 'entree';

        $passage = Passage::create([
            'user_id' => $user->id,
            'sens' => $sens,
            'enregistre_par' => $operateur?->id,
            'correction' => $operateur !== null,
            'note' => $note,
        ]);

        Journal::enregistrer(
            $operateur ? 'passage_manuel' : 'passage',
            ucfirst($sens)." de {$user->name}".($operateur ? " (enregistré par {$operateur->name})" : ''),
            $user->id
        );

        return $passage;
    }

    public function presents(): Collection
    {
        return Passage::whereDate('created_at', today())
            ->with('user')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($p) => $p->sortByDesc('id')->first())
            ->filter(fn ($p) => $p->sens === 'entree')
            ->values();
    }

    public function sortiesManquantes(): Collection
    {
        return $this->presents();
    }
}
