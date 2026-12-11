@extends('layouts.app')

@section('titre', 'Accueil — Bibliothèque ENSPD')

@section('contenu')
<div class="hero mb-4 fade-up">
    <span class="badge badge-pill rounded-pill px-3 py-2 mb-3"><i class="bi bi-geo-alt me-1"></i> ENSPD — Douala</span>
    <h1 class="hero-title display-5">La bibliothèque,<br>à portée de main.</h1>
    <p class="lead opacity-75 mb-4" style="max-width:34rem">
        Consultez le catalogue, et réservez vos documents pour les consulter sur place.
    </p>
    <div class="d-flex gap-2 flex-wrap">
        @guest
            <a class="btn btn-light-hero px-4" href="{{ route('inscription') }}"><i class="bi bi-person-plus me-1"></i> Créer un compte</a>
            <a class="btn btn-glass px-4" href="{{ route('connexion') }}">Se connecter</a>
        @else
            <a class="btn btn-light-hero px-4" href="{{ route('catalogue') }}"><i class="bi bi-search me-1"></i> Consulter le catalogue</a>
        @endguest
    </div>
</div>

<p>{{ $nbDocuments }} documents au catalogue.</p>
@endsection
