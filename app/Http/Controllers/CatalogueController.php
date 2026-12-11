<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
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

        $recherche = implode(' ', array_filter($request->only('titre', 'auteur')));
        if ($recherche !== '' && $documents->total() === 0) {
            DB::table('recherches_vides')->insert(['texte' => mb_strtolower(mb_substr($recherche, 0, 255)), 'created_at' => now()]);
        }

        return view('catalogue.index', [
            'documents' => $documents,
            'types' => \Illuminate\Support\Arr::except(Document::TYPES, 'pv_notes'),
            'filieres' => Document::where('actif', true)->whereNotNull('filiere')->distinct()->orderBy('filiere')->pluck('filiere'),
        ]);
    }

    public function suggerer(Request $request)
    {
        $texte = $request->validate(['texte' => ['required', 'string', 'max:255']])['texte'];
        DB::table('suggestions')->insert(['texte' => mb_strtolower(trim($texte)), 'created_at' => now()]);

        return back()->with('succes', 'Suggestion envoyée.');
    }

    /** Texte lu à voix haute : contenu du PDF si pdftotext est installé, sinon le résumé. */
    public function texte(Request $request, Document $document)
    {
        abort_unless($document->peutEtreConsultePar($request->user()), 403);
        if ($document->type === 'pv_notes' || in_array($document->niveau_acces, ['restreint', 'embargo'], true)) {
            Journal::enregistrer('ecoute_restreinte', "Écoute du document #{$document->id}");
        }

        $texte = '';
        if ($document->fichier_path && Storage::exists($document->fichier_path)) {
            try {
                $r = Process::timeout(30)->run(['pdftotext', '-enc', 'UTF-8', Storage::path($document->fichier_path), '-']);
                $texte = $r->successful() ? trim(mb_scrub($r->output())) : '';
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'text' => $texte ?: trim($document->titre.'. '.$document->resume),
            'partial' => $texte === '',
        ]);
    }

    public function fichier(Request $request, Document $document)
    {
        abort_unless($document->peutEtreConsultePar($request->user()), 403);
        abort_unless($document->fichier_path && Storage::exists($document->fichier_path), 404);

        if ($document->type === 'pv_notes' || in_array($document->niveau_acces, ['restreint', 'embargo'], true)) {
            Journal::enregistrer('consultation_restreinte', "Consultation du document #{$document->id} « {$document->titre} »");
        }

        if ($request->boolean('telecharger') && $document->niveau_acces === 'public' && $document->type !== 'pv_notes') {
            return Storage::download($document->fichier_path, Str::slug($document->titre).'.pdf');
        }

        return Storage::response($document->fichier_path, Str::slug($document->titre).'.pdf', [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function show(Document $document)
    {
        abort_unless($document->actif || request()->user()?->estBibliothecaireOuAdmin() || request()->user()?->gereLesPv(), 404);
        abort_if($document->type === 'pv_notes' && ! $document->peutEtreConsultePar(request()->user()), 404);

        return view('catalogue.show', [
            'document' => $document,
            'maReservation' => request()->user()
                ? $document->reservations()->where('user_id', request()->user()->id)->where('statut', 'active')->first()
                : null,
        ]);
    }
}
