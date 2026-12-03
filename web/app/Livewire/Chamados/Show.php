<?php

namespace App\Livewire\Chamados;

use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Services\Chamados\ChamadoService;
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

    public string $observacao = '';

    public string $equipeId = '';

    public function mount(Chamado $chamado): void
    {
        // Se o usuário não pode ver este chamado (ex.: técnico de outra equipe), o Laravel responde 403.
        $this->authorize('view', $chamado);

        $this->chamado = $chamado;
        $this->novoStatus = $chamado->status->value;
        $this->equipeId = (string) ($chamado->equipe_id ?? '');
    }

    /** Muda o status e/ou registra uma observação (o "atualizar atendimento"). */
    public function atualizar(ChamadoService $servico): void
    {
        $this->authorize('atualizar', $this->chamado);

        $this->validate([
            'novoStatus' => ['required', Rule::enum(StatusChamado::class)],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ], [
            'novoStatus.*' => 'Escolha um status válido.',
            'observacao.max' => 'A observação pode ter no máximo 1000 caracteres.',
        ]);

        $novo = StatusChamado::from($this->novoStatus);
        $observacao = trim($this->observacao) ?: null;

        if ($novo === $this->chamado->status && $observacao === null) {
            $this->addError('observacao', 'Mude o status ou escreva uma observação para salvar.');

            return;
        }

        if ($novo !== $this->chamado->status) {
            $servico->mudarStatus($this->chamado, $novo, auth()->user(), $observacao);
            session()->flash('sucesso', "Status alterado para {$novo->rotulo()}.");
        } else {
            $servico->registrarObservacao($this->chamado, auth()->user(), $observacao);
            session()->flash('sucesso', 'Observação registrada.');
        }

        $this->observacao = '';
        $this->chamado->refresh();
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

    public function render()
    {
        // Carrega tudo o que a tela precisa de uma vez (sem consultas repetidas dentro do Blade).
        $this->chamado->load(['unidade.empreendimento', 'unidade.cliente', 'categoria', 'equipe', 'vistorias.equipe', 'historico.usuario']);

        return view('livewire.chamados.show', [
            'chamado' => $this->chamado,
            'statusLista' => StatusChamado::cases(),
            'equipes' => Equipe::orderBy('nome')->get(['id', 'nome', 'regional']),
        ]);
    }
}
