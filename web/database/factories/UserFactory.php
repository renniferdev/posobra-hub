<?php

namespace Database\Factories;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'perfil' => Perfil::Atendente,
            'ativo' => true,
            'deve_trocar_senha' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /** Atalhos para os testes: User::factory()->gestor()->create() */
    public function gestor(): static
    {
        return $this->state(['perfil' => Perfil::Gestor]);
    }

    public function atendente(): static
    {
        return $this->state(['perfil' => Perfil::Atendente]);
    }

    public function tecnico(): static
    {
        return $this->state(['perfil' => Perfil::Tecnico]);
    }

    public function desativado(): static
    {
        return $this->state(['ativo' => false, 'desativado_em' => now(), 'motivo_desativacao' => 'Desligamento']);
    }

    public function trocarSenha(): static
    {
        return $this->state(['deve_trocar_senha' => true]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
