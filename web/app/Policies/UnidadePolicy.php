<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\Unidade;
use App\Models\User;

/**
 * Unidades: gestor e atendente visualizam; só o gestor cria, edita e desativa (e reativa). O técnico não acessa.
 */
class UnidadePolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Gestor, Perfil::Atendente);
    }

    public function view(User $usuario, Unidade $registro): bool
    {
        return $this->viewAny($usuario);
    }

    public function create(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }

    public function update(User $usuario, Unidade $registro): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }

    public function desativar(User $usuario, Unidade $registro): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }
}
