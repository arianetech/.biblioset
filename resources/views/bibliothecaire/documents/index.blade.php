@extends('layouts.app')

@section('titre', 'Documents — Bibliothèque ENSPD')

@section('contenu')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Documents</h4>
    <a href="{{ route('biblio.documents.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Ajouter</a>
</div>

<form method="get" class="mb-3 d-flex gap-2">
    <input name="q" class="form-control form-control-sm" placeholder="Titre, auteur ou cote…" value="{{ request('q') }}" style="max-width:300px">
    <button class="btn btn-sm btn-outline-primary">Chercher</button>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr><th>Cote</th><th>Titre</th><th>Type</th><th>Auteur</th><th>Dispo</th><th>Actif</th><th></th></tr></thead>
            <tbody>
            @forelse($documents as $d)
                <tr>
                    <td class="text-nowrap">{{ $d->cote }}</td>
                    <td>{{ $d->titre }}</td>
                    <td>{{ $d->typeLibelle() }}</td>
                    <td>{{ $d->auteur }}</td>
                    <td>{{ $d->disponibles }}/{{ $d->quantite }}</td>
                    <td>{!! $d->actif ? '<span class="badge bg-success">Oui</span>' : '<span class="badge bg-secondary">Non</span>' !!}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('biblio.documents.edit', $d) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                        @if($d->actif)
                            <form method="post" action="{{ route('biblio.documents.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Retirer ce document du catalogue ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Retirer</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted p-3">Aucun document.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $documents->links() }}</div>
</div>
@endsection
