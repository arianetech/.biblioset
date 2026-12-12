@extends('layouts.app')

@section('titre', 'Inscription — Bibliothèque ENSPD')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card auth-card shadow-sm fade-up">
            <div class="row g-0">
                <div class="col-md-4 auth-side p-5 d-none d-md-flex">
                    <i class="bi bi-person-plus display-3 mb-3"></i>
                    <h4 class="fw-bold">Rejoignez la bibliothèque</h4>
                    <p class="opacity-75 small">Votre compte sera activé après validation par le bibliothécaire. Joignez un justificatif (votre carte nationale d'identité).</p>
                </div>
                <div class="col-md-8">
                    <div class="card-body p-4 p-lg-5">
                        <h4 class="fw-bold mb-1">Créer un compte</h4>
                        <p class="text-muted small mb-4">Étudiant, personnel ou enseignant de l'ENSPD.</p>
                        <form method="post" action="{{ route('inscription') }}" enctype="multipart/form-data">
                            @csrf
                    <p class="small text-muted">Vos entrées et sorties de la bibliothèque (nom, matricule, heures) sont enregistrées et conservées 12 mois.</p>
                            <div class="form-floating mb-3">
                                <input name="name" class="form-control" placeholder="Nom" value="{{ old('name') }}" required>
                                <label>Nom</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input name="prenom" class="form-control" placeholder="Prénom" value="{{ old('prenom') }}" required>
                                <label>Prénom</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input name="matricule" class="form-control" placeholder="Matricule" value="{{ old('matricule') }}" required>
                                <label>Matricule</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="email" name="email" class="form-control" placeholder="e-mail" value="{{ old('email') }}" required>
                                <label>Adresse e-mail</label>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Profil</label>
                                    <select name="role" class="form-select" required>
                                        <option value="etudiant" @selected(old('role') === 'etudiant')>Étudiant</option>
                                        <option value="personnel" @selected(old('role') === 'personnel')>Personnel</option>
                                        <option value="enseignant" @selected(old('role') === 'enseignant')>Enseignant</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Filière / service</label>
                                    <input name="filiere" class="form-control" value="{{ old('filiere') }}">
                                </div>
                            </div>
                            <div class="form-floating mb-3">
                                <input name="telephone" class="form-control" placeholder="téléphone" value="{{ old('telephone') }}">
                                <label>Téléphone (facultatif)</label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Carte nationale d'identité (CNI) <span class="text-muted fw-normal">(PDF, JPG, PNG — max 4 Mo)</span></label>
                                <input type="file" name="justificatif" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" name="password" class="form-control" placeholder="mot de passe" required>
                                        <label>Mot de passe</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" name="password_confirmation" class="form-control" placeholder="confirmation" required>
                                        <label>Confirmation</label>
                                    </div>
                                </div>
                            </div>
                            <button class="btn btn-primary w-100 py-2">Envoyer ma demande</button>
                        </form>
                        <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-lock me-1"></i>
                            
                        </p>
                        <p class="text-center small mt-4 mb-0">Déjà inscrit ? <a href="{{ route('connexion') }}" class="fw-semibold">Se connecter</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
