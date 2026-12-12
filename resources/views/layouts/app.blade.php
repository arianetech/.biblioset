<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'Bibliothèque ENSPD')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/biblio.css') }}" rel="stylesheet">
    @stack('styles')
    <link rel="manifest" href="/manifest.webmanifest">
    <style>html{font-size:calc(100% * var(--fs-scale, 1))}
    html[data-bs-theme=dark] body{background:#0f1117}
    html[data-bs-theme=dark] .card,html[data-bs-theme=dark] .card-header,html[data-bs-theme=dark] .list-group-item,html[data-bs-theme=dark] .dropdown-menu{background:#1a1d27;color:var(--bs-body-color)}</style>
    <script>try{if(localStorage.getItem('enspd_theme')==='dark')document.documentElement.setAttribute('data-bs-theme','dark')}catch(e){}</script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-enspd sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('accueil') }}"><i class="bi bi-book-half me-1"></i> Bibliothèque ENSPD</a>
        <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('catalogue') }}"><i class="bi bi-grid"></i> Catalogue</a></li>
                    @if(auth()->user()->estAdmin())<li class="nav-item"><a class="nav-link" href="{{ route('admin.entrees') }}"><i class="bi bi-door-open"></i> Entrées</a></li><li class="nav-item"><a class="nav-link" href="{{ route('admin.affichage') }}"><i class="bi bi-qr-code"></i> Écran QR</a></li>@endif
                    @if(auth()->user()->estAdmin())<li class="nav-item"><a class="nav-link" href="{{ route('admin.statistiques') }}"><i class="bi bi-speedometer2"></i> Tableau de bord</a></li>@endif
                    <li class="nav-item"><a class="nav-link" href="{{ route('depots') }}"><i class="bi bi-upload"></i> Dépôts</a></li>
                    @if(auth()->user()->role === 'etudiant')<li class="nav-item"><a class="nav-link" href="{{ route('pv.mes') }}"><i class="bi bi-file-earmark-text"></i> Mes PV</a></li>@endif
                    @if(auth()->user()->gereLesPv())<li class="nav-item"><a class="nav-link" href="{{ route('pv.index') }}"><i class="bi bi-mortarboard"></i> Scolarité</a></li>@endif
                    <li class="nav-item"><a class="nav-link" href="{{ route('reservations.mes') }}"><i class="bi bi-bookmark"></i> Réservations</a></li>
                    @if(auth()->user()->estBibliothecaireOuAdmin())
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#"><i class="bi bi-briefcase"></i> Bibliothécaire</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('biblio.documents.index') }}"><i class="bi bi-collection me-2"></i>Documents</a></li>
                                <li><a class="dropdown-item" href="{{ route('biblio.reservations.index') }}"><i class="bi bi-bookmark-check me-2"></i>Réservations</a></li>
                                <li><a class="dropdown-item" href="{{ route('biblio.comptes') }}"><i class="bi bi-person-check me-2"></i>Comptes à valider</a></li>
                                <li><a class="dropdown-item" href="{{ route('biblio.alertes') }}"><i class="bi bi-bell me-2"></i>Alertes</a></li>
                                <li><hr class="dropdown-divider"></li>
                            </ul>
                        </li>
                    @endif
                    @if(auth()->user()->estAdmin())
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#"><i class="bi bi-gear"></i> Admin</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('admin.utilisateurs') }}"><i class="bi bi-people me-2"></i>Utilisateurs</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.parametres') }}"><i class="bi bi-sliders me-2"></i>Paramètres</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.journaux') }}"><i class="bi bi-journal-text me-2"></i>Journaux</a></li>
                            </ul>
                        </li>
                    @endif
                @endauth
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                @guest
                    <li class="nav-item"><a class="nav-link" href="{{ route('connexion') }}">Connexion</a></li>
                    <li class="nav-item"><a class="btn btn-light-hero btn-sm ms-lg-2 px-3" href="{{ route('inscription') }}">Inscription</a></li>
                @else
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('profil') }}" title="Mon profil">
                            <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                            <span class="badge rounded-pill text-bg-light ms-1">{{ str_replace('_', ' ', auth()->user()->role) }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <form method="post" action="{{ route('deconnexion') }}">@csrf
                            <button class="btn btn-glass btn-sm ms-lg-2"><i class="bi bi-box-arrow-right"></i></button>
                        </form>
                    </li>
                @endguest
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="d-flex justify-content-end gap-1 mb-2" role="group" aria-label="Accessibilité">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-a11y="smaller" aria-label="Réduire le texte">A−</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-a11y="bigger" aria-label="Agrandir le texte">A+</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-theme-toggle aria-label="Passer en mode sombre"><i class="bi bi-moon-stars"></i></button>
    </div>
    @if(session('alerte'))<div class="alert alert-warning" role="alert">{{ session('alerte') }}</div>@endif
    @if(session('info'))<div class="alert alert-info" role="status">{{ session('info') }}</div>@endif
    @if(session('succes'))
        <div class="alert alert-success alert-dismissible shadow-sm fade-up"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible shadow-sm fade-up"><i class="bi bi-info-circle me-1"></i> {{ session('info') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible shadow-sm fade-up">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @yield('contenu')
</main>

<footer class="container text-center pb-4 pt-2">
    <span class="small"><i class="bi bi-book-half"></i> Bibliothèque de l'ENSPD de Douala — consultations et réservations</span>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/biblio.js') }}"></script>
@stack('scripts')
</body>
</html>
