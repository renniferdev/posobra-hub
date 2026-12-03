<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\Chamado;
use App\Models\User;

/**
 * Quem pode fazer o quê com chamados. O Laravel acha esta classe sozinho (Chamado -> ChamadoPolicy)
 * e as telas perguntam com $this->authorize('view', $chamado) ou @can('create', App\Models\Chamado::class).
 *
 * - Gestor: tudo.
 * - Atendente: vê todos, abre, acompanha, muda status e atribui equipe.
 * - Técnico: só os chamados da sua equipe; atualiza o atendimento (status e observações), mas não atribui equipe.
 */
class ChamadoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return true; // a lista já filtra o que cada perfil pode ver
    }

    public function view(User $usuario, Chamado $chamado): bool
    {
        return match ($usuario->perfil) {
            Perfil::Gestor, Perfil::Atendente => true,
            // (int): compara números mesmo que algum banco devolva o id como texto.
            Perfil::Tecnico => $usuario->equipe_id !== null && (int) $usuario->equipe_id === (int) $chamado->equipe_id,
        };
    }

    public function create(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Gestor, Perfil::Atendente);
    }

    /** Mudar status e registrar observação (o "atualizar o atendimento"). */
    public function atualizar(User $usuario, Chamado $chamado): bool
    {
        return $this->view($usuario, $chamado);
    }

    /**
     * Mudar a prioridade (o que recalcula o prazo do SLA). Quem pode atualizar o chamado pode mudar a prioridade,
     * exceto em chamado concluído ou cancelado. Aí só o gestor, e só na mesma ação que reabre o chamado.
     *
     * @param  bool  $reabrindo  a mesma atualização também tira o chamado do estado final?
     */
    public function alterarPrioridade(User $usuario, Chamado $chamado, bool $reabrindo = false): bool
    {
        if (! $this->atualizar($usuario, $chamado)) {
            return false;
        }

        if ($chamado->status->finalizado()) {
            return $reabrindo && $usuario->temPerfil(Perfil::Gestor);
        }

        return true;
    }

    public function atribuirEquipe(User $usuario, Chamado $chamado): bool
    {
        return $usuario->temPerfil(Perfil::Gestor, Perfil::Atendente);
    }
}
