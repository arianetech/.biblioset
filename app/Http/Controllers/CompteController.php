<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompteController extends Controller
{
    public function enAttente()
    {
        return view('bibliothecaire.comptes', [
            'comptes' => User::where('statut', 'en_attente')->latest()->paginate(20),
            'rejetes' => User::where('statut', 'rejete')->latest()->limit(10)->get(),
        ]);
    }

    public function valider(Request $request, User $user)
    {
        $user->update(['statut' => 'valide', 'motif_rejet' => null]);
        Journal::enregistrer('compte_valide', "Compte de {$user->name} ({$user->email}) validé");

        return back()->with('succes', "Compte de {$user->name} validé.");
    }

    public function rejeter(Request $request, User $user)
    {
        $donnees = $request->validate(['motif_rejet' => ['required', 'string', 'max:255']]);

        $user->update(['statut' => 'rejete', 'motif_rejet' => $donnees['motif_rejet']]);
        Journal::enregistrer('compte_rejete', "Compte de {$user->name} rejeté : {$donnees['motif_rejet']}");

        return back()->with('succes', "Compte de {$user->name} rejeté.");
    }

    public function justificatif(User $user)
    {
        $demandeur = request()->user();
        abort_unless($demandeur->id === $user->id || $demandeur->estBibliothecaireOuAdmin(), 403);
        abort_unless($user->justificatif_path, 404);

        return response()->file(storage_path('app/private/'.$user->justificatif_path));
    }

    public function index(Request $request)
    {
        $utilisateurs = User::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->input('q').'%')
                ->orWhere('email', 'like', '%'.$request->input('q').'%')))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->input('statut')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.utilisateurs', [
            'utilisateurs' => $utilisateurs,
            'roles' => User::ROLES,
        ]);
    }

    public function changerRole(Request $request, User $user)
    {
        $donnees = $request->validate(['role' => ['required', Rule::in(User::ROLES)]]);
        abort_if($user->id === $request->user()->id && $donnees['role'] !== 'admin', 422, 'Vous ne pouvez pas retirer votre propre rôle admin.');

        $ancien = $user->role;
        $user->update(['role' => $donnees['role']]);
        Journal::enregistrer('role_modifie', "Rôle de {$user->name} : {$ancien} → {$donnees['role']}");

        return back()->with('succes', "Rôle de {$user->name} mis à jour.");
    }

    public function renouvelerJustificatif(Request $request)
    {
        $request->validate(['justificatif' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096']]);

        $user = $request->user();
        $chemin = $request->file('justificatif')->store('justificatifs');

        $user->update([
            'justificatif_path' => $chemin,
            'justificatif_expire_at' => now()->addYear()->startOfMonth()->addMonths(9),
            'statut' => 'en_attente',
        ]);

        Journal::enregistrer('justificatif_renouvele', "Justificatif renouvelé pour {$user->email} — revalidation requise");

        return back()->with('succes', 'Justificatif renouvelé. Votre compte repasse en validation.');
    }
}
