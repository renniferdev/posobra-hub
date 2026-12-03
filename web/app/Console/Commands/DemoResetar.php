<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Volta a demonstração ao estado inicial: apaga tudo (inclusive usuários criados na tela) e recria os dados fictícios. */
class DemoResetar extends Command
{
    protected $signature = 'demo:resetar';

    protected $description = 'Recria o banco com os dados fictícios de demonstração (só com DEMO_MODE=true)';

    public function handle(): int
    {
        // Trava: este comando apaga todo o banco, então só roda em ambiente de demonstração.
        if (! config('app.demo')) {
            $this->error('Recusado: este comando só roda com DEMO_MODE=true (ele apaga todos os dados).');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->info('Demonstração resetada: dados fictícios e usuários de demonstração restaurados.');

        return self::SUCCESS;
    }
}
