<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Reservation;
use App\Services\BibliothequeService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function __construct(private BibliothequeService $biblio) {}

    public function mesReservations()
    {
        return view('reservations.mes-reservations', [
            'reservations' => request()->user()->reservations()->with('document')->latest()->paginate(15),
        ]);
    }

    public function reserver(Request $request, Document $document)
    {
        try {
            $reservation = $this->biblio->reserver($request->user(), $document);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('reservations.mes')
            ->with('succes', "Document réservé jusqu'au ".$reservation->expire_at->format('d/m/Y à H:i').'. Présentez-vous au comptoir pour le retirer.');
    }

    public function annuler(Request $request, Reservation $reservation)
    {
        abort_unless($reservation->user_id === $request->user()->id, 403);
        abort_if($reservation->statut !== 'active', 422);

        $this->biblio->annulerReservation($reservation);

        return back()->with('succes', 'Réservation annulée.');
    }

    public function consulter(Reservation $reservation)
    {
        abort_if($reservation->statut !== 'active', 422);
        $this->noter($reservation->user_id, $reservation->document_id);
        $reservation->update(['statut' => 'honoree', 'honoree_at' => now()]);
        $reservation->document->increment('disponibles');

        return back()->with('succes', 'Consultation sur place enregistrée.');
    }

    public function surPlace(Request $request, Document $document)
    {
        abort_if($document->type === 'pv_notes', 403);
        $email = $request->validate(['email' => ['required', 'exists:users,email']])['email'];
        $this->noter(\App\Models\User::where('email', $email)->value('id'), $document->id);

        return back()->with('succes', 'Consultation sur place enregistrée.');
    }

    private function noter(int $usager, int $document): void
    {
        \Illuminate\Support\Facades\DB::table('consultations')->insert(['user_id' => $usager, 'document_id' => $document, 'created_at' => now()]);
    }

    public function index()
    {
        return view('bibliothecaire.reservations', [
            'reservations' => Reservation::with(['user', 'document'])
                ->where('statut', 'active')
                ->orderBy('expire_at')
                ->paginate(20),
        ]);
    }
}
