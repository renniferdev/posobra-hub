<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\Equipe;
use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // Senha de demonstração (fictícia, documentada no README). O model faz o hash ao salvar.
        $senha = 'demo1234';

        User::create([
            'name' => 'Gabriela Gestora',
            'email' => 'gestor@demo.test',
            'password' => $senha,
            'perfil' => Perfil::Gestor,
        ]);

        User::create([
            'name' => 'Andre Atendente',
            'email' => 'atendente@demo.test',
            'password' => $senha,
            'perfil' => Perfil::Atendente,
        ]);

        // O técnico pertence a uma equipe (a primeira criada pelo EquipeSeeder).
        User::create([
            'name' => 'Tiago Tecnico',
            'email' => 'tecnico@demo.test',
            'password' => $senha,
            'perfil' => Perfil::Tecnico,
            'equipe_id' => Equipe::first()->id,
        ]);
    }
}
