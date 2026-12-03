<?php

namespace App\Providers;

use App\Services\Classificacao\ClassificadorDeChamados;
use App\Services\Classificacao\ClassificadorPorPalavrasChave;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // "Quando alguém pedir um ClassificadorDeChamados, entregue o de palavras-chave."
        // Para usar o serviço Python depois, é só trocar a classe da direita.
        $this->app->bind(ClassificadorDeChamados::class, ClassificadorPorPalavrasChave::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
