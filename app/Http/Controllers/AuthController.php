<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function formulaireInscription()
    {
        return view('auth.inscription');
    }

    public function inscrire(Request $request)
    {
        $donnees = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'matricule' => ['required', 'regex:/^[A-Za-z0-9\\-\\/]{3,30}$/', 'unique:users,matricule'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'in:etudiant,personnel,enseignant'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'filiere' => ['nullable', 'string', 'max:120'],
            'justificatif' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $chemin = $request->file('justificatif')->store('justificatifs');

        $user = User::create([
            'name' => $donnees['name'],
            'prenom' => $donnees['prenom'],
            'matricule' => strtoupper($donnees['matricule']),
            'email' => $donnees['email'],
            'password' => $donnees['password'],
            'role' => $donnees['role'],
            'telephone' => $donnees['telephone'] ?? null,
            'filiere' => $donnees['filiere'] ?? null,
            'justificatif_path' => $chemin,
            'justificatif_expire_at' => now()->addYear()->startOfMonth()->addMonths(9), // fin d'année académique
            'statut' => 'en_attente',
        ]);

        Journal::enregistrer('inscription', "Demande de compte {$user->role} pour {$user->email}", $user->id);

        return redirect()->route('connexion')
            ->with('succes', 'Inscription enregistrée. Votre compte sera actif après validation par le bibliothécaire.');
    }

    public function formulaireConnexion()
    {
        return view('auth.connexion');
    }

    public function connecter(Request $request)
    {
        $identifiants = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($identifiants, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Identifiants incorrects.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();

        if ($user->statut === 'en_attente') {
            Auth::logout();

            return back()->withErrors(['email' => 'Votre compte est en attente de validation par le bibliothécaire.']);
        }

        if ($user->statut === 'rejete') {
            Auth::logout();

            return back()->withErrors(['email' => 'Votre compte a été rejeté'.($user->motif_rejet ? ' : '.$user->motif_rejet : '.')]);
        }

        Journal::enregistrer('connexion', "Connexion de {$user->email}");

        return redirect()->intended(route('profil'));
    }

    public function deconnecter(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('accueil');
    }
}
