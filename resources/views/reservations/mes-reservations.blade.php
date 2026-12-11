@extends('layouts.app')

@section('titre', 'Mes réservations — Bibliothèque ENSPD')

@section('contenu')
<h4 class="mb-3">Mes réservations</h4>
<div class="card shadow-sm">
    <table class="table table-hover mb-0">
        <thead><tr><th>Document</th><th>Réservé le</th><th>Expire le</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        @forelse($reservations as $r)
            <tr>
                <td><a href="{{ route('documents.show', $r->document) }}">{{ $r->document->titre }}</a></td>
                <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $r->expire_at->format('d/m/Y H:i') }}</td>
                <td>
                    @php $couleurs = ['active' => 'success', 'expiree' => 'danger', 'honoree' => 'primary', 'annulee' => 'secondary']; @endphp
                    <span class="badge bg-{{ $couleurs[$r->statut] ?? 'secondary' }}">{{ str_replace(['expiree','honoree','annulee'], ['expirée','honorée','annulée'], $r->statut) }}</span>
                </td>
                <td class="text-end">
                    @if($r->statut === 'active')
                        <form method="post" action="{{ route('reservations.annuler', $r) }}" onsubmit="return confirm('Annuler cette réservation ?')">@csrf
                            <button class="btn btn-sm btn-outline-danger">Annuler</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted p-3">Aucune réservation.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="card-footer">{{ $reservations->links() }}</div>
</div>
@endsection
