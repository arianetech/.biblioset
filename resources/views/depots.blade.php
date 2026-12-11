@extends('layouts.app')
@section('titre', 'Dépôts — Bibliothèque ENSPD')
@section('contenu')
@if(auth()->user()->role === 'etudiant')
<form method="post" action="{{ route('depots.store') }}" enctype="multipart/form-data" class="card card-body mb-4">@csrf
    <h5>Déposer un mémoire ou une thèse</h5>
    <div class="row g-2">
        <div class="col-md-3"><select name="type" class="form-select" aria-label="Type"><option value="memoire">Mémoire</option><option value="these">Thèse</option></select></div>
        <div class="col-md-9"><input name="titre" class="form-control" placeholder="Titre" aria-label="Titre" value="{{ old('titre') }}" required></div>
        <div class="col-12"><textarea name="resume" class="form-control" placeholder="Résumé" aria-label="Résumé" required>{{ old('resume') }}</textarea></div>
        <div class="col-md-4"><input name="mots_cles" class="form-control" placeholder="Mots-clés" aria-label="Mots-clés" value="{{ old('mots_cles') }}"></div>
        <div class="col-md-4"><select name="encadreur_id" class="form-select" aria-label="Encadreur" required><option value="">Encadreur…</option>
            @foreach($enseignants as $e)<option value="{{ $e->id }}" @selected(old('encadreur_id') == $e->id)>{{ $e->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><select name="niveau_acces" class="form-select" aria-label="Niveau de diffusion">
            @foreach(\App\Models\Document::NIVEAUX as $v => $l)<option value="{{ $v }}" @selected(old('niveau_acces', 'campus') === $v)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-12"><input type="file" name="fichier" accept=".pdf" class="form-control" aria-label="Fichier PDF" required></div>
        <label class="col-12"><input type="checkbox" name="consentement" value="1" required> J'autorise la diffusion de ce document au niveau choisi.</label>
    </div>
    <button class="btn btn-primary mt-3">Envoyer à l'encadreur</button>
</form>
@endif
<h4>Dépôts</h4>
@forelse($depots as $d)
<div class="card card-body mb-3">
    <div class="d-flex justify-content-between"><strong>{{ $d->titre }}</strong><span class="badge text-bg-primary">{{ \App\Models\Depot::STATUTS[$d->statut] }}</span></div>
    <div class="small text-muted">{{ $d->user->name }} · encadreur : {{ $d->encadreur->name }} · diffusion : {{ $d->niveau_acces }}@if($d->similarite !== null) · similarité : {{ $d->similarite }} %{{ $d->similarite_source ? ' (proche de « '.$d->similarite_source.' »)' : '' }}@endif</div>
    @if($d->motif_rejet)<div class="text-danger small">Motif : {{ $d->motif_rejet }}</div>@endif
    <a href="{{ route('depots.fichier', $d) }}" target="_blank">Lire le PDF</a>
    @if($d->attend(auth()->user()))
    <form method="post" action="{{ route('depots.decider', $d) }}" class="d-flex flex-wrap gap-2 mt-2">@csrf
        @if($d->statut === 'encadreur' && $d->similarite === null)<input type="number" name="similarite" min="0" max="100" class="form-control w-auto" placeholder="Similarité %" aria-label="Taux de similarité">@endif
        <button name="decision" value="valider" class="btn btn-success">{{ $d->statut === 'encadreur' ? 'Valider' : 'Publier' }}</button>
        <input name="motif_rejet" class="form-control w-auto" placeholder="Motif du rejet" aria-label="Motif du rejet">
        <button name="decision" value="rejeter" class="btn btn-outline-danger">Rejeter</button>
    </form>
    @endif
</div>
@empty
<p class="text-muted">Aucun dépôt.</p>
@endforelse
{{ $depots->links() }}
@endsection
