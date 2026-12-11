@extends('layouts.app')

@section('titre', 'Comptes à valider — Bibliothèque ENSPD')

@section('contenu')
<h4 class="mb-3">Comptes en attente de validation</h4>
<div class="card shadow-sm mb-4">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Nom</th><th>E-mail</th><th>Profil</th><th>Justificatif</th><th>Demande</th><th></th></tr></thead>
            <tbody>
            @forelse($comptes as $c)
                <tr>
                    <td>{{ $c->name }}</td>
                    <td>{{ $c->email }}</td>
                    <td>{{ ucfirst($c->role) }}@if($c->filiere)<br><small class="text-muted">{{ $c->filiere }}</small>@endif</td>
                    <td><a href="{{ route('justificatif', $c) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark"></i> Voir</a></td>
                    <td>{{ $c->created_at->format('d/m/Y') }}</td>
                    <td class="text-end text-nowrap">
                        <form method="post" action="{{ route('biblio.comptes.valider', $c) }}" class="d-inline">@csrf
                            <button class="btn btn-sm btn-success">Valider</button>
                        </form>
                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#rejet{{ $c->id }}">Rejeter</button>
                        <div class="collapse mt-1" id="rejet{{ $c->id }}">
                            <form method="post" action="{{ route('biblio.comptes.rejeter', $c) }}" class="d-flex gap-1">@csrf
                                <input name="motif_rejet" class="form-control form-control-sm" placeholder="Motif" required>
                                <button class="btn btn-sm btn-danger">OK</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted p-3">Aucun compte en attente.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $comptes->links() }}</div>
</div>

@if($rejetes->count())
    <h5>Rejetés récemment</h5>
    <div class="card shadow-sm">
        <ul class="list-group list-group-flush">
            @foreach($rejetes as $c)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $c->name }} — {{ $c->email }}</span>
                    <span class="text-muted small">{{ $c->motif_rejet }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
@endsection
