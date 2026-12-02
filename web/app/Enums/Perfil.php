<?php

namespace App\Enums;

/**
 * Os 3 perfis de acesso do sistema. O valor de texto é o que fica gravado
 * na coluna "perfil" da tabela users.
 */
enum Perfil: string
{
    case Gestor = 'gestor';
    case Atendente = 'atendente';
    case Tecnico = 'tecnico';

    /** Nome para mostrar na tela. */
    public function rotulo(): string
    {
        return match ($this) {
            self::Gestor => 'Gestor',
            self::Atendente => 'Atendente',
            self::Tecnico => 'Técnico',
        };
    }
}
