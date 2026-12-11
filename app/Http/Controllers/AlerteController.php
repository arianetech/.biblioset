<?php

namespace App\Http\Controllers;

use App\Models\Emprunt;
use App\Models\Penalite;
use App\Models\Reservation;
use App\Models\User;
use App\Services\BibliothequeService;

class AlerteController extends Controller
{
    public function __construct(private BibliothequeService $biblio) {}

    public function index()
    {
        return view('alertes.index', [
            'reservationsExpirant' => Reservation::with(['user', 'document'])
                ->where('statut', 'active')->where('expire_at', '<=', now()->addHours(4))
                ->orderBy('expire_at')->get(),
            'justificatifsExpirant' => User::where('statut', 'valide')
                ->whereNotNull('justificatif_expire_at')
                ->where('justificatif_expire_at', '<=', now()->addDays(30))
                ->orderBy('justificatif_expire_at')->get(),
        ]);
    }
}
