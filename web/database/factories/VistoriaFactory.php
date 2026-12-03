<?php

namespace Database\Factories;

use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\Vistoria;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vistoria> */
class VistoriaFactory extends Factory
{
    protected $model = Vistoria::class;

    public function definition(): array
    {
        return [
            'chamado_id' => Chamado::factory(),
            'equipe_id' => Equipe::factory(),
            'data_hora' => now()->addDay(),
            'resultado' => null,
        ];
    }
}
