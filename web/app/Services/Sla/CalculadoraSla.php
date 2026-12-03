<?php

namespace App\Services\Sla;

use App\Enums\PrioridadeChamado;
use App\Enums\SlaSituacao;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use Carbon\CarbonInterface;

/**
 * Regras do SLA (prazo de atendimento) isoladas em uma classe: fácil de testar e de explicar.
 *
 * - Prazo em horas = horas da categoria x multiplicador da prioridade (horas corridas, sem calendário útil).
 * - "Vencendo" = faltam 24 horas ou menos para o prazo.
 */
class CalculadoraSla
{
    public const JANELA_VENCENDO_HORAS = 24;

    public function horas(Categoria $categoria, PrioridadeChamado $prioridade): int
    {
        // ceil arredonda para cima: 0,75 x 25 h = 18,75 h -> 19 h. Nunca damos menos do que a conta.
        return (int) ceil($categoria->prazo_sla_horas * $prioridade->multiplicadorSla());
    }

    public function prazo(CarbonInterface $abertoEm, Categoria $categoria, PrioridadeChamado $prioridade): CarbonInterface
    {
        return $abertoEm->copy()->addHours($this->horas($categoria, $prioridade));
    }

    /** Situação do chamado diante do prazo. Cancelados não têm SLA (retorna null). */
    public function situacao(Chamado $chamado, ?CarbonInterface $agora = null): ?SlaSituacao
    {
        $agora ??= now();

        if ($chamado->status === StatusChamado::Cancelado) {
            return null;
        }

        if ($chamado->status === StatusChamado::Concluido) {
            return $chamado->concluido_em !== null && $chamado->concluido_em->greaterThan($chamado->prazo_sla_em)
                ? SlaSituacao::ConcluidoComAtraso
                : SlaSituacao::ConcluidoNoPrazo;
        }

        if ($agora->greaterThan($chamado->prazo_sla_em)) {
            return SlaSituacao::Vencido;
        }

        return $agora->diffInHours($chamado->prazo_sla_em, true) <= self::JANELA_VENCENDO_HORAS
            ? SlaSituacao::Vencendo
            : SlaSituacao::NoPrazo;
    }
}
