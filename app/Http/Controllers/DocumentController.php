<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $documents = Document::query()
            ->where('type', '!=', 'pv_notes')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('titre', 'like', '%'.$request->input('q').'%')
                ->orWhere('auteur', 'like', '%'.$request->input('q').'%')
                ->orWhere('cote', 'like', '%'.$request->input('q').'%')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('bibliothecaire.documents.index', compact('documents'));
    }

    public function create()
    {
        return view('bibliothecaire.documents.form', ['document' => new Document, 'types' => array_diff_key(Document::TYPES, ['pv_notes' => 1])]);
    }

    public function store(Request $request)
    {
        $donnees = $this->valider($request);
        $donnees['disponibles'] = $donnees['quantite'];
        $document = Document::create($this->completer($request, $donnees));

        Journal::enregistrer('document_ajoute', "Document « {$document->titre} » ({$document->cote}) ajouté");

        return redirect()->route('biblio.documents.index')->with('succes', 'Document ajouté.');
    }

    public function edit(Document $document)
    {
        abort_if($document->type === 'pv_notes', 403);
        return view('bibliothecaire.documents.form', ['document' => $document, 'types' => Document::TYPES]);
    }

    public function update(Request $request, Document $document)
    {
        abort_if($document->type === 'pv_notes', 403);
        $donnees = $this->valider($request, $document->id);
        $document->update($this->completer($request, $donnees));

        Journal::enregistrer('document_modifie', "Document « {$document->titre} » ({$document->cote}) modifié");

        return redirect()->route('biblio.documents.index')->with('succes', 'Document modifié.');
    }

    public function destroy(Document $document)
    {
        abort_if($document->type === 'pv_notes', 403);
        if ($document->emprunts()->whereNull('retourne_at')->exists()
            || $document->reservations()->where('statut', 'active')->exists()) {
            return back()->withErrors(['document' => 'Impossible : ce document a des emprunts ou réservations en cours. Désactivez-le à la place.']);
        }

        $document->update(['actif' => false]);
        Journal::enregistrer('document_retire', "Document « {$document->titre} » ({$document->cote}) retiré du catalogue");

        return back()->with('succes', 'Document retiré du catalogue.');
    }

    /** Remplace les champs du formulaire (fichier, e-mails) par les colonnes correspondantes. */
    private function completer(Request $request, array $donnees): array
    {
        foreach (['auteur', 'encadreur'] as $lien) {
            if (array_key_exists("{$lien}_email", $donnees)) {
                $donnees["{$lien}_id"] = User::where('email', $donnees["{$lien}_email"])->value('id');
            }
        }
        if ($request->hasFile('fichier')) {
            $donnees['fichier_path'] = $request->file('fichier')->store('documents');
        }
        unset($donnees['fichier'], $donnees['auteur_email'], $donnees['encadreur_email']);

        return $donnees;
    }

    private function valider(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(array_diff_key(Document::TYPES, ['pv_notes' => 1])))],
            'titre' => ['required', 'string', 'max:255'],
            'auteur' => ['nullable', 'string', 'max:255'],
            'filiere' => ['nullable', 'string', 'max:120'],
            'annee' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'cote' => ['required', 'string', 'max:60', Rule::unique('documents', 'cote')->ignore($id)],
            'quantite' => ['required', 'integer', 'min:0', 'max:500'],
            'disponibles' => ['nullable', 'integer', 'min:0', 'lte:quantite'],
            'resume' => ['nullable', 'string', 'max:2000'],
            'actif' => ['boolean'],
            'mots_cles' => ['nullable', 'string', 'max:255'],
            'niveau_acces' => ['sometimes', Rule::in(array_keys(Document::NIVEAUX))],
            'fichier' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'auteur_email' => ['nullable', 'required_if:type,pv_notes', 'email', 'exists:users,email'],
            'encadreur_email' => ['nullable', 'email', 'exists:users,email'],
        ]) + ['actif' => $request->boolean('actif', true)];
    }
}
