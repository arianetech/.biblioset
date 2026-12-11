<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PvController extends Controller
{
    public function mes(Request $request)
    {
        return view('pv', [
            'gestion' => false,
            'pvs' => Document::where('type', 'pv_notes')->where('actif', true)->where('auteur_id', $request->user()->id)->latest()->paginate(15),
        ]);
    }

    public function index()
    {
        return view('pv', [
            'gestion' => true,
            'pvs' => Document::where('type', 'pv_notes')->where('actif', true)->latest()->paginate(15),
            'etudiants' => User::where('role', 'etudiant')->where('statut', 'valide')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $donnees = $request->validate([
            'email' => ['required', 'exists:users,email,role,etudiant'],
            'titre' => ['required', 'string', 'max:255'],
            'annee' => ['required', 'integer', 'between:2000,2100'],
            'fichier' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);
        $etudiant = User::where('email', $donnees['email'])->firstOrFail();

        $pv = Document::create([
            'type' => 'pv_notes',
            'titre' => $donnees['titre'],
            'annee' => $donnees['annee'],
            'auteur' => $etudiant->name,
            'auteur_id' => $etudiant->id,
            'filiere' => $etudiant->filiere,
            'cote' => 'PV-'.Str::ulid(),
            'niveau_acces' => 'restreint',
            'fichier_path' => $request->file('fichier')->store('documents'),
            'quantite' => 0,
            'disponibles' => 0,
        ]);
        Journal::enregistrer('pv_ajoute', "PV #{$pv->id} ajouté pour {$etudiant->email}");

        return back()->with('succes', "PV transmis à {$etudiant->name}.");
    }

    /** Import groupé : chaque PDF porte l'e-mail de son étudiant, ex. alice@enspd.cm.pdf */
    public function importer(Request $request)
    {
        $d = $request->validate([
            'annee' => ['required', 'integer', 'between:2000,2100'],
            'fichiers' => ['required', 'array', 'max:20'],
            'fichiers.*' => ['file', 'mimes:pdf', 'max:20480'],
        ]);
        $lots = [];
        $inconnus = [];
        foreach ($d['fichiers'] as $f) {
            $email = mb_strtolower(pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME));
            $u = User::where('email', $email)->where('role', 'etudiant')->where('statut', 'valide')->first();
            $u ? $lots[] = [$u, $f] : $inconnus[] = $f->getClientOriginalName();
        }
        // Rien n'est importé si un seul fichier ne correspond à personne
        if ($inconnus) {
            return back()->withErrors(['fichiers' => 'Aucun étudiant pour : '.implode(', ', $inconnus)]);
        }
        foreach ($lots as [$u, $f]) {
            $pv = Document::create(['type' => 'pv_notes', 'titre' => "PV de notes {$d['annee']}", 'annee' => $d['annee'], 'auteur' => $u->name, 'auteur_id' => $u->id, 'filiere' => $u->filiere,
                'cote' => 'PV-'.Str::ulid(), 'niveau_acces' => 'restreint', 'fichier_path' => $f->store('documents'), 'quantite' => 0, 'disponibles' => 0]);
            Journal::enregistrer('pv_ajoute', "PV #{$pv->id} importé pour {$u->email}");
        }

        return back()->with('succes', count($lots).' PV importés.');
    }

    public function retirer(Document $document)
    {
        abort_unless($document->type === 'pv_notes', 404);
        $document->update(['actif' => false]);
        Journal::enregistrer('pv_retire', "PV #{$document->id} retiré");

        return back()->with('succes', 'PV retiré.');
    }
}
