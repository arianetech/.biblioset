<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\User;
use App\Models\WebauthnCredential;
use App\Services\WebauthnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class PasskeyController extends Controller
{
    public function __construct(private WebauthnService $webauthn) {}

    public function optionsCreation(Request $request)
    {
        try {
            return response()->json($this->webauthn->optionsCreation($request->user(), $request));
        } catch (Throwable $e) {
            return response()->json(['erreur' => $e->getMessage()], 500);
        }
    }

    public function enregistrer(Request $request)
    {
        $request->validate(['credential' => ['required', 'string'], 'nom' => ['nullable', 'string', 'max:60']]);

        try {
            $record = $this->webauthn->verifierCreation(
                $request->user(),
                $request,
                $request->input('credential'),
                $request->input('nom')
            );

            WebauthnCredential::create([
                'user_id' => $request->user()->id,
                'nom' => $request->input('nom') ?: 'Cet appareil',
                'credential_id' => base64_encode($record->publicKeyCredentialId),
                'donnees' => $this->webauthn->serialiserRecord($record),
            ]);

            Journal::enregistrer('passkey_ajoutee', "Clé d'accès enregistrée pour {$request->user()->email}");

            return response()->json(['ok' => true]);
        } catch (Throwable $e) {
            return response()->json(['erreur' => "Échec de l'enregistrement de la clé : ".$e->getMessage()], 422);
        }
    }

    public function optionsDemande(Request $request)
    {
        $user = $request->filled('email') ? User::where('email', $request->input('email'))->first() : null;

        try {
            return response()->json($this->webauthn->optionsDemande($request, $user));
        } catch (Throwable $e) {
            return response()->json(['erreur' => $e->getMessage()], 500);
        }
    }

    public function connecter(Request $request)
    {
        $request->validate(['credential' => ['required', 'string']]);

        try {
            [$user] = $this->webauthn->verifierDemande($request, $request->input('credential'));
        } catch (Throwable $e) {
            return response()->json(['erreur' => 'Authentification par clé impossible : '.$e->getMessage()], 422);
        }

        if (! $user->estValide() && ! $user->estBibliothecaireOuAdmin()) {
            return response()->json(['erreur' => "Votre compte n'est pas encore validé."], 403);
        }

        Auth::login($user);
        $request->session()->regenerate();
        Journal::enregistrer('connexion_passkey', "Connexion biométrique de {$user->email}");

        return response()->json(['ok' => true, 'redirect' => session()->pull('url.intended', route('profil'))]);
    }

    public function detruire(Request $request, WebauthnCredential $credential)
    {
        abort_unless($credential->user_id === $request->user()->id, 403);
        $credential->delete();

        return back()->with('succes', "Clé d'accès supprimée.");
    }
}
