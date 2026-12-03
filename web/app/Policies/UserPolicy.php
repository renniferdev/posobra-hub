<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\User;

/** Gestão de usuários: só o gestor. As regras que dependem do alvo (si mesmo, último gestor, demo) ficam no UsuarioService. */
class UserPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }

    public function view(User $usuario, User $alvo): bool
    {
        return $this->viewAny($usuario);
    }

    public function create(User $usuario): bool
    {
        return $this->viewAny($usuario);
    }

    public function update(User $usuario, User $alvo): bool
    {
        return $this->viewAny($usuario);
    }

    public function desativar(User $usuario, User $alvo): bool
    {
        return $this->viewAny($usuario);
    }
}
