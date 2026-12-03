<?php

use App\Enums\PrioridadeChamado;
use App\Services\Classificacao\ClassificadorPorPalavrasChave;

// Teste "unitário": a classe é PHP puro, não precisa de banco nem do Laravel, então roda em milissegundos.

beforeEach(function () {
    $this->classificador = new ClassificadorPorPalavrasChave;
});

it('sugere categoria e prioridade pelas palavras do texto', function (string $texto, string $categoria, PrioridadeChamado $prioridade) {
    $resultado = $this->classificador->classificar($texto);

    expect($resultado->categoria)->toBe($categoria)
        ->and($resultado->prioridade)->toBe($prioridade);
})->with([
    'infiltração é urgente' => ['Infiltração na parede do quarto depois da chuva.', 'Impermeabilização', PrioridadeChamado::Urgente],
    'vazamento é urgente' => ['Vazamento embaixo da pia da cozinha.', 'Hidráulica', PrioridadeChamado::Urgente],
    'curto é urgente' => ['Ocorreu um curto ao ligar o micro-ondas.', 'Elétrica', PrioridadeChamado::Urgente],
    'tomada sem energia é alta' => ['Tomada da sala sem energia, já testei com outros aparelhos.', 'Elétrica', PrioridadeChamado::Alta],
    'rachadura é alta' => ['Rachadura no teto da sala que aumentou.', 'Fissuras e trincas', PrioridadeChamado::Alta],
    'porta que não fecha é média' => ['A porta do quarto não fecha direito, está raspando no batente.', 'Esquadrias', PrioridadeChamado::Media],
    'piso solto é média' => ['Piso da sala estufado perto da porta.', 'Revestimento e piso', PrioridadeChamado::Media],
    'pintura é baixa' => ['Pintura descascando na parede do corredor.', 'Pintura', PrioridadeChamado::Baixa],
]);

it('ignora acentos, maiúsculas e pontuação', function () {
    $resultado = $this->classificador->classificar('INFILTRAÇÃO!!! na parede...');

    expect($resultado->categoria)->toBe('Impermeabilização')
        ->and($resultado->prioridade)->toBe(PrioridadeChamado::Urgente);
});

it('fica com a maior prioridade quando há palavras de níveis diferentes', function () {
    // "pintura" (baixa) + "vazamento" (urgente) = urgente
    $resultado = $this->classificador->classificar('Pintura estragada por causa de um vazamento no teto.');

    expect($resultado->prioridade)->toBe(PrioridadeChamado::Urgente);
});

it('devolve prioridade média e nenhuma categoria quando não reconhece nada', function () {
    $resultado = $this->classificador->classificar('Preciso de ajuda com uma coisa estranha.');

    expect($resultado->categoria)->toBeNull()
        ->and($resultado->prioridade)->toBe(PrioridadeChamado::Media)
        ->and($resultado->palavras)->toBe([]);
});

it('informa quais palavras motivaram a sugestão', function () {
    $resultado = $this->classificador->classificar('Vazamento no chuveiro do banheiro.');

    expect($resultado->palavras)->toContain('vazamento')->toContain('chuveiro');
});

it('não confunde trecho no meio de outra palavra', function () {
    // "luz" só vale no INÍCIO da palavra: "peluzinho" não é problema elétrico.
    expect($this->classificador->classificar('O peluzinho do cachorro está na sala.')->categoria)->toBeNull();
});
