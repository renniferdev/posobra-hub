<?php

namespace App\Livewire\Chamados;

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Services\Chamados\ChamadoService;
use App\Services\Sla\CalculadoraSla;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Detalhe do chamado')]
class Show extends Component
{
    // O Livewire guarda só o id do chamado entre uma requisição e outra e o recarrega do banco.
    public Chamado $chamado;

    public string $novoStatus = '';

    public string $novaPrioridade = '';

    public string $observacao = '';

    public string $equipeId = '';

    public function mount(Chamado $chamado): void
    {
        // Se o usuário não pode ver este chamado (ex.: técnico de outra equipe), o Laravel responde 403.
        $this->authorize('view', $chamado);

        $this->chamado = $chamado;
        $this->novoStatus = $chamado->status->value;
        $this->novaPrioridade = $chamado->prioridade->value;
        $this->equipeId = (string) ($chamado->equipe_id ?? '');
    }

    /** Muda o status e/ou registra uma observação (o "atualizar atendimento"). */
    public function atualizar(ChamadoService $servico): void
    {
        $this->authorize('atualizar', $this->chamado);

        $this->validate([
            'novoStatus' => ['required', Rule::enum(StatusChamado::class)],
            'novaPrioridade' => ['required', Rule::enum(PrioridadeChamado::class)],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ], [
            'novoStatus.*' => 'Escolha um status válido.',
            'novaPrioridade.*' => 'Escolha uma prioridade válida.',
            'observacao.max' => 'A observação pode ter no máximo 1000 caracteres.',
        ]);

        $novo = StatusChamado::from($this->novoStatus);
        $novaPrioridade = PrioridadeChamado::from($this->novaPrioridade);
        $observacao = trim($this->observacao) ?: null;

        $mudouStatus = $novo !== $this->chamado->status;
        $mudouPrioridade = $novaPrioridade !== $this->chamado->prioridade;

        if ($mudouPrioridade) {
            // Reabrindo = o chamado está em estado final e esta mesma ação o coloca de volta em andamento.
            $reabrindo = $this->chamado->status->finalizado() && $novo->emAndamento();
            $this->authorize('alterarPrioridade', [$this->chamado, $reabrindo]);

            // Mudar a prioridade muda o prazo do SLA, então exige justificativa (mínimo de 3 caracteres).
            if (mb_strlen((string) $observacao) < 3) {
                $this->addError('observacao', 'Explique o motivo da mudança de prioridade (mínimo de 3 caracteres).');

                return;
            }
        }

        if (! $mudouStatus && ! $mudouPrioridade && $observacao === null) {
            $this->addError('observacao', 'Mude o status, a prioridade ou escreva uma observação para salvar.');

            return;
        }

        // Ordem importa: primeiro o status (pode reabrir o chamado), depois a prioridade.
        // Com mudança de prioridade, a observação fica no registro dela; senão ficaria repetida no histórico.
        if ($mudouStatus) {
            $servico->mudarStatus($this->chamado, $novo, auth()->user(), $mudouPrioridade ? null : $observacao);
        }

        if ($mudouPrioridade) {
            $prazos = $servico->alterarPrioridade($this->chamado, $novaPrioridade, auth()->user(), $observacao);
            $aviso = 'Prazo recalculado: de '.$prazos['de']->format('d/m/Y H:i').' para '.$prazos['para']->format('d/m/Y H:i').'.';
            session()->flash('sucesso', "Prioridade alterada para {$novaPrioridade->rotulo()}. {$aviso}");
        } elseif ($mudouStatus) {
            session()->flash('sucesso', "Status alterado para {$novo->rotulo()}.");
        } else {
            $servico->registrarObservacao($this->chamado, auth()->user(), $observacao);
            session()->flash('sucesso', 'Observação registrada.');
        }

        $this->observacao = '';
        $this->chamado->refresh();
        $this->novoStatus = $this->chamado->status->value;
        $this->novaPrioridade = $this->chamado->prioridade->value;
    }

    public function atribuirEquipe(ChamadoService $servico): void
    {
        $this->authorize('atribuirEquipe', $this->chamado);

        $this->validate(['equipeId' => ['nullable', 'exists:equipes,id']], ['equipeId.exists' => 'Escolha uma equipe válida.']);

        $equipe = $this->equipeId === '' ? null : Equipe::findOrFail((int) $this->equipeId);

        if ($equipe?->id === $this->chamado->equipe_id) {
            return;
        }

        $servico->atribuirEquipe($this->chamado, $equipe, auth()->user());
        session()->flash('sucesso', $equipe ? "Chamado atribuído à {$equipe->nome}." : 'Equipe removida do chamado.');

        $this->chamado->refresh();
    }

    public function render(CalculadoraSla $sla)
    {
        // Carrega tudo o que a tela precisa de uma vez (sem consultas repetidas dentro do Blade).
        $this->chamado->load(['unidade.empreendimento', 'unidade.cliente', 'categoria', 'equipe', 'vistorias.equipe', 'historico.usuario']);

        // Prévia do prazo: só quando a prioridade escolhida é diferente da atual.
        $previaPrazo = null;
        $prioridadeEscolhida = PrioridadeChamado::tryFrom($this->novaPrioridade);
        if ($prioridadeEscolhida && $prioridadeEscolhida !== $this->chamado->prioridade) {
            $previaPrazo = $sla->prazo($this->chamado->aberto_em, $this->chamado->categoria, $prioridadeEscolhida);
        }

        // O select de prioridade só fica ativo se a Policy permitir (considerando se o status escolhido reabre o chamado).
        $statusEscolhido = StatusChamado::tryFrom($this->novoStatus) ?? $this->chamado->status;
        $reabrindo = $this->chamado->status->finalizado() && $statusEscolhido->emAndamento();

        return view('livewire.chamados.show', [
            'chamado' => $this->chamado,
            'previaPrazo' => $previaPrazo,
            'podeAlterarPrioridade' => auth()->user()->can('alterarPrioridade', [$this->chamado, $reabrindo]),
            'prioridades' => PrioridadeChamado::cases(),
            'statusLista' => StatusChamado::cases(),
            'equipes' => Equipe::orderBy('nome')->get(['id', 'nome', 'regional']),
        ]);
    }
}
