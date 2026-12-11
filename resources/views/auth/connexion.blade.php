@extends('layouts.app')

@section('titre', 'Connexion — Bibliothèque ENSPD')

@section('contenu')
<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="card auth-card shadow-sm fade-up">
            <div class="row g-0">
                <div class="col-md-5 auth-side p-5 d-none d-md-flex">
                    <i class="bi bi-book-half display-3 mb-3"></i>
                    <h4 class="fw-bold">Bon retour !</h4>
                    <p class="opacity-75 small">Retrouvez vos emprunts, vos réservations et enregistrez vos passages à la bibliothèque de l'ENSPD.</p>
                </div>
                <div class="col-md-7">
                    <div class="card-body p-4 p-lg-5">
                        <h4 class="fw-bold mb-1">Connexion</h4>
                        <p class="text-muted small mb-4">Accédez à votre espace usager.</p>
                        <form method="post" action="{{ route('connexion') }}">
                            @csrf
                            <div class="form-floating mb-3">
                                <input type="email" name="email" id="email" class="form-control" placeholder="e-mail" value="{{ old('email') }}" required autofocus>
                                <label for="email">Adresse e-mail</label>
                            </div>
                            <div class="form-floating mb-3">
                                <input type="password" name="password" class="form-control" placeholder="mot de passe" required>
                                <label>Mot de passe</label>
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" name="remember" class="form-check-input" id="remember">
                                <label class="form-check-label" for="remember">Rester connecté</label>
                            </div>
                            <button class="btn btn-primary w-100 py-2">Se connecter</button>
                        </form>

                        <div class="text-center my-3 text-muted small">— ou —</div>
                        <button class="btn btn-outline-dark w-100 py-2" id="btn-passkey" type="button">
                            <i class="bi bi-fingerprint me-1"></i> Connexion par empreinte ou visage
                        </button>
                        <div id="passkey-msg" class="small text-muted mt-2 text-center"></div>

                        <p class="text-center small mt-4 mb-0">Pas de compte ? <a href="{{ route('inscription') }}" class="fw-semibold">S'inscrire</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@if(config('services.sso.client_id'))<p class="text-center mt-2"><a class="btn btn-outline-primary" href="{{ route('sso') }}">Connexion avec le compte universitaire</a></p>@endif
<p class="text-center mt-2"><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
@endsection

@push('scripts')
<script>
const btn = document.getElementById('btn-passkey');
const msg = document.getElementById('passkey-msg');
const csrf = document.querySelector('meta[name=csrf-token]').content;

const b64ToBuf = b => Uint8Array.from(atob(b.replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
const bufToB64 = b => btoa(String.fromCharCode(...new Uint8Array(b))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

btn.addEventListener('click', async () => {
    msg.textContent = '';
    try {
        const email = document.getElementById('email').value;
        const optRes = await fetch('{{ route('passkeys.options-demande') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ email })
        });
        const options = await optRes.json();
        if (options.erreur) throw new Error(options.erreur);

        options.challenge = b64ToBuf(options.challenge);
        if (options.allowCredentials) {
            options.allowCredentials = options.allowCredentials.map(c => ({ ...c, id: b64ToBuf(c.id) }));
        }

        const assertion = await navigator.credentials.get({ publicKey: options });
        const payload = {
            credential: JSON.stringify({
                id: assertion.id,
                rawId: bufToB64(assertion.rawId),
                type: assertion.type,
                response: {
                    clientDataJSON: bufToB64(assertion.response.clientDataJSON),
                    authenticatorData: bufToB64(assertion.response.authenticatorData),
                    signature: bufToB64(assertion.response.signature),
                    userHandle: assertion.response.userHandle ? bufToB64(assertion.response.userHandle) : null,
                },
                clientExtensionResults: assertion.getClientExtensionResults(),
            })
        };

        const res = await fetch('{{ route('passkeys.connexion') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.erreur || 'Échec');
        window.location = data.redirect;
    } catch (e) {
        msg.textContent = e.message || 'La connexion biométrique a échoué ou a été annulée.';
    }
});
</script>
@endpush
