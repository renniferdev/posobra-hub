<?php

namespace App\Livewire\Auth;

use App\Support\RegrasDeSenha;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Troca de senha. Quando o usuário tem "deve_trocar_senha" (senha provisória), é a única tela que ele acessa. */
#[Layout('components.layouts.app')]
#[Title('Trocar senha')]
class TrocarSenha extends Component
{
    public string $senha_atual = '';

    public string $senha = '';

    public string $senha_confirmation = '';

    protected function rules(): array
    {
        return [
            'senha_atual' => ['required', 'current_password'],
            'senha' => [...RegrasDeSenha::regras(), 'different:senha_atual'],
        ];
    }

    protected function messages(): array
    {
        return RegrasDeSenha::mensagens('senha') + [
            'senha_atual.required' => 'Informe a senha atual.',
            'senha_atual.current_password' => 'A senha atual está incorreta.',
            'senha.different' => 'A nova senha precisa ser diferente da atual.',
        ];
    }

    public function salvar()
    {
        $usuario = Auth::user();

        // Na demo online, os 3 usuários de demonstração têm a senha fixa (a do botão de login), para ninguém
        // trancar o acesso de quem está avaliando o projeto.
        if ($usuario->ehProtegidoNaDemo()) {
            $this->addError('senha_atual', 'Na demonstração, a senha dos usuários de demonstração não pode ser alterada.');

            return;
        }

        $this->validate();
        $usuario->forceFill(['password' => $this->senha, 'deve_trocar_senha' => false])->save();

        // Novo ID de sessão depois de uma mudança de credencial.
        session()->regenerate();
        session()->flash('sucesso', 'Senha alterada com sucesso.');

        return $this->redirect('/painel', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.trocar-senha', ['obrigatoria' => Auth::user()->deve_trocar_senha]);
    }
}
