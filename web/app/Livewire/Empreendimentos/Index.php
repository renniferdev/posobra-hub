<?php

namespace App\Livewire\Empreendimentos;

use App\Models\Empreendimento;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Empreendimentos')]
class Index extends Component
{
    // Traz a paginação do Livewire: troca de página sem recarregar a tela.
    use WithPagination;

    // #[Url] guarda a busca na URL (?q=...), então dá para recarregar ou compartilhar o link.
    #[Url(as: 'q')]
    public string $busca = '';

    #[Url(as: 'desativados')]
    public bool $desativados = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Empreendimento::class);
    }

    public function updatedDesativados(): void
    {
        $this->resetPage();
    }

    /** Desativa ou reativa (só o gestor). Nada é apagado: os chamados antigos continuam apontando para o empreendimento. */
    public function alternarAtivo(int $id): void
    {
        $empreendimento = Empreendimento::findOrFail($id);
        $this->authorize('desativar', $empreendimento);

        $empreendimento->update(['ativo' => ! $empreendimento->ativo]);
        session()->now('sucesso', $empreendimento->ativo ? "{$empreendimento->nome} reativado." : "{$empreendimento->nome} desativado. Ele some das opções de novo chamado, e o histórico foi mantido.");
    }

    /** Chamado sempre que a busca muda: volta para a página 1 (senão poderia cair numa página vazia). */
    public function updatedBusca(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $empreendimentos = Empreendimento::query()
            ->withCount('unidades') // traz o total de unidades numa só consulta (evita 1 consulta por linha)
            ->when(! $this->desativados, fn ($q) => $q->ativos())
            ->when($this->busca !== '', function ($query) {
                $termo = '%'.trim($this->busca).'%';
                $query->where(fn ($q) => $q->where('nome', 'like', $termo)->orWhere('cidade', 'like', $termo));
            })
            ->orderBy('nome')
            ->paginate(10);

        return view('livewire.empreendimentos.index', compact('empreendimentos'));
    }
}
