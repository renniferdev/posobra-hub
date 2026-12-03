<?php

namespace App\Enums;

/** Como o chamado está em relação ao prazo (SLA). Não é gravada no banco: é calculada na hora. */
enum SlaSituacao: string
{
    case NoPrazo = 'no_prazo';
    case Vencendo = 'vencendo';
    case Vencido = 'vencido';
    case ConcluidoNoPrazo = 'concluido_no_prazo';
    case ConcluidoComAtraso = 'concluido_com_atraso';

    public function rotulo(): string
    {
        return match ($this) {
            self::NoPrazo => 'No prazo',
            self::Vencendo => 'Vencendo',
            self::Vencido => 'Vencido',
            self::ConcluidoNoPrazo => 'Concluído no prazo',
            self::ConcluidoComAtraso => 'Concluído com atraso',
        };
    }

    public function classes(): string
    {
        return match ($this) {
            self::NoPrazo, self::ConcluidoNoPrazo => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Vencendo => 'bg-amber-50 text-amber-800 ring-amber-600/30',
            self::Vencido, self::ConcluidoComAtraso => 'bg-red-50 text-red-700 ring-red-600/20',
        };
    }
}
