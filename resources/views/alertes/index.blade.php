@extends('layouts.app')

@section('titre', 'Alertes — Bibliothèque ENSPD')

@section('contenu')
<h4 class="mb-3">Alertes</h4>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold"><i class="bi bi-hourglass-split"></i> Réservations expirant bientôt</div>
            <ul class="list-group list-group-flush">
                @forelse($reservationsExpirant as $r)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $r->user->name }} — {{ $r->document->titre }}</span>
                        <span class="text-muted small">{{ $r->expire_at->format('H:i') }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Aucune.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold"><i class="bi bi-file-earmark-person"></i> Justificatifs à renouveler (30 j)</div>
            <ul class="list-group list-group-flush">
                @forelse($justificatifsExpirant as $u)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $u->name }}</span>
                        <span class="text-muted small">{{ $u->justificatif_expire_at->format('d/m/Y') }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Aucun.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
