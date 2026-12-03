<?php

namespace App\Livewire\Empreendimentos;

use App\Models\Cliente;
use App\Models\Empreendimento;
use App\Models\Unidade;
use Closure;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Detalhe do empreendimento: dados, unidades (com o cliente dono de cada uma) e o cadastro das unidades.
 * Gestor cadastra, edita e desativa unidades; o atendente só visualiza (Policies).
 */
#[Layout('components.layouts.app')]
#[Title('Empreendimento')]
class Show extends Component
{
    use WithPagination;

    public Empreendimento $empreendimento;

    #[Url(as: 'desativadas')]
    public bool $desativadas = false;

    // Formulário de unidade (novo ou edição, no próprio detalhe)
    public bool $formAberto = false;

    public ?int $unidadeEditandoId = null;

    public string $bloco = '';

    public string $numero = '';

    public string $clienteId = '';

    public function mount(Empreendimento $empreendimento): void
    {
        $this->authorize('view', $empreendimento);

        $this->empreendimento = $empreendimento;
    }

    public function updatedDesativadas(): void
    {
        $this->resetPage();
    }

    public function novaUnidade(): void
    {
        $this->authorize('create', Unidade::class);

        $this->reset('unidadeEditandoId', 'bloco', 'numero', 'clienteId');
        $this->resetValidation();
        $this->formAberto = true;
    }

    public function editarUnidade(int $id): void
    {
        $unidade = $this->unidade($id);
        $this->authorize('update', $unidade);

        $this->unidadeEditandoId = $unidade->id;
        $this->bloco = $unidade->bloco;
        $this->numero = $unidade->numero;
        $this->clienteId = (string) ($unidade->cliente_id ?? '');
        $this->resetValidation();
        $this->formAberto = true;
    }

    public function cancelar(): void
    {
        $this->reset('formAberto', 'unidadeEditandoId', 'bloco', 'numero', 'clienteId');
        $this->resetValidation();
    }

    protected function rules(): array
    {
        $atual = $this->unidadeEditandoId ? $this->unidade($this->unidadeEditandoId) : null;

        return [
            'bloco' => ['required', 'string', 'max:10'],
            'numero' => [
                'required', 'string', 'max:10',
                // Não pode repetir bloco + número dentro do mesmo empreendimento.
                Rule::unique('unidades', 'numero')
                    ->where('empreendimento_id', $this->empreendimento->id)
                    ->where('bloco', trim($this->bloco))
                    ->ignore($this->unidadeEditandoId),
            ],
            'clienteId' => [
                'nullable',
                function (string $atributo, mixed $valor, Closure $falhar) use ($atual) {
                    if ($valor === '' || $valor === null) {
                        return;
                    }
                    // Só clientes ativos podem ser associados (o dono atual, mesmo desativado, pode continuar).
                    $ok = Cliente::whereKey((int) $valor)
                        ->where(fn ($q) => $q->where('ativo', true)->orWhere('id', $atual?->cliente_id))
                        ->exists();
                    if (! $ok) {
                        $falhar('Escolha um cliente ativo da lista.');
                    }
                },
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Preencha este campo.',
            'max' => 'Máximo de :max caracteres.',
            'numero.unique' => 'Já existe uma unidade com este bloco e número neste empreendimento.',
        ];
    }

    public function salvarUnidade(): void
    {
        $this->bloco = trim($this->bloco);
        $this->numero = trim($this->numero);

        if ($this->unidadeEditandoId) {
            $unidade = $this->unidade($this->unidadeEditandoId);
            $this->authorize('update', $unidade);
        } else {
            $this->authorize('create', Unidade::class);
        }

        $this->validate();

        $dados = [
            'bloco' => $this->bloco,
            'numero' => $this->numero,
            'cliente_id' => $this->clienteId === '' ? null : (int) $this->clienteId,
        ];

        if (isset($unidade)) {
            $unidade->update($dados);
            session()->now('sucesso', 'Unidade atualizada com sucesso.');
        } else {
            $this->empreendimento->unidades()->create($dados);
            session()->now('sucesso', 'Unidade cadastrada com sucesso.');
        }

        $this->cancelar();
    }

    /** Desativa ou reativa a unidade (nunca exclui: ela pode ter chamados). */
    public function alternarAtivo(int $id): void
    {
        $unidade = $this->unidade($id);
        $this->authorize('desativar', $unidade);

        $unidade->update(['ativo' => ! $unidade->ativo]);
        session()->now('sucesso', $unidade->ativo ? 'Unidade reativada.' : 'Unidade desativada. Os chamados dela continuam no histórico.');
    }

    /** Busca a unidade só dentro deste empreendimento (um id de outro empreendimento dá 404). */
    private function unidade(int $id): Unidade
    {
        return $this->empreendimento->unidades()->findOrFail($id);
    }

    public function render()
    {
        $unidades = $this->empreendimento->unidades()
            ->with('cliente')
            ->withCount('chamados')
            ->when(! $this->desativadas, fn ($q) => $q->where('ativo', true))
            ->orderBy('bloco')->orderBy('numero')
            ->paginate(12);

        return view('livewire.empreendimentos.show', [
            'unidades' => $unidades,
            // Para escolher o dono: clientes ativos (mais o dono atual, se ele tiver sido desativado).
            'clientes' => $this->formAberto
                ? Cliente::where(fn ($q) => $q->where('ativo', true)
                    ->when($this->unidadeEditandoId, fn ($q2) => $q2->orWhereIn('id', Unidade::whereKey($this->unidadeEditandoId)->select('cliente_id'))))
                    ->orderBy('nome')->get(['id', 'nome', 'ativo'])
                : collect(),
        ]);
    }
}
