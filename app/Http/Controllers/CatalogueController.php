<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    public function index(Request $request)
    {
        $documents = Document::query()
            ->where('actif', true)
            ->visiblePar($request->user())
            ->when($request->filled('mot_cle'), fn ($q) => $q->where(fn ($w) => $w
                ->where('mots_cles', 'like', '%'.$request->input('mot_cle').'%')
                ->orWhere('resume', 'like', '%'.$request->input('mot_cle').'%')))
            ->when($request->filled('encadreur'), fn ($q) => $q->whereHas('encadreur', fn ($w) => $w->where('name', 'like', '%'.$request->input('encadreur').'%')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('filiere'), fn ($q) => $q->where('filiere', 'like', '%'.$request->input('filiere').'%'))
            ->when($request->filled('titre'), fn ($q) => $q->where('titre', 'like', '%'.$request->input('titre').'%'))
            ->when($request->filled('auteur'), fn ($q) => $q->where('auteur', 'like', '%'.$request->input('auteur').'%'))
            ->when($request->filled('annee'), fn ($q) => $q->where('annee', $request->input('annee')))
            ->when($request->filled('disponibilite'), function ($q) use ($request) {
                $request->input('disponibilite') === 'disponible'
                    ? $q->where('disponibles', '>', 0)
                    : $q->where('disponibles', 0);
            })
            ->orderBy('titre')
            ->paginate(12)
            ->withQueryString();

        $recherche = implode(' ', array_filter($request->only('titre', 'auteur', 'mot_cle', 'encadreur')));
        if ($recherche !== '' && $documents->total() === 0) {
            DB::table('recherches_vides')->insert(['texte' => mb_strtolower(mb_substr($recherche, 0, 255)), 'created_at' => now()]);
        }

        return view('catalogue.index', [
            'documents' => $documents,
            'types' => Document::TYPES,
            'filieres' => Document::where('actif', true)->whereNotNull('filiere')->distinct()->orderBy('filiere')->pluck('filiere'),
        ]);
    }

    public function suggerer(Request $request)
    {
        $texte = $request->validate(['texte' => ['required', 'string', 'max:255']])['texte'];
        DB::table('suggestions')->insert(['texte' => mb_strtolower(trim($texte)), 'created_at' => now()]);

        return back()->with('succes', 'Suggestion envoyée.');
    }

    public function fichier(Request $request, Document $document)
    {
        abort_unless($document->peutEtreConsultePar($request->user()), 403);
        abort_unless($document->fichier_path && Storage::exists($document->fichier_path), 404);

        if ($document->type === 'pv_notes' || in_array($document->niveau_acces, ['restreint', 'embargo'], true)) {
            Journal::enregistrer('consultation_restreinte', "Consultation du document #{$document->id} « {$document->titre} »");
        }

        return Storage::response($document->fichier_path, Str::slug($document->titre).'.pdf', [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function show(Document $document)
    {
        abort_unless($document->actif || request()->user()?->estBibliothecaireOuAdmin(), 404);
        abort_if($document->type === 'pv_notes' && ! $document->peutEtreConsultePar(request()->user()), 404);

        return view('catalogue.show', [
            'document' => $document,
            'maReservation' => request()->user()
                ? $document->reservations()->where('user_id', request()->user()->id)->where('statut', 'active')->first()
                : null,
        ]);
    }
}
