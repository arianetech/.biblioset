<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Reservation;
use App\Models\User;

class AccueilController extends Controller
{
    public function accueil()
    {
        return view('accueil', [
            'nbDocuments' => Document::where('actif', true)->count(),
        ]);
    }

    public function tableauDeBord()
    {
        $user = request()->user();

        $donnees = [
            'user' => $user,
            'reservations' => $user->reservations()->with('document')->where('statut', 'active')->latest()->get(),
        ];

        if ($user->estBibliothecaireOuAdmin()) {
            $donnees += [
                'comptesEnAttente' => User::where('statut', 'en_attente')->count(),
                'reservationsActives' => Reservation::where('statut', 'active')->count(),
            ];
        }

        if ($user->estAdmin()) {
            $donnees['nbUtilisateurs'] = User::count();
        }

        return view('tableau-de-bord', $donnees);
    }
}
