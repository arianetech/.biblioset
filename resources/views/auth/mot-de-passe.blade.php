@extends('layouts.app')
@section('contenu')
<form method="post" action="{{ route($token ? 'password.update' : 'password.email') }}" class="card card-body mx-auto" style="max-width:420px">@csrf
    <h5>{{ $token ? 'Nouveau mot de passe' : 'Mot de passe oublié' }}</h5>
    <input type="email" name="email" class="form-control mb-2" placeholder="E-mail" aria-label="E-mail" value="{{ old('email', request('email')) }}" required>
    @if($token)
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="password" name="password" class="form-control mb-2" placeholder="Nouveau mot de passe" aria-label="Nouveau mot de passe" required>
        <input type="password" name="password_confirmation" class="form-control mb-2" placeholder="Confirmation" aria-label="Confirmation" required>
    @endif
    <button class="btn btn-primary">Valider</button>
</form>
@endsection
