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

    public function updatedBusca(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $busca = trim($this->busca);

        $clientes = Cliente::query()
            ->withCount('unidades')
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
