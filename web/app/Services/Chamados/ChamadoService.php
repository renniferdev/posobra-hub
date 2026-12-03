<?php

namespace App\Services\Chamados;

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\HistoricoChamado;
use App\Models\Unidade;
use App\Models\User;
use App\Services\Sla\CalculadoraSla;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Regras de negócio dos chamados. As telas (Livewire) só chamam estes métodos:
 * assim a regra fica em um lugar só, testável sem abrir navegador.
 */
class ChamadoService
{
    public function __construct(private CalculadoraSla $sla) {}

    /** Abre o chamado, calcula o prazo do SLA e registra a primeira linha do histórico. */
    public function abrir(
        Unidade $unidade,
        Categoria $categoria,
        PrioridadeChamado $prioridade,
        string $descricao,
        User $autor,
        ?CarbonInterface $abertoEm = null,
    ): Chamado {
        $abertoEm ??= now();

        // Transação: ou grava o chamado E o histórico, ou não grava nada.
        return DB::transaction(function () use ($unidade, $categoria, $prioridade, $descricao, $autor, $abertoEm) {
            $chamado = Chamado::create([
                'unidade_id' => $unidade->id,
                'categoria_id' => $categoria->id,
                'prioridade' => $prioridade,
                'status' => StatusChamado::Aberto,
                'descricao' => $descricao,
                'aberto_em' => $abertoEm,
                'prazo_sla_em' => $this->sla->prazo($abertoEm, $categoria, $prioridade),
            ]);

            $this->registrar($chamado, $autor, 'abertura', 'Chamado aberto.');

            return $chamado;
        });
    }

    public function mudarStatus(Chamado $chamado, StatusChamado $novo, User $autor, ?string $observacao = null): void
    {
        if ($chamado->status === $novo) {
            return;
        }

        DB::transaction(function () use ($chamado, $novo, $autor, $observacao) {
            $anterior = $chamado->status;

            $chamado->update([
                'status' => $novo,
                // Ao concluir grava a data; se for reaberto, apaga.
                'concluido_em' => $novo === StatusChamado::Concluido ? now() : null,
            ]);

            $texto = "{$anterior->rotulo()} → {$novo->rotulo()}";
            $this->registrar($chamado, $autor, 'mudanca_status', $observacao ? "{$texto}. {$observacao}" : $texto);
        });
    }

    /**
     * Troca a prioridade e recalcula o prazo do SLA a partir da ABERTURA do chamado (mesma regra de sempre:
     * horas da categoria x multiplicador da nova prioridade). Registra no histórico o que mudou e a observação.
     *
     * @return array{de: CarbonInterface, para: CarbonInterface} prazo antigo e novo
     */
    public function alterarPrioridade(Chamado $chamado, PrioridadeChamado $nova, User $autor, string $observacao): array
    {
        $anterior = $chamado->prioridade;
        $prazoAntigo = $chamado->prazo_sla_em;
        $prazoNovo = $this->sla->prazo($chamado->aberto_em, $chamado->categoria, $nova);

        if ($anterior === $nova) {
            return ['de' => $prazoAntigo, 'para' => $prazoAntigo];
        }

        DB::transaction(function () use ($chamado, $nova, $autor, $observacao, $anterior, $prazoAntigo, $prazoNovo) {
            $chamado->update(['prioridade' => $nova, 'prazo_sla_em' => $prazoNovo]);

            // Linha 1 = o que mudou (resumo); linha 2 em diante = observação de quem alterou (ver HistoricoChamado::partes()).
            $resumo = 'Prioridade alterada: '.mb_strtolower($anterior->rotulo()).' → '.mb_strtolower($nova->rotulo())
                .'. Prazo recalculado: de '.$prazoAntigo->format('d/m/Y H:i').' para '.$prazoNovo->format('d/m/Y H:i').'.';

            $this->registrar($chamado, $autor, 'mudanca_prioridade', $resumo.PHP_EOL.trim($observacao));
        });

        return ['de' => $prazoAntigo, 'para' => $prazoNovo];
    }

    public function atribuirEquipe(Chamado $chamado, ?Equipe $equipe, User $autor): void
    {
        DB::transaction(function () use ($chamado, $equipe, $autor) {
            $chamado->update(['equipe_id' => $equipe?->id]);

            $this->registrar($chamado, $autor, 'atribuicao', $equipe ? "Atribuído à {$equipe->nome}." : 'Equipe removida.');
        });
    }

    public function registrarObservacao(Chamado $chamado, User $autor, string $observacao): void
    {
        $this->registrar($chamado, $autor, 'observacao', $observacao);
    }

    private function registrar(Chamado $chamado, User $autor, string $acao, ?string $observacao): void
    {
        HistoricoChamado::create([
            'chamado_id' => $chamado->id,
            'usuario_id' => $autor->id,
            'acao' => $acao,
            'observacao' => $observacao,
            'criado_em' => now(),
        ]);
    }
}
