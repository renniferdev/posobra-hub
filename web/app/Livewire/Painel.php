<?php

namespace App\Livewire;

use App\Services\Painel\Indicadores;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Painel')]
class Painel extends Component
{
    public function render(Indicadores $indicadores)
    {
        // O Livewire injeta o Indicadores sozinho (injeção de dependência pelo parâmetro do método).
        return view('livewire.painel', [
            'dados' => $indicadores->para(auth()->user()),
        ]);
    }
}
