<?php

namespace App\Livewire\Chamados;

use App\Enums\PrioridadeChamado;
use App\Enums\StatusChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Empreendimento;
use App\Support\DataFiltro;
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

    /** Período de abertura (AAAA-MM-DD). Vêm do painel, que abre esta lista já filtrada. */
    #[Url]
    public string $de = '';

    #[Url]
    public string $ate = '';

    /** Qualquer filtro que muda faz a lista voltar para a página 1. */
    public function updated(string $propriedade): void
    {
        if ($propriedade !== 'page') {
            $this->resetPage();
        }
    }

    public function limparPeriodo(): void
    {
        $this->reset('de', 'ate');
        $this->resetPage();
    }

    public function limparFiltros(): void
    {
        $this->reset('busca', 'status', 'prioridade', 'categoria', 'empreendimento', 'vencidos', 'de', 'ate');
        $this->resetPage();
    }

    /** Texto do período de abertura ("de 01/03/2026 a 10/03/2026"), ou null se não há período válido. */
    private function descricaoDoPeriodo(): ?string
    {
        $de = DataFiltro::analisar($this->de);
        $ate = DataFiltro::analisar($this->ate);

        return match (true) {
            $de && $ate => 'de '.$de->format('d/m/Y').' a '.$ate->format('d/m/Y'),
            (bool) $de => 'a partir de '.$de->format('d/m/Y'),
            (bool) $ate => 'até '.$ate->format('d/m/Y'),
            default => null,
        };
    }

    public function render()
    {
        $chamados = Chamado::query()
            ->visiveisPara(auth()->user()) // o técnico só recebe os da equipe dele
            // Carrega as relações de uma vez (evita o problema "N+1": 1 consulta por linha da tabela)
            ->with(['unidade.empreendimento', 'unidade.cliente', 'categoria', 'equipe'])
            // Todos os filtros ficam no escopo Chamado::filtrar(), o mesmo que o painel usa.
            ->filtrar([
                'busca' => $this->busca,
                'status' => $this->status,
                'prioridade' => $this->prioridade,
                'categoria' => $this->categoria,
                'empreendimento' => $this->empreendimento,
                'vencidos' => $this->vencidos,
                'de' => $this->de,
                'ate' => $this->ate,
            ])
            ->orderByDesc('chamados.aberto_em')
            ->paginate(12);

        return view('livewire.chamados.index', [
            'chamados' => $chamados,
            'statusLista' => StatusChamado::cases(),
            'prioridades' => PrioridadeChamado::cases(),
            'categorias' => Categoria::orderBy('nome')->get(['id', 'nome']),
            'empreendimentos' => Empreendimento::orderBy('nome')->get(['id', 'nome']),
            'periodo' => $this->descricaoDoPeriodo(),
            'filtrando' => $this->busca !== '' || $this->status !== '' || $this->prioridade !== ''
                || $this->categoria !== '' || $this->empreendimento !== '' || $this->vencidos
                || $this->descricaoDoPeriodo() !== null,
        ]);
    }
}
