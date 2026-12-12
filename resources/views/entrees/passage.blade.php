@extends('layouts.app')
@section('contenu')
<form id="f" method="post" action="{{ route('passage.enregistrer', [$sens, $jeton]) }}" class="text-center">@csrf
    <p>Enregistrement de votre {{ $sens === 'entree' ? 'entrée' : 'sortie' }}…</p>
    <noscript><button class="btn btn-primary">Continuer</button></noscript>
</form>
<script>document.getElementById('f').submit();</script>
@endsection
