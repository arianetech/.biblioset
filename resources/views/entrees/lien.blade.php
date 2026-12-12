@extends('layouts.app')
@section('contenu')
<h4>Écran d'entrée (QR codes)</h4>
<p>Ce lien secret affiche les deux QR codes sur l'ordinateur de l'entrée, sans connexion. Il ne donne accès à rien d'autre.</p>
@if(session('lien'))
    <div class="alert alert-warning">Copiez ce lien maintenant, il ne sera plus affiché :<br><input class="form-control mt-2" readonly value="{{ session('lien') }}" onclick="this.select()"></div>
@endif
<div class="d-flex gap-2">
    <form method="post" action="{{ route('admin.affichage.creer') }}">@csrf<button class="btn btn-primary">{{ $actif ? 'Remplacer le lien' : 'Créer le lien' }}</button></form>
    @if($actif)<form method="post" action="{{ route('admin.affichage.revoquer') }}">@csrf<button class="btn btn-outline-danger">Révoquer</button></form>@endif
</div>
@endsection
