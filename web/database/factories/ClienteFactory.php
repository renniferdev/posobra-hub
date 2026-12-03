<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cliente> */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            // CPF fictício gerado pelo Faker (válido no cálculo dos dígitos, mas não é de ninguém).
            'cpf' => fake()->unique()->cpf(false),
            // safeEmail usa domínios reservados para exemplos (example.org etc.): nunca e-mail real.
            'email' => fake()->unique()->safeEmail(),
            // Celular com DDD (11 dígitos). A máscara (31) 91234-5678 é só de exibição.
            'telefone' => fake()->numberBetween(11, 99).'9'.fake()->numerify('########'),
        ];
    }
}
