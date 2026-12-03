<?php

namespace App\Livewire\Clientes;

use App\Models\Cliente;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Clientes')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $busca = '';

    // "Mostrar desativados": por padrão a lista só traz clientes ativos.
    #[Url(as: 'desativados')]
    public bool $desativados = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Cliente::class);
    }

    public function updatedBusca(): void
    {
        $this->resetPage();
    }

    public function updatedDesativados(): void
    {
        $this->resetPage();
    }

    /** Desativa ou reativa (só o gestor, pela Policy). O cliente nunca é apagado: ele continua ligado aos chamados antigos. */
    public function alternarAtivo(int $id): void
    {
        $cliente = Cliente::findOrFail($id);
        $this->authorize('desativar', $cliente);

        $cliente->update(['ativo' => ! $cliente->ativo]);
        session()->now('sucesso', $cliente->ativo ? "Cliente {$cliente->nome} reativado." : "Cliente {$cliente->nome} desativado. O histórico dos chamados foi mantido.");
    }

    public function render()
    {
        $busca = trim($this->busca);

        $clientes = Cliente::query()
            ->withCount('unidades')
            ->when(! $this->desativados, fn ($q) => $q->ativos())
            ->when($busca !== '', function ($query) use ($busca) {
                // O CPF é gravado só com dígitos, então "393.458" é limpo para "393458" antes de buscar.
                $digitos = preg_replace('/\D/', '', $busca);

                $query->where(function ($q) use ($busca, $digitos) {
                    $q->where('nome', 'like', "%{$busca}%")
                        ->orWhere('email', 'like', "%{$busca}%");

                    if ($digitos !== '') {
                        $q->orWhere('cpf', 'like', "%{$digitos}%");
                    }
                });
            })
            ->orderBy('nome')
            ->paginate(10);

        return view('livewire.clientes.index', compact('clientes'));
    }
}
