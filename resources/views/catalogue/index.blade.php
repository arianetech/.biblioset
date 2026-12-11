@extends('layouts.app')

@section('titre', 'Catalogue — Bibliothèque ENSPD')

@section('contenu')
<div class="d-flex align-items-center justify-content-between mb-3 fade-up">
    <h4 class="fw-bold mb-0"><i class="bi bi-grid me-1" style="color:var(--b-primary)"></i> Catalogue</h4>
    <span class="badge rounded-pill text-bg-light">{{ $documents->total() }} document(s)</span>
</div>

<form method="get" class="card filter-card mb-4 fade-up">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Type</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">Tous</option>
                @foreach($types as $val => $lib)
                    <option value="{{ $val }}" @selected(request('type') === $val)>{{ $lib }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Filière</label>
            <select name="filiere" class="form-select form-select-sm">
                <option value="">Toutes</option>
                @foreach($filieres as $f)
                    <option value="{{ $f }}" @selected(request('filiere') === $f)>{{ $f }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Titre</label>
            <input name="titre" class="form-control form-control-sm" value="{{ request('titre') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Mot-clé</label>
            <input name="mot_cle" class="form-control form-control-sm" value="{{ request('mot_cle') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Encadreur</label>
            <input name="encadreur" class="form-control form-control-sm" value="{{ request('encadreur') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Auteur</label>
            <input name="auteur" class="form-control form-control-sm" value="{{ request('auteur') }}">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-semibold">Année</label>
            <input name="annee" type="number" class="form-control form-control-sm" value="{{ request('annee') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Disponibilité</label>
            <select name="disponibilite" class="form-select form-select-sm">
                <option value="">Toutes</option>
                <option value="disponible" @selected(request('disponibilite') === 'disponible')>Disponible</option>
                <option value="indisponible" @selected(request('disponibilite') === 'indisponible')>Indisponible</option>
            </select>
        </div>
        <div class="col-md-1">
            <button class="btn btn-sm btn-primary w-100"><i class="bi bi-search"></i></button>
        </div>
    </div>
</form>

<div class="row g-3">
    @forelse($documents as $doc)
        <div class="col-md-4 col-lg-3 fade-up">
            <div class="card doc-card card-lift h-100">
                <div class="doc-cover doc-{{ $doc->type }}"></div>
                <div class="card-body pb-2">
                    <span class="badge text-bg-light doc-type">{{ $doc->typeLibelle() }}</span>
                    <h6 class="doc-title mt-2 mb-1">{{ $doc->titre }}</h6>
                    <div class="small text-muted">
                        {{ $doc->auteur ?: 'Auteur inconnu' }}@if($doc->annee) · {{ $doc->annee }}@endif<br>
                        <i class="bi bi-tag"></i> {{ $doc->cote }}@if($doc->filiere) · {{ $doc->filiere }}@endif
                    </div>
                </div>
                <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center pt-0">
                    @if($doc->estDisponible())
                        <span class="badge rounded-pill text-bg-success">{{ $doc->disponibles }} dispo</span>
                    @else
                        <span class="badge rounded-pill text-bg-danger">Indisponible</span>
                    @endif
                    <a href="{{ route('documents.show', $doc) }}" class="btn btn-sm btn-outline-primary">Détails</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info shadow-sm"><i class="bi bi-search me-1"></i> Aucun document ne correspond à votre recherche.</div></div>
    @endforelse
</div>

<div class="mt-4 d-flex justify-content-center">{{ $documents->links() }}</div>
<form method="post" action="{{ route('suggestions') }}" class="d-flex gap-2 mt-4">@csrf
    <input name="texte" class="form-control" maxlength="255" required placeholder="Suggérer une acquisition (titre, auteur)">
    <button class="btn btn-outline-primary">Envoyer</button>
</form>
@endsection
