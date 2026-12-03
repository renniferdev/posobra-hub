<?php

namespace Database\Factories;

use App\Models\Chamado;
use App\Models\HistoricoChamado;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HistoricoChamado> */
class HistoricoChamadoFactory extends Factory
{
    protected $model = HistoricoChamado::class;

    public function definition(): array
    {
        return [
            'chamado_id' => Chamado::factory(),
            'usuario_id' => User::factory(),
            'acao' => 'observacao',
            'observacao' => fake()->sentence(),
            'criado_em' => now(),
        ];
    }
}
