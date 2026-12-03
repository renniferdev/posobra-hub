<?php

namespace App\Livewire\Empreendimentos;

use App\Models\Empreendimento;
use App\Support\Estados;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Cadastro e edição de empreendimento (só o gestor; o atendente recebe 403 pela Policy). */
#[Layout('components.layouts.app')]
class Form extends Component
{
    public ?Empreendimento $empreendimento = null;

    public string $nome = '';

    public string $cidade = '';

    public string $uf = '';

    public string $data_entrega = '';

    public function mount(?Empreendimento $empreendimento = null): void
    {
        if ($empreendimento?->exists) {
            $this->authorize('update', $empreendimento);

            $this->empreendimento = $empreendimento;
            $this->nome = $empreendimento->nome;
            $this->cidade = $empreendimento->cidade;
            $this->uf = $empreendimento->uf;
            $this->data_entrega = $empreendimento->data_entrega->format('Y-m-d');
        } else {
            $this->authorize('create', Empreendimento::class);
        }
    }

    protected function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'cidade' => ['required', 'string', 'min:2', 'max:100'],
            'uf' => ['required', Rule::in(Estados::SIGLAS)],
            'data_entrega' => ['required', 'date'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Preencha este campo.',
            'nome.min' => 'O nome precisa ter pelo menos 3 caracteres.',
            'cidade.min' => 'Informe a cidade.',
            'max' => 'Texto longo demais (máximo de :max caracteres).',
            'uf.in' => 'Escolha uma UF válida.',
            'data_entrega.date' => 'Informe uma data válida.',
        ];
    }

    public function salvar()
    {
        $this->uf = mb_strtoupper(trim($this->uf));

        if ($this->empreendimento) {
            $this->authorize('update', $this->empreendimento);
        } else {
            $this->authorize('create', Empreendimento::class);
        }

        $dados = $this->validate();

        if ($this->empreendimento) {
            $this->empreendimento->update($dados);
            $mensagem = 'Empreendimento atualizado com sucesso.';
            $empreendimento = $this->empreendimento;
        } else {
            $empreendimento = Empreendimento::create($dados);
            $mensagem = 'Empreendimento cadastrado. Agora cadastre as unidades.';
        }

        session()->flash('sucesso', $mensagem);

        return $this->redirectRoute('empreendimentos.show', $empreendimento, navigate: true);
    }

    public function render()
    {
        return view('livewire.empreendimentos.form', ['estados' => Estados::SIGLAS])
            ->title($this->empreendimento ? 'Editar empreendimento' : 'Novo empreendimento');
    }
}
