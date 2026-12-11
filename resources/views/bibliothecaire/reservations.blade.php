@extends('layouts.app')

@section('titre', 'Réservations — Bibliothèque ENSPD')

@section('contenu')
<h4 class="mb-3">Réservations actives</h4>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Usager</th><th>Document</th><th>Réservé le</th><th>Expire le</th><th></th></tr></thead>
            <tbody>
            @forelse($reservations as $r)
                <tr class="{{ $r->expire_at->isPast() ? 'table-warning' : '' }}">
                    <td>{{ $r->user->name }} <span class="badge bg-secondary">{{ $r->user->role }}</span></td>
                    <td>{{ $r->document->titre }} <span class="text-muted small">({{ $r->document->cote }})</span></td>
                    <td>{{ $r->created_at->format('d/m H:i') }}</td>
                    <td>{{ $r->expire_at->format('d/m H:i') }}</td>
                    <td class="text-end">
                        <form method="post" action="{{ route('biblio.reservations.retirer', $r) }}" class="d-inline">@csrf
                            <button class="btn btn-sm btn-primary">Consultation sur place</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted p-3">Aucune réservation active.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $reservations->links() }}</div>
</div>
@endsection
