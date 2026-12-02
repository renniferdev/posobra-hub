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
        return [
            // Nome de exemplo. O EmpreendimentoSeeder define nomes distintos para os 5 do banco de demonstração.
            'nome' => fake()->randomElement(['Residencial', 'Condomínio']).' '.fake()->lastName(),
            'cidade' => fake()->city(),
            'uf' => fake()->stateAbbr(),
            'data_entrega' => fake()->dateTimeBetween('-5 years', '-6 months'),
        ];
    }
}
