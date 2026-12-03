<?php

namespace App\Livewire\Usuarios;

use App\Enums\Perfil;
use App\Exceptions\RegraDeUsuarioException;
use App\Models\Equipe;
use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use App\Support\RegrasDeSenha;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Cadastro e edição de usuário (sem $usuario = novo). Na edição, também redefine a senha. */
#[Layout('components.layouts.app')]
class Form extends Component
{
    public ?User $usuario = null;

    public string $name = '';

    public string $email = '';

    public string $perfil = '';

    public string $equipeId = '';

    // Senha inicial (só ao criar). O "_confirmation" é o nome que a regra "confirmed" procura.
    public string $senha = '';

    public string $senha_confirmation = '';

    // Redefinição de senha (só ao editar).
    public string $nova_senha = '';

    public string $nova_senha_confirmation = '';

    public function mount(?User $usuario = null): void
    {
        if ($usuario?->exists) {
            $this->authorize('update', $usuario);

            $this->usuario = $usuario;
            $this->name = $usuario->name;
            $this->email = $usuario->email;
            $this->perfil = $usuario->perfil->value;
            $this->equipeId = (string) ($usuario->equipe_id ?? '');
        } else {
            $this->authorize('create', User::class);
            $this->perfil = Perfil::Atendente->value;
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->usuario?->id)],
            'perfil' => ['required', Rule::enum(Perfil::class)],
            // Técnico precisa de equipe; para os outros perfis ela é opcional.
            'equipeId' => [Rule::requiredIf(fn () => $this->perfil === Perfil::Tecnico->value), 'nullable', 'exists:equipes,id'],
            'senha' => $this->usuario ? ['nullable'] : RegrasDeSenha::regras(),
        ];
    }

    protected function messages(): array
    {
        return RegrasDeSenha::mensagens('senha') + [
            'name.required' => 'Preencha este campo.',
            'name.min' => 'Informe o nome completo (mínimo de 3 letras).',
            'email.required' => 'Preencha este campo.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Já existe um usuário com este e-mail.',
            'perfil.required' => 'Escolha o perfil.',
            'perfil.enum' => 'Escolha um perfil válido.',
            'equipeId.required' => 'Escolha a equipe do técnico.',
            'equipeId.exists' => 'Escolha uma equipe válida.',
        ];
    }

    public function salvar(UsuarioService $servico)
    {
        $this->authorize($this->usuario ? 'update' : 'create', $this->usuario ?? User::class);
        $this->validate();

        $dados = [
            'name' => trim($this->name),
            'email' => $this->email,
            'perfil' => Perfil::from($this->perfil),
            'equipe_id' => $this->equipeId !== '' ? (int) $this->equipeId : null,
        ];

        try {
            if ($this->usuario) {
                $servico->atualizar(auth()->user(), $this->usuario, $dados);
                session()->flash('sucesso', 'Usuário atualizado com sucesso.');
            } else {
                $servico->criar(auth()->user(), $dados + ['senha' => $this->senha]);
                session()->flash('sucesso', 'Usuário criado com sucesso. No primeiro acesso ele será obrigado a trocar a senha.');
            }
        } catch (RegraDeUsuarioException $e) {
            $this->addError('geral', $e->getMessage());

            return;
        }

        return $this->redirect(route('usuarios.index'), navigate: true);
    }

    public function redefinirSenha(UsuarioService $servico): void
    {
        abort_unless($this->usuario, 404);
        $this->authorize('update', $this->usuario);

        $this->validate(
            ['nova_senha' => RegrasDeSenha::regras()],
            RegrasDeSenha::mensagens('nova_senha'),
        );

        try {
            $servico->redefinirSenha(auth()->user(), $this->usuario, $this->nova_senha);
        } catch (RegraDeUsuarioException $e) {
            $this->addError('geral', $e->getMessage());

            return;
        }

        // A senha nunca volta para a tela depois de salva.
        $this->reset('nova_senha', 'nova_senha_confirmation');
        session()->now('sucesso', 'Senha redefinida. O usuário será obrigado a trocá-la no próximo login e as sessões dele foram encerradas.');
    }

    public function render()
    {
        return view('livewire.usuarios.form', [
            'perfis' => Perfil::cases(),
            'equipes' => Equipe::orderBy('nome')->get(),
            'titulo' => $this->usuario ? 'Editar usuário' : 'Novo usuário',
            'ehEuMesmo' => $this->usuario?->is(auth()->user()) ?? false,
        ])->title($this->usuario ? 'Editar usuário' : 'Novo usuário');
    }
}
