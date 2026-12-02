<?php

namespace App\Http\Middleware;

use App\Enums\Perfil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barra o acesso de quem não tem um dos perfis exigidos pela rota.
 * Uso na rota: ->middleware('perfil:gestor,atendente')
 */
class ExigePerfil
{
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        $permitidos = array_map(fn (string $p) => Perfil::from($p), $perfis);

        // 403 = "proibido": o usuário está logado, mas não pode ver esta página.
        abort_unless($request->user()?->temPerfil(...$permitidos), 403, 'Você não tem permissão para acessar esta página.');

        return $next($request);
    }
}
