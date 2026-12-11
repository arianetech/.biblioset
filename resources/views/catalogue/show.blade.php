@extends('layouts.app')

@section('titre', $document->titre.' — Bibliothèque ENSPD')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card fade-up overflow-hidden">
            <div class="doc-cover doc-{{ $document->type }}" style="height:14px"></div>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="badge text-bg-light">{{ $document->typeLibelle() }}</span>
                        <h4 class="fw-bold mt-2">{{ $document->titre }}</h4>
                    </div>
                    @if($document->estDisponible())
                        <span class="badge rounded-pill text-bg-success px-3 py-2">Disponible</span>
                    @else
                        <span class="badge rounded-pill text-bg-danger px-3 py-2">Indisponible</span>
                    @endif
                </div>
                <table class="table table-sm mt-3">
                    <tr><th style="width:35%">Auteur</th><td>{{ $document->auteur ?: '—' }}</td></tr>
                    <tr><th>Filière</th><td>{{ $document->filiere ?: '—' }}</td></tr>
                    <tr><th>Année</th><td>{{ $document->annee ?: '—' }}</td></tr>
                    <tr><th>Cote</th><td><code>{{ $document->cote }}</code></td></tr>
                    <tr><th>Exemplaires</th><td>{{ $document->disponibles }} disponible(s) sur {{ $document->quantite }}</td></tr>
                </table>
                @if($document->resume)<p class="text-muted">{{ $document->resume }}</p>@endif

                @auth
                    @if($document->fichier_path && $document->peutEtreConsultePar(auth()->user()))
                        <a href="{{ route('documents.fichier', $document) }}" class="btn btn-outline-primary mb-2" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i> Consulter le PDF</a>
                    @endif
                @endauth

                @auth
                    @if($document->peutEtreConsultePar(auth()->user()))
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <button type="button" class="btn btn-outline-primary" data-speak="play" data-url="{{ route('documents.texte', $document) }}" @if($document->fichier_path) data-pdf="{{ route('documents.fichier', $document, false) }}" @endif><i class="bi bi-volume-up"></i> Écouter</button>
                            <button type="button" class="btn btn-outline-secondary" data-speak="pause">Pause</button>
                            <button type="button" class="btn btn-outline-secondary" data-speak="stop">Arrêter</button>
                            @if($document->fichier_path && $document->type !== 'pv_notes' && $document->niveau_acces === 'public')
                                <a class="btn btn-outline-primary" href="{{ route('documents.fichier', [$document, 'telecharger' => 1]) }}"><i class="bi bi-download"></i> Télécharger</a>
                                <button type="button" class="btn btn-outline-secondary" data-offline="{{ route('documents.fichier', $document, false) }}">Télécharger pour lecture hors ligne</button>
                            @endif
                        </div>
                        <p id="audio-state" class="small" role="status"></p>
                    @endif
                @endauth

                @auth
                    @if($document->quantite && ! $document->disponibles)
                        <form method="post" action="{{ route('prevenir', $document) }}" class="mb-2">@csrf<button class="btn btn-outline-secondary">Me prévenir par WhatsApp</button></form>
                    @endif
                @endauth

                @guest
                    <a href="{{ route('connexion') }}" class="btn btn-primary">Connectez-vous pour réserver</a>
                @else
                    @if($maReservation)
                        <div class="alert alert-success mb-0"><i class="bi bi-check-circle me-1"></i> Réservé jusqu'au <strong>{{ $maReservation->expire_at->format('d/m/Y à H:i') }}</strong> — retirez-le au comptoir.</div>
                    @elseif($document->estDisponible() && $document->type !== 'pv_notes')
                        <form method="post" action="{{ route('reservations.reserver', $document) }}">@csrf
                            <button class="btn btn-primary"><i class="bi bi-bookmark-plus me-1"></i> Réserver (à retirer sous 24 h)</button>
                        </form>
                    @else
                        <div class="alert alert-secondary mb-0">{{ $document->quantite ? 'Document indisponible pour le moment.' : 'Version numérique uniquement.' }}</div>
                    @endif
                @endguest
            </div>
        </div>
        @if(auth()->user()?->estBibliothecaireOuAdmin())
            <form method="post" action="{{ route('biblio.consultations.store', $document) }}" class="d-flex gap-2 mt-3">@csrf
                <input type="email" name="email" class="form-control" required placeholder="E-mail de l'usager">
                <button class="btn btn-outline-primary text-nowrap">Consultation sur place</button>
            </form>
        @endif
        <a href="{{ route('catalogue') }}" class="btn btn-link mt-3"><i class="bi bi-arrow-left"></i> Retour au catalogue</a>
    </div>
</div>
@endsection
