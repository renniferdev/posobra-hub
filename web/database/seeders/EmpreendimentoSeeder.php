<?php

namespace Database\Seeders;

use App\Models\Empreendimento;
use App\Models\Unidade;
use Illuminate\Database\Seeder;

class EmpreendimentoSeeder extends Seeder
{
    public function run(): void
    {
        // 5 empreendimentos x 40 unidades = 200 unidades.
        Empreendimento::factory(5)->create()->each(function (Empreendimento $empreendimento) {
            // 2 blocos (A e B), 5 andares, 4 apartamentos por andar = 40 unidades.
            // Número no padrão de prédio: 101 (andar 1, apto 1) ... 504 (andar 5, apto 4).
            foreach (['A', 'B'] as $bloco) {
                for ($andar = 1; $andar <= 5; $andar++) {
                    for ($apto = 1; $apto <= 4; $apto++) {
                        Unidade::create([
                            'empreendimento_id' => $empreendimento->id,
                            'bloco' => $bloco,
                            'numero' => (string) ($andar * 100 + $apto),
                        ]);
                    }
                }
            }
        });
    }
}
