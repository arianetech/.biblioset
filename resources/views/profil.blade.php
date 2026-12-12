@extends('layouts.app')

@section('titre', 'Mon profil — Bibliothèque ENSPD')

@section('contenu')
<div class="d-flex align-items-center justify-content-between mb-4 fade-up">
    <div>
        <h4 class="fw-bold mb-0">Bonjour {{ $user->name }}</h4>
        <span class="text-muted small">{{ ucfirst(str_replace('_', ' ', $user->role)) }}@if($user->filiere) · {{ $user->filiere }}@endif</span>
    </div>
</div>


@if($user->justificatif_expire_at && $user->justificatif_expire_at->lte(now()->addDays(30)))
    <div class="alert alert-info shadow-sm fade-up">
        <i class="bi bi-arrow-repeat me-1"></i> Votre CNI doit être renvoyée avant le <strong>{{ $user->justificatif_expire_at->format('d/m/Y') }}</strong> (année académique).
        <form method="post" action="{{ route('justificatif.renouveler') }}" enctype="multipart/form-data" class="d-flex gap-2 mt-2">
            @csrf
            <input type="file" name="justificatif" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
            <button class="btn btn-sm btn-primary">Renouveler</button>
        </form>
    </div>
@endif

<div class="d-flex flex-wrap gap-2 mb-4">
    <form method="post" action="{{ route('preferences.whatsapp') }}">@csrf<button class="btn btn-outline-secondary">Notifications WhatsApp : {{ ($user->whatsapp ?? true) ? 'activées' : 'désactivées' }}</button></form>
    <a href="{{ route('reservations.mes') }}" class="btn btn-primary">Mes réservations actives : {{ $reservations->count() }}</a>
    @if($user->estBibliothecaireOuAdmin())
        <a href="{{ route('biblio.comptes') }}" class="btn btn-outline-primary">Comptes à valider : {{ $comptesEnAttente }}</a>
        <a href="{{ route('biblio.reservations.index') }}" class="btn btn-outline-primary">Réservations : {{ $reservationsActives }}</a>
        <a href="{{ route('biblio.documents.create') }}" class="btn btn-outline-primary">Ajouter un document</a>
    @endif
</div>

<div class="card mt-4 fade-up fade-up-2">
    <div class="card-body p-4">
        <div class="d-flex align-items-start gap-3">
            <span class="stat-icon"><i class="bi bi-fingerprint"></i></span>
            <div class="flex-grow-1">
                <h6 class="fw-bold mb-1">Connexion par empreinte ou visage (clé d'accès)</h6>
                <p class="small text-muted mb-2">Enregistrez l'empreinte ou le visage de cet appareil pour vous connecter sans mot de passe. Les données biométriques restent sur votre appareil.</p>
                <button class="btn btn-outline-primary btn-sm" id="btn-add-passkey"><i class="bi bi-plus-lg me-1"></i> Ajouter une clé sur cet appareil</button>
                <span id="passkey-msg" class="small ms-2"></span>
                <ul class="mt-2 small mb-0">
                    @foreach($user->webauthnCredentials as $c)
                        <li>{{ $c->nom }} — ajoutée le {{ $c->created_at->format('d/m/Y') }}
                            <form method="post" action="{{ route('passkeys.detruire', $c) }}" class="d-inline">@csrf @method('DELETE')
                                <button class="btn btn-link btn-sm text-danger p-0">supprimer</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const btn = document.getElementById('btn-add-passkey');
const msg = document.getElementById('passkey-msg');
const csrf = document.querySelector('meta[name=csrf-token]').content;
const b64ToBuf = b => Uint8Array.from(atob(b.replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
const bufToB64 = b => btoa(String.fromCharCode(...new Uint8Array(b))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

btn.addEventListener('click', async () => {
    msg.textContent = '';
    try {
        const optRes = await fetch('{{ route('passkeys.options-creation') }}', {
            method: 'POST', headers: { 'X-CSRF-TOKEN': csrf }
        });
        const options = await optRes.json();
        if (options.erreur) throw new Error(options.erreur);

        options.challenge = b64ToBuf(options.challenge);
        options.user.id = b64ToBuf(options.user.id);
        if (options.excludeCredentials) {
            options.excludeCredentials = options.excludeCredentials.map(c => ({ ...c, id: b64ToBuf(c.id) }));
        }

        const cred = await navigator.credentials.create({ publicKey: options });
        const res = await fetch('{{ route('passkeys.enregistrer') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                nom: 'Appareil du ' + new Date().toLocaleDateString('fr-FR'),
                credential: JSON.stringify({
                    id: cred.id,
                    rawId: bufToB64(cred.rawId),
                    type: cred.type,
                    response: {
                        clientDataJSON: bufToB64(cred.response.clientDataJSON),
                        attestationObject: bufToB64(cred.response.attestationObject),
                    },
                    clientExtensionResults: cred.getClientExtensionResults(),
                })
            })
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.erreur || 'Échec');
        location.reload();
    } catch (e) {
        if (/^[0-9.]+$/.test(location.hostname)) {
            msg.textContent = 'Ouvrez le site avec http://localhost:8000 et non avec une adresse IP.';
        } else if (e.name === 'NotAllowedError') {
            msg.textContent = "Demande annulée ou refusée. Configurez Windows Hello (code PIN) ou choisissez votre téléphone dans la fenêtre qui s'ouvre.";
        } else if (e.name === 'InvalidStateError') {
            msg.textContent = 'Une clé existe déjà sur cet appareil.';
        } else {
            msg.textContent = e.message || 'Enregistrement impossible sur cet appareil.';
        }
    }
});
</script>
@endpush
