<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Parametre;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ParametreController extends Controller
{
    public function index()
    {
        return view('admin.parametres', [
            'parametres' => [
                'expiration_reservation_heures' => "Expiration d'une réservation (heures)",
                'limite_etudiant' => 'Limite étudiant / personnel (documents)',
                'limite_enseignant' => 'Limite enseignant (documents)',
            ],
            'valeurs' => collect(array_keys(Parametre::DEFAUTS))
                ->mapWithKeys(fn ($cle) => [$cle => Parametre::get($cle)]),
        ]);
    }

    public function update(Request $request)
    {
        $donnees = $request->validate([
            'expiration_reservation_heures' => ['required', 'integer', 'min:1', 'max:168'],
            'limite_etudiant' => ['required', 'integer', 'min:1', 'max:20'],
            'limite_enseignant' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        foreach ($donnees as $cle => $valeur) {
            Parametre::set($cle, (string) $valeur);
        }

        Journal::enregistrer('parametres_modifies', 'Paramètres mis à jour');

        return back()->with('succes', 'Paramètres enregistrés.');
    }

}
