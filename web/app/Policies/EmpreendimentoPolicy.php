<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\Empreendimento;
use App\Models\User;

/**
 * Empreendimentos: gestor e atendente visualizam; só o gestor cria, edita e desativa (e reativa). O técnico não acessa.
 */
class EmpreendimentoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Gestor, Perfil::Atendente);
    }

    public function view(User $usuario, Empreendimento $registro): bool
    {
        return $this->viewAny($usuario);
    }

    public function create(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }

    public function update(User $usuario, Empreendimento $registro): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }

    public function desativar(User $usuario, Empreendimento $registro): bool
    {
        return $usuario->temPerfil(Perfil::Gestor);
    }
}
