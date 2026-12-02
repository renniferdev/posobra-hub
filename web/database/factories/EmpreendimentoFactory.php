<?php

namespace Database\Factories;

use App\Models\Empreendimento;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Empreendimento> */
class EmpreendimentoFactory extends Factory
{
    protected $model = Empreendimento::class;

    public function definition(): array
    {
        // Nomes inventados. unique() garante que os 5 empreendimentos não repitam nome.
        $nomes = [
            'Vista Verde', 'Parque dos Ipês', 'Jardim das Acácias', 'Bosque do Sabiá',
            'Vale das Palmeiras', 'Mirante da Serra', 'Alameda dos Cedros', 'Recanto das Águas',
        ];

        return [
            'nome' => fake()->randomElement(['Residencial', 'Condomínio']).' '.fake()->unique()->randomElement($nomes),
            'cidade' => fake()->city(),
            'uf' => fake()->stateAbbr(),
            'data_entrega' => fake()->dateTimeBetween('-5 years', '-6 months'),
        ];
    }
}
