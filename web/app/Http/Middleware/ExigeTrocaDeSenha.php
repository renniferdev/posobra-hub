<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Enquanto o usuário não trocar a senha provisória, qualquer tela leva para "Trocar senha". */
class ExigeTrocaDeSenha
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->deve_trocar_senha) {
            return redirect()->route('senha.trocar');
        }

        return $next($request);
    }
}
