@extends('layouts.app')
@section('contenu')
<meta http-equiv="refresh" content="30">
<h4>Entrées et sorties <span class="badge text-bg-primary">{{ $presents }} présent(s)</span></h4>
<div class="table-responsive"><table class="table table-sm align-middle">
    <thead><tr><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Téléphone</th><th>Filière</th><th>Entrée</th><th>Sortie</th></tr></thead>
    <tbody>
    @forelse($entrees as $e)
        <tr @class(['table-danger' => $e->anomalie])><td>{{ $e->user->matricule ?? '—' }}</td><td>{{ $e->user->name }}</td><td>{{ $e->user->prenom ?? '—' }}</td><td>{{ $e->user->telephone ?? '—' }}</td><td>{{ $e->user->filiere ?? '—' }}</td>
            <td>{{ $e->entree_at?->format('d/m/Y H:i') ?? '—' }}</td><td>{{ $e->sortie_at ? $e->sortie_at->format('d/m/Y H:i').($e->sortie_auto ? ' (auto)' : '') : ($e->anomalie ? '—' : 'Présent') }}
            @if($e->anomalie)<br><strong class="text-danger small">{{ $e->anomalie === 'sortie_manquante' ? 'Sortie non enregistrée' : 'Entrée non enregistrée' }}</strong>@endif</td></tr>
    @empty
        <tr><td colspan="7" class="text-muted">Aucune entrée enregistrée.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $entrees->links() }}
@endsection
