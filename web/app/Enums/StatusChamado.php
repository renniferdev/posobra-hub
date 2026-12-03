<?php

namespace App\Enums;

/** Situação do chamado ao longo da vida dele. O valor de texto é o que fica gravado na coluna "status". */
enum StatusChamado: string
{
    case Aberto = 'aberto';
    case EmAtendimento = 'em_atendimento';
    case Concluido = 'concluido';
    case Cancelado = 'cancelado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Aberto => 'Aberto',
            self::EmAtendimento => 'Em atendimento',
            self::Concluido => 'Concluído',
            self::Cancelado => 'Cancelado',
        };
    }

    /** Classes do Tailwind do selo (as classes ficam escritas por inteiro para o Tailwind encontrá-las). */
    public function classes(): string
    {
        return match ($this) {
            self::Aberto => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::EmAtendimento => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Concluido => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Cancelado => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }

    /** Cor usada nos gráficos do painel. */
    public function cor(): string
    {
        return match ($this) {
            self::Aberto => '#f59e0b',
            self::EmAtendimento => '#0ea5e9',
            self::Concluido => '#10b981',
            self::Cancelado => '#94a3b8',
        };
    }

    /** Chamado ainda precisa de atendimento? (aberto ou em atendimento) */
    public function emAndamento(): bool
    {
        return in_array($this, [self::Aberto, self::EmAtendimento], true);
    }

    /** Estado final: o chamado foi concluído ou cancelado e não deve mais ser alterado (só reaberto). */
    public function finalizado(): bool
    {
        return ! $this->emAndamento();
    }

    /** @return list<self> */
    public static function emAndamentoLista(): array
    {
        return [self::Aberto, self::EmAtendimento];
    }
}
