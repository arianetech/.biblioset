@extends('layouts.app')
@section('titre', 'PV de notes — Bibliothèque ENSPD')
@section('contenu')
@if($gestion)
<form method="post" action="{{ route('pv.importer') }}" enctype="multipart/form-data" class="card card-body mb-3">@csrf
    <strong>Importer plusieurs PV</strong><span class="small text-muted">Nommez chaque PDF avec l'e-mail de l'étudiant (20 fichiers max).</span>
    <div class="d-flex gap-2 mt-2"><input type="number" name="annee" class="form-control w-auto" value="{{ date('Y') }}" aria-label="Année">
    <input type="file" name="fichiers[]" accept=".pdf" multiple required class="form-control" aria-label="Fichiers PV"><button class="btn btn-primary">Importer</button></div>
</form>
@endif
<h4>{{ $gestion ? 'PV de notes — scolarité' : 'Mes PV' }}</h4>
@if($gestion)
<form method="post" action="{{ route('pv.store') }}" enctype="multipart/form-data" class="card card-body mb-4">@csrf
    <div class="row g-2">
        <div class="col-md-6"><input type="email" name="email" list="etudiants" class="form-control" placeholder="E-mail de l'étudiant" aria-label="E-mail de l'étudiant" value="{{ old('email') }}" required>
            <datalist id="etudiants">@foreach($etudiants as $e)<option value="{{ $e->email }}">{{ $e->name }} — {{ $e->filiere }}</option>@endforeach</datalist></div>
        <div class="col-md-6"><input name="titre" class="form-control" placeholder="Intitulé (ex. PV semestre 1)" aria-label="Intitulé" value="{{ old('titre') }}" required></div>
        <div class="col-md-3"><input type="number" name="annee" class="form-control" aria-label="Année" value="{{ old('annee', now()->year) }}" required></div>
        <div class="col-md-9"><input type="file" name="fichier" accept=".pdf" class="form-control" aria-label="Fichier PDF" required></div>
    </div>
    <button class="btn btn-primary mt-3">Ajouter le PV</button>
</form>
@endif
<ul class="list-group">
@forelse($pvs as $pv)
    <li class="list-group-item d-flex flex-wrap justify-content-between gap-2">
        <span>{{ $pv->titre }} ({{ $pv->annee }})@if($gestion) — {{ $pv->auteur }}@endif</span>
        <span class="d-flex gap-2">
            <a href="{{ route('documents.fichier', $pv) }}" target="_blank" class="btn btn-sm btn-outline-primary">Ouvrir</a>
            @if($gestion)<form method="post" action="{{ route('pv.retirer', $pv) }}">@csrf<button class="btn btn-sm btn-outline-danger">Retirer</button></form>@endif
        </span>
    </li>
@empty
    <li class="list-group-item text-muted">Aucun PV.</li>
@endforelse
</ul>
{{ $pvs->links() }}
@endsection
