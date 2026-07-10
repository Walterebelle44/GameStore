<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Verifie que l'utilisateur authentifie possede l'un des roles autorises.
     * Usage dans les routes: ->middleware('role:agent,admin')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Non authentifie.'], 401);
        }

        if ($user->is_blocked) {
            return response()->json(['message' => 'Votre compte a ete bloque. Contactez le support.'], 403);
        }

        if (! in_array($user->role, $roles)) {
            return response()->json(['message' => 'Acces refuse. Vous n\'avez pas les droits necessaires.'], 403);
        }

        return $next($request);
    }
}
