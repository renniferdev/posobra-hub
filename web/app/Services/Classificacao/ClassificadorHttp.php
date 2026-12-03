<?php

namespace App\Services\Classificacao;

use App\Enums\PrioridadeChamado;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Classificação pelo serviço Python (POST /classificar), com plano B.
 *
 * O plano gratuito do Render "dorme" o serviço Python depois de alguns minutos sem acesso, e acordar leva
 * dezenas de segundos. Por isso o tempo limite é curto: se o serviço estiver fora, dormindo, lento ou
 * devolver algo estranho, usamos o classificador em PHP e o usuário nem percebe. Nunca lança erro.
 */
class ClassificadorHttp implements ClassificadorDeChamados
{
    public function __construct(
        private readonly ClassificadorDeChamados $reserva,
        private readonly string $url,
        private readonly float $timeout = 2.0,
    ) {}

    public function classificar(string $descricao): Classificacao
    {
        try {
            $resposta = Http::timeout($this->timeout)->connectTimeout(max(0.5, $this->timeout / 2))->acceptJson()
                ->post(rtrim($this->url, '/').'/classificar', ['descricao' => mb_substr($descricao, 0, 2000)]);

            $dados = $resposta->throw()->json();

            $prioridade = PrioridadeChamado::tryFrom((string) ($dados['prioridade'] ?? ''));
            $categoria = $dados['categoria'] ?? null;

            if ($prioridade === null || ! (is_string($categoria) || $categoria === null) || ! is_array($dados['palavras'] ?? null)) {
                return $this->reserva->classificar($descricao);
            }

            return new Classificacao($categoria, $prioridade, array_values(array_map('strval', $dados['palavras'])));
        } catch (Throwable) {
            return $this->reserva->classificar($descricao);
        }
    }
}
