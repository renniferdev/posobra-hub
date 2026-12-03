<?php

namespace App\Livewire\Usuarios;

use App\Models\AuditoriaUsuario;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Log de auditoria: quem fez o quê, em quem e quando (criação, perfil, senha, desativação). */
#[Layout('components.layouts.app')]
#[Title('Auditoria de usuários')]
class Auditoria extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function render()
    {
        return view('livewire.usuarios.auditoria', [
            'registros' => AuditoriaUsuario::with(['ator', 'alvo'])->latest('created_at')->latest('id')->paginate(15),
        ]);
    }
}
