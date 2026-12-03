<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\Cliente;
use App\Models\User;

/**
 * Clientes: gestor e atendente veem, criam e editam; só o gestor desativa (e reativa). O técnico não acessa.
 */
class ClientePolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Gestor, Perfil::Atendente);
    }

    public function view(User $usuario, Cliente $cliente): bool
    {
        return $this->viewAny($usuario);
    }

    public function create(User $usuario): bool
    {
        return $this->viewAny($usuario);
    }

    public function update(User $usuario, Cliente $cliente): bool
    {
        return $this->viewAny($usuario);
    }

    public function desativar(User $usuario, Cliente $cliente): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }
}
