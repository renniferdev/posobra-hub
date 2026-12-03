<?php

namespace App\Providers;

use App\Http\Middleware\ExigeTrocaDeSenha;
use App\Http\Middleware\UsuarioAtivo;
use App\Services\Classificacao\ClassificadorDeChamados;
use App\Services\Classificacao\ClassificadorHttp;
use App\Services\Classificacao\ClassificadorPorPalavrasChave;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // "Quando alguém pedir um ClassificadorDeChamados, entregue este."
        // CLASSIFICADOR=python usa o serviço Python com tempo limite curto e, se ele estiver fora do ar ou
        // dormindo (plano gratuito do Render), cai sozinho no classificador em PHP. Qualquer outro valor: só PHP.
        $this->app->bind(ClassificadorDeChamados::class, function ($app) {
            $php = $app->make(ClassificadorPorPalavrasChave::class);

            if (config('services.classificador.driver') !== 'python') {
                return $php;
            }

            return new ClassificadorHttp(
                $php,
                (string) config('services.classificador.url'),
                (float) config('services.classificador.timeout'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // As ações dos componentes Livewire (/livewire/update) também passam por estas barreiras.
        Livewire::addPersistentMiddleware([UsuarioAtivo::class, ExigeTrocaDeSenha::class]);

        // Atrás do proxy HTTPS do Render, todos os links e redirecionamentos precisam sair com https://.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->configurarLimitesDaDemo();
    }

    /**
     * Rate limit da demonstração. Todas as escritas do sistema (login, criar, editar, desativar...) são
     * ações Livewire que passam por POST /livewire/update, então é nessa rota que o limite se aplica.
     * Fora do modo demo nada muda.
     */
    private function configurarLimitesDaDemo(): void
    {
        RateLimiter::for('demo-escrita', fn (Request $request) => Limit::perMinute((int) config('demo.limite_requisicoes_por_minuto'))
            ->by($request->ip())
            ->response(fn () => response('Muitas requisições em pouco tempo. Aguarde um instante e tente de novo.', 429)));

        if (config('app.demo')) {
            Livewire::setUpdateRoute(fn ($handle, $path) => Route::post($path, $handle)->middleware(['web', 'throttle:demo-escrita']));
        }
    }
}
