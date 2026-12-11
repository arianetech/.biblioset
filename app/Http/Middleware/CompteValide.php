<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CompteValide
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->estValide() && ! $user->estBibliothecaireOuAdmin()) {
            auth()->logout();

            return redirect()->route('connexion')
                ->withErrors(['email' => "Votre compte n'est pas encore validé par le bibliothécaire."]);
        }

        return $next($request);
    }
}
