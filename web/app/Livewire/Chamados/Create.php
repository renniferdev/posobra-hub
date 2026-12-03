<?php

namespace App\Livewire\Chamados;

use App\Enums\PrioridadeChamado;
use App\Models\Categoria;
use App\Models\Chamado;
use App\Models\Empreendimento;
use App\Models\Unidade;
use App\Services\Chamados\ChamadoService;
use App\Services\Classificacao\ClassificadorDeChamados;
use App\Services\Sla\CalculadoraSla;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Novo chamado')]
class Create extends Component
{
    // Os <select> enviam texto, por isso os ids são string aqui e viram int só na hora de gravar.
    public string $empreendimentoId = '';

    public string $unidadeId = '';

    public string $categoriaId = '';

    public string $prioridade = 'media';

    public string $descricao = '';

    /** Última sugestão do classificador: ['categoria' => ..., 'prioridade' => ..., 'palavras' => [...]] */
    public ?array $sugestao = null;

    // Se a pessoa mexer na categoria/prioridade, a sugestão automática para de sobrescrever a escolha dela.
    public bool $categoriaManual = false;

    public bool $prioridadeManual = false;

    public function mount(): void
    {
        $this->authorize('create', Chamado::class);
    }

    protected function rules(): array
    {
        return [
            'empreendimentoId' => ['required', Rule::exists('empreendimentos', 'id')->where('ativo', true)],
            // A unidade precisa pertencer ao empreendimento escolhido e estar disponível (ativa, com empreendimento e cliente ativos).
            'unidadeId' => [
                'required',
                fn (string $atributo, mixed $valor, \Closure $falhar) => Unidade::disponiveisParaChamado()
                    ->where('empreendimento_id', (int) $this->empreendimentoId)
                    ->whereKey((int) $valor)->exists() ?: $falhar('Escolha uma opção válida.'),
            ],
            'categoriaId' => ['required', 'exists:categorias,id'],
            'prioridade' => ['required', Rule::enum(PrioridadeChamado::class)],
            'descricao' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Preencha este campo.',
            'exists' => 'Escolha uma opção válida.',
            'descricao.min' => 'Descreva o problema com pelo menos 10 caracteres.',
            'descricao.max' => 'A descrição pode ter no máximo 2000 caracteres.',
        ];
    }

    // ---- "Hooks" do Livewire: métodos updatedX() rodam quando o campo X muda na tela ----

    public function updatedEmpreendimentoId(): void
    {
        $this->unidadeId = ''; // trocou o empreendimento: a unidade escolhida deixa de valer
    }

    public function updatedCategoriaId(): void
    {
        $this->categoriaManual = true;
    }

    public function updatedPrioridade(): void
    {
        $this->prioridadeManual = true;
    }

    /** Roda enquanto a pessoa digita a descrição: pede uma sugestão ao classificador. */
    public function updatedDescricao(ClassificadorDeChamados $classificador): void
    {
        if (mb_strlen(trim($this->descricao)) < 8) {
            $this->sugestao = null;

            return;
        }

        $resultado = $classificador->classificar($this->descricao);

        $this->sugestao = [
            'categoria' => $resultado->categoria,
            'prioridade' => $resultado->prioridade->value,
            'palavras' => $resultado->palavras,
        ];

        if (! $this->categoriaManual && $resultado->categoria) {
            $this->categoriaId = (string) (Categoria::where('nome', $resultado->categoria)->value('id') ?? $this->categoriaId);
        }

        if (! $this->prioridadeManual) {
            $this->prioridade = $resultado->prioridade->value;
        }
    }

    public function salvar(ChamadoService $servico)
    {
        $this->authorize('create', Chamado::class);
        $this->validate();

        $chamado = $servico->abrir(
            unidade: Unidade::findOrFail((int) $this->unidadeId),
            categoria: Categoria::findOrFail((int) $this->categoriaId),
            prioridade: PrioridadeChamado::from($this->prioridade),
            descricao: trim($this->descricao),
            autor: auth()->user(),
        );

        // flash: a mensagem vale só para a próxima tela (a de detalhe do chamado)
        session()->flash('sucesso', "Chamado #{$chamado->id} aberto com sucesso.");

        return $this->redirectRoute('chamados.show', $chamado, navigate: true);
    }

    public function render(CalculadoraSla $sla)
    {
        $unidades = $this->empreendimentoId === ''
            ? collect()
            : Unidade::with('cliente')
                ->disponiveisParaChamado()
                ->where('empreendimento_id', (int) $this->empreendimentoId)
                ->orderBy('bloco')->orderBy('numero')
                ->get();

        // Prévia do prazo, calculada com as mesmas regras que valerão ao salvar.
        $prazoPrevisto = null;
        if ($this->categoriaId !== '' && ($categoria = Categoria::find((int) $this->categoriaId))) {
            $prioridade = PrioridadeChamado::tryFrom($this->prioridade) ?? PrioridadeChamado::Media;
            $prazoPrevisto = [
                'horas' => $sla->horas($categoria, $prioridade),
                'data' => $sla->prazo(now(), $categoria, $prioridade),
            ];
        }

        return view('livewire.chamados.create', [
            'empreendimentos' => Empreendimento::ativos()->orderBy('nome')->get(['id', 'nome']),
            'unidades' => $unidades,
            'unidadeSelecionada' => $unidades->firstWhere('id', (int) $this->unidadeId),
            'categorias' => Categoria::orderBy('nome')->get(),
            'prioridades' => PrioridadeChamado::cases(),
            'prazoPrevisto' => $prazoPrevisto,
        ]);
    }
}
