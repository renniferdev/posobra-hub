<?php

namespace Database\Seeders;

use App\Models\Equipe;
use Illuminate\Database\Seeder;

class EquipeSeeder extends Seeder
{
    public function run(): void
    {
        // 3 equipes fixas (nomes inventados), uma por regional.
        $equipes = [
            ['nome' => 'Equipe Horizonte', 'regional' => 'Sudeste'],
            ['nome' => 'Equipe Araucária', 'regional' => 'Sul'],
            ['nome' => 'Equipe Mandacaru', 'regional' => 'Nordeste'],
        ];

        foreach ($equipes as $equipe) {
            Equipe::create($equipe);
        }
    }
}
