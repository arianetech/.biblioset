@extends('layouts.app')

@section('titre', 'Journaux — Bibliothèque ENSPD')

@section('contenu')
<h4 class="mb-3">Journaux d'activité</h4>

<form method="get" class="mb-3 d-flex gap-2">
    <input name="action" class="form-control form-control-sm" placeholder="Filtrer par action…" value="{{ request('action') }}" style="max-width:300px">
    <button class="btn btn-sm btn-outline-primary">Filtrer</button>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Action</th><th>Détails</th><th>Par</th><th>IP</th></tr></thead>
            <tbody>
            @forelse($journaux as $j)
                <tr>
                    <td class="text-nowrap">{{ $j->created_at->format('d/m/Y H:i:s') }}</td>
                    <td><code>{{ $j->action }}</code></td>
                    <td class="small">{{ $j->details }}</td>
                    <td>{{ $j->user?->name ?? '—' }}</td>
                    <td class="text-muted small">{{ $j->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted p-3">Aucune entrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $journaux->links() }}</div>
</div>
@endsection
