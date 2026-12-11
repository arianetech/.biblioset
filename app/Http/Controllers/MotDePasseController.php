<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class MotDePasseController extends Controller
{
    public function demande()
    {
        return view('auth.mot-de-passe', ['token' => null]);
    }

    public function formulaire(string $token)
    {
        return view('auth.mot-de-passe', ['token' => $token]);
    }

    public function envoyer(Request $request)
    {
        Password::sendResetLink($request->validate(['email' => ['required', 'email']]));

        // Même réponse que le compte existe ou non
        return back()->with('succes', 'Si ce compte existe, un lien vient d\'être envoyé.');
    }

    public function enregistrer(Request $request)
    {
        $donnees = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);
        $statut = Password::reset($donnees, fn ($user, $mdp) => $user->forceFill(['password' => $mdp, 'remember_token' => Str::random(60)])->save());

        return $statut === Password::PasswordReset
            ? redirect()->route('connexion')->with('succes', 'Mot de passe modifié.')
            : back()->withErrors(['email' => 'Lien invalide ou expiré.']);
    }
}
