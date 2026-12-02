<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Unidade;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        $clientes = Cliente::factory(150)->create();

        // Cada cliente fica com uma unidade sorteada. Sobram 50 unidades sem dono (ainda não vendidas).
        $unidades = Unidade::inRandomOrder()->limit($clientes->count())->get();

        foreach ($clientes as $i => $cliente) {
            $unidades[$i]->update(['cliente_id' => $cliente->id]);
        }
    }
}
