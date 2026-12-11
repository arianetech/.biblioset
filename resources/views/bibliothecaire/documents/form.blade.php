@extends('layouts.app')

@section('titre', ($document->exists ? 'Modifier' : 'Ajouter').' un document — Bibliothèque ENSPD')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">{{ $document->exists ? 'Modifier' : 'Ajouter' }} un document</h4>
                <form method="post" enctype="multipart/form-data" action="{{ $document->exists ? route('biblio.documents.update', $document) : route('biblio.documents.store') }}">
                    @csrf
                    @if($document->exists) @method('PUT') @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select" required>
                                @foreach($types as $val => $lib)
                                    <option value="{{ $val }}" @selected(old('type', $document->type) === $val)>{{ $lib }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cote (référence unique)</label>
                            <input name="cote" class="form-control" value="{{ old('cote', $document->cote) }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Titre</label>
                            <input name="titre" class="form-control" value="{{ old('titre', $document->titre) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Auteur</label>
                            <input name="auteur" class="form-control" value="{{ old('auteur', $document->auteur) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Filière</label>
                            <input name="filiere" class="form-control" value="{{ old('filiere', $document->filiere) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Année</label>
                            <input name="annee" type="number" class="form-control" value="{{ old('annee', $document->annee) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Quantité totale</label>
                            <input name="quantite" type="number" min="0" class="form-control" value="{{ old('quantite', $document->quantite ?? 1) }}" required>
                        </div>
                        @if($document->exists)
                            <div class="col-md-4">
                                <label class="form-label">Disponibles</label>
                                <input name="disponibles" type="number" min="0" class="form-control" value="{{ old('disponibles', $document->disponibles) }}">
                            </div>
                        @endif
                        <div class="col-md-6">
                            <label class="form-label">Mots-clés</label>
                            <input type="text" name="mots_cles" class="form-control" value="{{ old('mots_cles', $document->mots_cles) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Niveau de diffusion</label>
                            <select name="niveau_acces" class="form-select">
                                @foreach(\App\Models\Document::NIVEAUX as $val => $lib)
                                    <option value="{{ $val }}" @selected(old('niveau_acces', $document->niveau_acces ?? 'campus') === $val)>{{ $lib }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">E-mail du compte auteur (obligatoire pour un PV : l'étudiant concerné)</label>
                            <input type="email" name="auteur_email" class="form-control" value="{{ old('auteur_email', \App\Models\User::find($document->auteur_id)?->email) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">E-mail du compte encadreur</label>
                            <input type="email" name="encadreur_email" class="form-control" value="{{ old('encadreur_email', $document->encadreur?->email) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Fichier PDF (20 Mo max){{ $document->fichier_path ? ' — un fichier est déjà joint' : '' }}</label>
                            <input type="file" name="fichier" accept=".pdf" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Résumé</label>
                            <textarea name="resume" class="form-control" rows="3">{{ old('resume', $document->resume) }}</textarea>
                        </div>
                        @if($document->exists)
                            <div class="col-12 form-check ms-2">
                                <input type="checkbox" name="actif" value="1" class="form-check-input" id="actif" @checked(old('actif', $document->actif))>
                                <label class="form-check-label" for="actif">Visible dans le catalogue</label>
                            </div>
                        @endif
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary">Enregistrer</button>
                        <a href="{{ route('biblio.documents.index') }}" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
