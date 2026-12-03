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

        // Um técnico por equipe. O principal (tecnico@demo.test) é da primeira equipe.
        $equipes = Equipe::orderBy('id')->get();
        $tecnicos = [
            ['Tiago Tecnico', 'tecnico@demo.test'],
            ['Taina Tecnica', 'tecnico2@demo.test'],
            ['Tomas Tecnico', 'tecnico3@demo.test'],
        ];

        foreach ($tecnicos as $i => [$nome, $email]) {
            User::create([
                'name' => $nome,
                'email' => $email,
                'password' => $senha,
                'perfil' => Perfil::Tecnico,
                'equipe_id' => $equipes[$i]->id,
            ]);
        }
    }
}
