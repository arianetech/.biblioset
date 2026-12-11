<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** SSO OpenID Connect : relie l'identité de l'université à un compte existant et validé. */
class SsoController extends Controller
{
    public function rediriger(Request $request)
    {
        abort_unless(config('services.sso.client_id'), 404);
        $request->session()->put('sso_state', $etat = Str::random(40));

        return redirect()->away(config('services.sso.authorize').'?'.http_build_query([
            'client_id' => config('services.sso.client_id'), 'redirect_uri' => route('sso.retour'),
            'response_type' => 'code', 'scope' => 'openid email', 'state' => $etat,
        ]));
    }

    public function retour(Request $request)
    {
        abort_unless(config('services.sso.client_id'), 404);
        $etat = $request->session()->pull('sso_state');
        abort_unless($etat && hash_equals($etat, (string) $request->query('state')), 403);

        $jeton = Http::asForm()->post(config('services.sso.token'), [
            'grant_type' => 'authorization_code', 'code' => $request->query('code'), 'redirect_uri' => route('sso.retour'),
            'client_id' => config('services.sso.client_id'), 'client_secret' => config('services.sso.secret'),
        ])->json('access_token');
        $profil = $jeton ? Http::withToken($jeton)->get(config('services.sso.userinfo'))->json() : null;
        $user = ($profil['email_verified'] ?? false) ? User::where('email', $profil['email'] ?? '')->where('statut', 'valide')->first() : null;
        if (! $user) {
            return redirect()->route('connexion')->withErrors(['email' => 'Aucun compte validé ne correspond à cet identifiant universitaire.']);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/mon-profil');
    }
}
