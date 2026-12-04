<?php

namespace App\Livewire;

use App\Models\Empreendimento;
use App\Services\Painel\FiltroPainel;
use App\Services\Painel\Indicadores;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Painel')]
class Painel extends Component
{
    // Os filtros vão para a URL (?periodo=30&empreendimento=2): dá para recarregar ou compartilhar o link.
    // Tudo é validado no servidor por FiltroPainel; valor estranho vira "sem filtro".
    #[Url]
    public string $periodo = '';

    #[Url]
    public string $de = '';

    #[Url]
    public string $ate = '';

    #[Url]
    public string $empreendimento = '';

    /** Trocar para 7, 30 ou 90 dias apaga as datas do período personalizado. */
    public function updatedPeriodo(): void
    {
        if ($this->periodo !== 'personalizado') {
            $this->reset('de', 'ate');
        }
    }

    public function limparFiltros(): void
    {
        $this->reset('periodo', 'de', 'ate', 'empreendimento');
    }

    public function render(Indicadores $indicadores)
    {
        $filtro = FiltroPainel::criar($this->periodo, $this->de, $this->ate, $this->empreendimento);

        // O Livewire injeta o Indicadores sozinho (injeção de dependência pelo parâmetro do método).
        return view('livewire.painel', [
            'filtro' => $filtro,
            'dados' => $indicadores->para(auth()->user(), $filtro),
            'empreendimentos' => Empreendimento::orderBy('nome')->get(['id', 'nome']),
            'filtrando' => $filtro->temPeriodo() || $filtro->empreendimento !== null,
        ]);
    }
}
