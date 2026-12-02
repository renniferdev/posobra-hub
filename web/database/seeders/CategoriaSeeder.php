<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        // Categorias de defeito e o prazo de atendimento (SLA) de cada uma, em horas.
        // Problemas que causam dano rápido (água, eletricidade) têm prazo menor.
        $categorias = [
            'Hidráulica' => 24,
            'Elétrica' => 24,
            'Impermeabilização' => 48,
            'Esquadrias' => 72,
            'Fissuras e trincas' => 72,
            'Revestimento e piso' => 96,
            'Pintura' => 120,
        ];

        foreach ($categorias as $nome => $prazo) {
            Categoria::create(['nome' => $nome, 'prazo_sla_horas' => $prazo]);
        }
    }
}
