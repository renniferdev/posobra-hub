<?php

namespace Database\Factories;

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Unidade;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Chamado> */
class ChamadoFactory extends Factory
{
    protected $model = Chamado::class;

    public function definition(): array
    {
        $abertoEm = now()->subHours(fake()->numberBetween(1, 10));

        return [
            'unidade_id' => Unidade::factory(),
            'categoria_id' => Categoria::factory(),
            'prioridade' => PrioridadeChamado::Media,
            'status' => StatusChamado::Aberto,
            'descricao' => fake()->sentence(10),
            'aberto_em' => $abertoEm,
            'prazo_sla_em' => $abertoEm->copy()->addHours(48),
            'concluido_em' => null,
            'equipe_id' => null,
        ];
    }

    /** Chamado aberto há muito tempo, com o prazo já estourado. */
    public function vencido(): static
    {
        return $this->state(fn () => [
            'aberto_em' => now()->subDays(5),
            'prazo_sla_em' => now()->subDays(3),
        ]);
    }

    public function concluido(): static
    {
        return $this->state(fn (array $atual) => [
            'status' => StatusChamado::Concluido,
            'concluido_em' => $atual['aberto_em']->copy()->addHours(5),
        ]);
    }
}
