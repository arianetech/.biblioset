@extends('layouts.app')

@section('titre', 'Paramètres — Bibliothèque ENSPD')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Paramètres</h4>
                <form method="post" action="{{ route('admin.parametres.update') }}">
                    @csrf
                    @foreach($parametres as $cle => $libelle)
                        <div class="row align-items-center mb-3">
                            <label class="col-sm-6 col-form-label">{{ $libelle }}</label>
                            <div class="col-sm-6">
                                <input name="{{ $cle }}" class="form-control" value="{{ old($cle, $valeurs[$cle]) }}">
                            </div>
                        </div>
                    @endforeach
                    <button class="btn btn-primary">Enregistrer</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
