<?php

namespace Database\Factories;

use App\Models\Equipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipe> */
class EquipeFactory extends Factory
{
    protected $model = Equipe::class;

    public function definition(): array
    {
        return [
            'nome' => 'Equipe '.fake()->unique()->lastName(),
            'regional' => fake()->randomElement(['Sudeste', 'Sul', 'Nordeste', 'Centro-Oeste']),
        ];
    }
}
