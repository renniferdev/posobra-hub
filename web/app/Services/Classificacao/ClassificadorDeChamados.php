<?php

namespace App\Services\Classificacao;

/**
 * Contrato da classificação de chamados. Hoje quem cumpre é o ClassificadorPorPalavrasChave (PHP puro).
 * Na semana do serviço Python, basta criar outra classe que implemente esta interface e chame a rota
 * POST /classificar, e trocar a ligação no AppServiceProvider. Nenhuma tela precisa mudar.
 */
interface ClassificadorDeChamados
{
    public function classificar(string $descricao): Classificacao;
}
