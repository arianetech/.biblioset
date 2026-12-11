@extends('layouts.app')

@section('titre', 'Utilisateurs — Bibliothèque ENSPD')

@section('contenu')
<h4 class="mb-3">Utilisateurs</h4>

<form method="get" class="card shadow-sm mb-3">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-4"><input name="q" class="form-control form-control-sm" placeholder="Nom ou e-mail…" value="{{ request('q') }}"></div>
        <div class="col-md-3">
            <select name="role" class="form-select form-select-sm">
                <option value="">Tous les rôles</option>
                @foreach($roles as $r)<option value="{{ $r }}" @selected(request('role') === $r)>{{ ucfirst($r) }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="statut" class="form-select form-select-sm">
                <option value="">Tous les statuts</option>
                <option value="en_attente" @selected(request('statut') === 'en_attente')>En attente</option>
                <option value="valide" @selected(request('statut') === 'valide')>Validé</option>
                <option value="rejete" @selected(request('statut') === 'rejete')>Rejeté</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Filtrer</button></div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Justificatif</th><th></th></tr></thead>
            <tbody>
            @forelse($utilisateurs as $u)
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>
                        <form method="post" action="{{ route('admin.utilisateurs.role', $u) }}" class="d-flex gap-1">
                            @csrf @method('PATCH')
                            <select name="role" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                                @foreach($roles as $r)<option value="{{ $r }}" @selected($u->role === $r)>{{ ucfirst($r) }}</option>@endforeach
                            </select>
                        </form>
                    </td>
                    <td>
                        @php $couleurs = ['en_attente' => 'warning', 'valide' => 'success', 'rejete' => 'danger']; @endphp
                        <span class="badge bg-{{ $couleurs[$u->statut] }}">{{ str_replace(['en_attente','valide','rejete'], ['en attente','validé','rejeté'], $u->statut) }}</span>
                    </td>
                    <td>
                        @if($u->justificatif_path)
                            <a href="{{ route('justificatif', $u) }}" target="_blank">Voir</a>
                            <br><small class="text-muted">exp. {{ $u->justificatif_expire_at?->format('d/m/Y') }}</small>
                        @else — @endif
                    </td>
                    <td class="text-muted small">{{ $u->created_at->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted p-3">Aucun utilisateur.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $utilisateurs->links() }}</div>
</div>
@endsection
