@extends('layouts.app')
@section('contenu')
<div class="d-flex justify-content-between mb-3"><h4>Tableaux de bord</h4>
<a href="{{ route('admin.statistiques.export') }}" class="btn btn-sm btn-outline-primary">Exporter CSV</a></div>
<div class="row g-4">
@foreach($tableaux as $titre => $lignes)
    <div class="col-lg-6"><div class="card"><div class="card-header">{{ $titre }}</div><ul class="list-group list-group-flush">
        @forelse($lignes as $l)
            <li class="list-group-item d-flex justify-content-between"><span>{{ $l->libelle }}</span><span class="badge text-bg-primary">{{ $l->total }}</span></li>
        @empty
            <li class="list-group-item text-muted">Aucune donnée.</li>
        @endforelse
    </ul></div></div>
@endforeach
</div>
@endsection
