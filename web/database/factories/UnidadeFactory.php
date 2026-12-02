<?php

namespace Database\Factories;

use App\Models\Empreendimento;
use App\Models\Unidade;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Unidade> */
class UnidadeFactory extends Factory
{
    protected $model = Unidade::class;

    public function definition(): array
    {
        return [
            'empreendimento_id' => Empreendimento::factory(),
            'bloco' => fake()->randomElement(['A', 'B', 'C', 'D']),
            'numero' => (string) fake()->numberBetween(101, 504),
            'cliente_id' => null,
        ];
    }
}
