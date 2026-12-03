<?php

use App\Http\Middleware\ExigePerfil;
use App\Http\Middleware\ExigeTrocaDeSenha;
use App\Http\Middleware\UsuarioAtivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Apelido usado nas rotas: ->middleware('perfil:gestor')
        $middleware->alias([
            'perfil' => ExigePerfil::class,
            'usuario.ativo' => UsuarioAtivo::class,
            'senha.trocada' => ExigeTrocaDeSenha::class,
        ]);

        // Atrás do proxy HTTPS do Render (e de qualquer proxy reverso), o Laravel precisa confiar nos cabeçalhos
        // X-Forwarded-* para saber que a requisição original era https e qual é o IP real do visitante.
        // TRUSTED_PROXIES: "*" (padrão em produção, pois o IP do proxy do Render muda) ou uma lista de IPs.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        // Quem não está logado vai para a tela de login; quem já está logado e abre /login vai para o painel.
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/painel');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
