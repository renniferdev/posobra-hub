<?php

namespace App\Livewire\Clientes;

use App\Models\Cliente;
use App\Rules\Cpf;
use App\Support\Texto;
use Closure;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Cadastro e edição de cliente (a mesma tela serve para os dois: sem $cliente = novo). */
#[Layout('components.layouts.app')]
class Form extends Component
{
    public ?Cliente $cliente = null;

    public string $nome = '';

    public string $cpf = '';

    public string $email = '';

    public string $telefone = '';

    public function mount(?Cliente $cliente = null): void
    {
        if ($cliente?->exists) {
            $this->authorize('update', $cliente);

            $this->cliente = $cliente;
            $this->nome = $cliente->nome;
            $this->cpf = $cliente->cpf_formatado;
            $this->email = $cliente->email;
            $this->telefone = $cliente->telefone_formatado;
        } else {
            $this->authorize('create', Cliente::class);
        }
    }

    protected function rules(): array
    {
        $id = $this->cliente?->id;

        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'cpf' => [
                'required',
                new Cpf,
                // O CPF é gravado só com dígitos, então a checagem de duplicidade também ignora a máscara.
                function (string $atributo, mixed $valor, Closure $falhar) use ($id) {
                    $existe = Cliente::where('cpf', Texto::digitos($valor))->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
                    if ($existe) {
                        $falhar('Já existe um cliente com este CPF.');
                    }
                },
            ],
            'email' => ['required', 'email', 'max:150', Rule::unique('clientes', 'email')->ignore($id)],
            'telefone' => [
                'required',
                function (string $atributo, mixed $valor, Closure $falhar) {
                    $d = Texto::digitos($valor);
                    // 10 dígitos (fixo) ou 11 (celular), com DDD entre 11 e 99.
                    if (! in_array(strlen($d), [10, 11], true) || (int) substr($d, 0, 2) < 11) {
                        $falhar('Informe o telefone com DDD, por exemplo (31) 91234-5678.');
                    }
                },
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Preencha este campo.',
            'nome.min' => 'O nome precisa ter pelo menos 3 caracteres.',
            'max' => 'Texto longo demais (máximo de :max caracteres).',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Já existe um cliente com este e-mail.',
        ];
    }

    public function salvar()
    {
        $this->email = mb_strtolower(trim($this->email));

        if ($this->cliente) {
            $this->authorize('update', $this->cliente);
        } else {
            $this->authorize('create', Cliente::class);
        }

        $dados = $this->validate();

        if ($this->cliente) {
            $this->cliente->update($dados);
            $mensagem = 'Cliente atualizado com sucesso.';
        } else {
            Cliente::create($dados);
            $mensagem = 'Cliente cadastrado com sucesso.';
        }

        session()->flash('sucesso', $mensagem);

        return $this->redirectRoute('clientes.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.clientes.form', ['titulo' => $this->cliente ? 'Editar cliente' : 'Novo cliente'])
            ->title($this->cliente ? 'Editar cliente' : 'Novo cliente');
    }
}
