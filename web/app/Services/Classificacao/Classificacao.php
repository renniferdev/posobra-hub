<?php

namespace App\Services\Classificacao;

use App\Enums\PrioridadeChamado;

/** Resultado de uma classificação: o que foi sugerido e por quê. Objeto imutável (readonly). */
final readonly class Classificacao
{
    /**
     * @param  string|null  $categoria  nome da categoria sugerida (null se nada foi reconhecido)
     * @param  list<string>  $palavras  palavras do texto que motivaram a sugestão
     */
    public function __construct(
        public ?string $categoria,
        public PrioridadeChamado $prioridade,
        public array $palavras = [],
    ) {}
}
