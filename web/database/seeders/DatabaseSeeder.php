<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Popula o banco com dados FICTÍCIOS (Faker). A ordem importa por causa das chaves estrangeiras:
     * quem é referenciado (equipes, empreendimentos) precisa existir antes de quem referencia.
     *
     * Para recomeçar do zero: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call([
            EquipeSeeder::class,
            CategoriaSeeder::class,
            UsuarioSeeder::class,
            EmpreendimentoSeeder::class,
            ClienteSeeder::class,
            ChamadoSeeder::class,
        ]);
    }
}
