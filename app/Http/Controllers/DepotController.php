<?php

namespace App\Http\Controllers;

use App\Models\Depot;
use App\Models\Document;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DepotController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('depots', [
            'depots' => Depot::with(['user', 'encadreur'])
                ->when(! $user->estBibliothecaireOuAdmin(), fn ($q) => $q->where(fn ($w) => $w
                    ->where('user_id', $user->id)->orWhere('encadreur_id', $user->id)))
                ->latest()->paginate(15),
            'enseignants' => User::where('role', 'enseignant')->where('statut', 'valide')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'etudiant', 403);
        $donnees = $request->validate([
            'type' => ['required', 'in:memoire,these'],
            'titre' => ['required', 'string', 'max:255'],
            'mots_cles' => ['nullable', 'string', 'max:255'],
            'resume' => ['required', 'string', 'max:2000'],
            'niveau_acces' => ['required', Rule::in(array_keys(Document::NIVEAUX))],
            'encadreur_id' => ['required', Rule::exists('users', 'id')->where('role', 'enseignant')->where('statut', 'valide')],
            'fichier' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'consentement' => ['accepted'],
        ]);
        unset($donnees['fichier'], $donnees['consentement']);

        $chemin = $request->file('fichier')->store('depots');
        [$taux, $source] = \App\Services\AntiPlagiat::analyser($chemin);

        Depot::create($donnees + [
            'similarite' => $taux,
            'similarite_source' => $source,
            'user_id' => $request->user()->id,
            'fichier_path' => $chemin,
            'consentement_at' => now(),
        ]);
        Journal::enregistrer('depot', "Dépôt de « {$donnees['titre']} »");

        return back()->with('succes', 'Dépôt envoyé à votre encadreur.');
    }

    public function fichier(Request $request, Depot $depot)
    {
        $user = $request->user();
        abort_unless(in_array($user->id, [$depot->user_id, $depot->encadreur_id], true) || $user->estBibliothecaireOuAdmin(), 403);
        Journal::enregistrer('consultation_depot', "Consultation du dépôt #{$depot->id}");

        return Storage::response($depot->fichier_path, "depot-{$depot->id}.pdf", ['Cache-Control' => 'private, no-store']);
    }

    public function decider(Request $request, Depot $depot)
    {
        abort_unless($depot->attend($request->user()), 403);
        $donnees = $request->validate([
            'decision' => ['required', 'in:valider,rejeter'],
            'motif_rejet' => ['nullable', 'required_if:decision,rejeter', 'string', 'max:255'],
            // Taux lu dans le rapport de l'outil anti-plagiat : obligatoire avant la première validation
            'similarite' => ['nullable', Rule::requiredIf($depot->similarite === null && $depot->statut === 'encadreur' && $request->input('decision') === 'valider'), 'integer', 'between:0,100'],
        ]);

        DB::transaction(function () use ($depot, $donnees) {
            $depot = Depot::lockForUpdate()->findOrFail($depot->id);
            abort_unless($depot->attend(request()->user()), 403);

            if ($donnees['decision'] === 'rejeter') {
                $depot->update(['statut' => 'rejete', 'motif_rejet' => $donnees['motif_rejet']]);
            } elseif ($depot->statut === 'encadreur') {
                $depot->update(['statut' => 'bibliothecaire', 'similarite' => $depot->similarite ?? $donnees['similarite']]);
            } else {
                Document::create($depot->only('type', 'titre', 'mots_cles', 'resume', 'niveau_acces', 'fichier_path', 'encadreur_id') + [
                    'auteur_id' => $depot->user_id,
                    'auteur' => $depot->user->name,
                    'filiere' => $depot->user->filiere,
                    'annee' => now()->year,
                    'cote' => sprintf('DEP-%05d', $depot->id),
                    'quantite' => 0,
                    'disponibles' => 0,
                ]);
                $depot->update(['statut' => 'publie']);
            }
            Journal::enregistrer('depot_'.$donnees['decision'], "Dépôt #{$depot->id} : {$depot->statut}");
        });

        return back()->with('succes', 'Décision enregistrée.');
    }
}
