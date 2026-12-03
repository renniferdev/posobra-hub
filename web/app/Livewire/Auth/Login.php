<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Entrar')]
class Login extends Component
{
    #[Validate('required|email', message: [
        'required' => 'Informe o e-mail.',
        'email' => 'Informe um e-mail válido.',
    ])]
    public string $email = '';

    #[Validate('required', message: 'Informe a senha.')]
    public string $password = '';

    public bool $lembrar = false;

    /** Atalho da demonstração: preenche o formulário com um dos usuários fictícios. */
    public function preencher(string $email): void
    {
        abort_unless(config('app.demo'), 404);

        $this->email = $email;
        $this->password = 'demo1234';
    }

    public function entrar()
    {
        $this->validate();

        // Limite de tentativas por e-mail + IP, para dificultar tentativa e erro de senha.
        $chave = Str::lower($this->email).'|'.request()->ip();

        // Na demo pública há também um limite por IP, para não dar para varrer e-mails trocando o campo.
        $chaveIp = 'login-ip|'.request()->ip();
        if (config('app.demo') && RateLimiter::tooManyAttempts($chaveIp, (int) config('demo.limite_logins_por_ip'))) {
            $this->addError('email', 'Muitas tentativas de login deste endereço. Tente de novo em '.RateLimiter::availableIn($chaveIp).' segundos.');

            return;
        }

        if (RateLimiter::tooManyAttempts($chave, 5)) {
            $segundos = RateLimiter::availableIn($chave);
            $this->addError('email', "Muitas tentativas. Tente de novo em {$segundos} segundos.");

            return;
        }

        // "ativo" => true: usuário desativado nunca entra, mesmo com a senha certa.
        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password, 'ativo' => true], $this->lembrar)) {
            RateLimiter::hit($chave);
            RateLimiter::hit($chaveIp, 600);

            // Só revela que a conta está desativada para quem acertou a senha (não ajuda a descobrir contas).
            $mensagem = Auth::validate(['email' => $this->email, 'password' => $this->password]) === false
                ? 'E-mail ou senha incorretos.'
                : 'Este usuário está desativado. Procure um gestor.';
            $this->addError('email', $mensagem);

            return;
        }

        RateLimiter::clear($chave);
        // Gera um novo ID de sessão depois do login (protege contra "session fixation").
        session()->regenerate();

        return $this->redirectIntended('/painel', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
