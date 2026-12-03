<?php

namespace App\Livewire\Usuarios;

use App\Enums\Perfil;
use App\Exceptions\RegraDeUsuarioException;
use App\Models\Equipe;
use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Usuários')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $busca = '';

    #[Url]
    public string $perfil = '';

    #[Url]
    public string $equipe = '';

    // ativos (padrão) | desativados | todos
    #[Url]
    public string $situacao = 'ativos';

    // Janela de confirmação da desativação (precisa do motivo).
    public ?int $desativandoId = null;

    public string $motivo = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updated(string $campo): void
    {
        if (in_array($campo, ['busca', 'perfil', 'equipe', 'situacao'], true)) {
            $this->resetPage();
        }
    }

    public function pedirDesativacao(int $id): void
    {
        $this->authorize('desativar', User::findOrFail($id));

        $this->reset('motivo');
        $this->resetErrorBag();
        $this->desativandoId = $id;
    }

    public function cancelarDesativacao(): void
    {
        $this->reset('desativandoId', 'motivo');
        $this->resetErrorBag();
    }

    public function confirmarDesativacao(UsuarioService $servico): void
    {
        $alvo = User::findOrFail($this->desativandoId);
        $this->authorize('desativar', $alvo);

        $this->validate(
            ['motivo' => ['required', 'string', 'min:5', 'max:500']],
            ['motivo.required' => 'Informe o motivo da desativação.', 'motivo.min' => 'Descreva o motivo com pelo menos 5 caracteres.', 'motivo.max' => 'O motivo pode ter no máximo 500 caracteres.'],
        );

        try {
            $servico->desativar(auth()->user(), $alvo, trim($this->motivo));
            session()->now('sucesso', "Usuário {$alvo->name} desativado. O histórico dos chamados foi mantido e as sessões dele foram encerradas.");
        } catch (RegraDeUsuarioException $e) {
            session()->now('erro', $e->getMessage());
        }

        $this->cancelarDesativacao();
    }

    public function reativar(int $id, UsuarioService $servico): void
    {
        $alvo = User::findOrFail($id);
        $this->authorize('desativar', $alvo);

        try {
            $servico->reativar(auth()->user(), $alvo);
            session()->now('sucesso', "Usuário {$alvo->name} reativado.");
        } catch (RegraDeUsuarioException $e) {
            session()->now('erro', $e->getMessage());
        }
    }

    public function render()
    {
        $busca = trim($this->busca);

        $usuarios = User::query()
            ->with(['equipe', 'desativadoPor'])
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$busca}%")->orWhere('email', 'like', "%{$busca}%")))
            ->when($this->perfil !== '', fn ($q) => $q->where('perfil', $this->perfil))
            ->when($this->equipe !== '', fn ($q) => $q->where('equipe_id', (int) $this->equipe))
            ->when($this->situacao === 'ativos', fn ($q) => $q->where('ativo', true))
            ->when($this->situacao === 'desativados', fn ($q) => $q->where('ativo', false))
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.usuarios.index', [
            'usuarios' => $usuarios,
            'perfis' => Perfil::cases(),
            'equipes' => Equipe::orderBy('nome')->get(),
        ]);
    }
}
