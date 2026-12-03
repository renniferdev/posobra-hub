<?php

namespace App\Enums;

/** Urgência do chamado. Quanto mais urgente, menor o prazo do SLA. */
enum PrioridadeChamado: string
{
    case Urgente = 'urgente';
    case Alta = 'alta';
    case Media = 'media';
    case Baixa = 'baixa';

    public function rotulo(): string
    {
        return match ($this) {
            self::Urgente => 'Urgente',
            self::Alta => 'Alta',
            self::Media => 'Média',
            self::Baixa => 'Baixa',
        };
    }

    public function classes(): string
    {
        return match ($this) {
            self::Urgente => 'bg-red-50 text-red-700 ring-red-600/20',
            self::Alta => 'bg-orange-50 text-orange-700 ring-orange-600/20',
            self::Media => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Baixa => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }

    /**
     * Quanto do prazo da categoria vale para esta prioridade.
     * Ex.: categoria de 24 h + prioridade urgente (0,5) = 12 h para atender.
     */
    public function multiplicadorSla(): float
    {
        return match ($this) {
            self::Urgente => 0.5,
            self::Alta => 0.75,
            self::Media => 1.0,
            self::Baixa => 1.5,
        };
    }

    /** Quanto maior o número, mais urgente (usado para escolher a maior prioridade de uma lista). */
    public function peso(): int
    {
        return match ($this) {
            self::Urgente => 4,
            self::Alta => 3,
            self::Media => 2,
            self::Baixa => 1,
        };
    }
}
