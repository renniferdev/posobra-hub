<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Roda toda vez que o container de produção inicia (veja docker/entrypoint.prod.sh).
 *
 * 1. Aplica as migrations pendentes (seguro repetir: só roda o que ainda não rodou).
 * 2. Só na demo (DEMO_MODE=true) e só se o banco estiver vazio: popula com os dados fictícios.
 *    Num banco que já tem usuários nada é apagado nem duplicado.
 */
class PrepararBanco extends Command
{
    protected $signature = 'banco:preparar';

    protected $description = 'Aplica as migrations e, na demo com o banco vazio, popula os dados fictícios';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);

        if (! config('app.demo')) {
            $this->info('DEMO_MODE desligado: dados de demonstração não são criados.');

            return self::SUCCESS;
        }

        if (User::query()->exists()) {
            $this->info('O banco já tem dados: nada foi populado.');

            return self::SUCCESS;
        }

        $this->info('Banco vazio e DEMO_MODE ligado: populando os dados fictícios...');
        // Numa transação: se o seed falhar no meio, nada fica pela metade (senão a próxima tentativa acharia
        // que o banco "já tem dados" e a demo subiria incompleta).
        DB::transaction(fn () => $this->call('db:seed', ['--force' => true]));

        return self::SUCCESS;
    }
}
