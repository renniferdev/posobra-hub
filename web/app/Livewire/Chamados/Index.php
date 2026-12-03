<?php

namespace App\Livewire\Chamados;

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Empreendimento;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Chamados')]
class Index extends Component
{
    use WithPagination;

    // Cada filtro vai para a URL (?status=aberto&vencidos=1...): dá para recarregar a página ou copiar o link.
    #[Url(as: 'q')]
    public string $busca = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $prioridade = '';

    #[Url]
    public string $categoria = '';

    #[Url]
    public string $empreendimento = '';

    #[Url]
    public bool $vencidos = false;

    /** Qualquer filtro que muda faz a lista voltar para a página 1. */
    public function updated(string $propriedade): void
    {
        if ($propriedade !== 'page') {
            $this->resetPage();
        }
    }

    public function limparFiltros(): void
    {
        $this->reset('busca', 'status', 'prioridade', 'categoria', 'empreendimento', 'vencidos');
        $this->resetPage();
    }

    public function render()
    {
        $busca = trim($this->busca);

        $chamados = Chamado::query()
            ->visiveisPara(auth()->user()) // o técnico só recebe os da equipe dele
            // Carrega as relações de uma vez (evita o problema "N+1": 1 consulta por linha da tabela)
            ->with(['unidade.empreendimento', 'unidade.cliente', 'categoria', 'equipe'])
            ->when($busca !== '', function ($query) use ($busca) {
                $query->where(function ($q) use ($busca) {
                    $q->where('chamados.descricao', 'like', "%{$busca}%")
                        ->orWhereHas('unidade.cliente', fn ($c) => $c->where('nome', 'like', "%{$busca}%"));

                    // Digitar só números também procura pelo número do chamado.
                    if (ctype_digit(ltrim($busca, '#'))) {
                        $q->orWhere('chamados.id', (int) ltrim($busca, '#'));
                    }
                });
            })
            ->when($this->status !== '', fn ($q) => $q->where('chamados.status', $this->status))
            ->when($this->prioridade !== '', fn ($q) => $q->where('chamados.prioridade', $this->prioridade))
            ->when($this->categoria !== '', fn ($q) => $q->where('chamados.categoria_id', (int) $this->categoria))
            ->when($this->empreendimento !== '', fn ($q) => $q->whereHas('unidade', fn ($u) => $u->where('empreendimento_id', (int) $this->empreendimento)))
            ->when($this->vencidos, fn ($q) => $q->vencidos())
            ->orderByDesc('chamados.aberto_em')
            ->paginate(12);

        return view('livewire.chamados.index', [
            'chamados' => $chamados,
            'statusLista' => StatusChamado::cases(),
            'prioridades' => PrioridadeChamado::cases(),
            'categorias' => Categoria::orderBy('nome')->get(['id', 'nome']),
            'empreendimentos' => Empreendimento::orderBy('nome')->get(['id', 'nome']),
            'filtrando' => $this->busca !== '' || $this->status !== '' || $this->prioridade !== ''
                || $this->categoria !== '' || $this->empreendimento !== '' || $this->vencidos,
        ]);
    }
}
