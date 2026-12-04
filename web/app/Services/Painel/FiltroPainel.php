<?php

namespace App\Services\Painel;

use App\Support\DataFiltro;
use Carbon\CarbonImmutable;

/**
 * Filtros do painel (período de abertura e empreendimento), já validados.
 *
 * Os valores chegam da URL, então tudo é tratado como "não confiável": período fora da lista, data inválida ou
 * empreendimento que não é número simplesmente são ignorados. O mesmo objeto gera os parâmetros usados para abrir
 * a lista de Chamados já filtrada, assim o número do painel e a lista sempre batem.
 */
final class FiltroPainel
{
    public const PERIODOS = ['7' => 'Últimos 7 dias', '30' => 'Últimos 30 dias', '90' => 'Últimos 90 dias', 'personalizado' => 'Personalizado'];

    public function __construct(
        public readonly string $periodo = '',
        public readonly ?CarbonImmutable $de = null,
        public readonly ?CarbonImmutable $ate = null,
        public readonly ?int $empreendimento = null,
    ) {}

    public static function criar(string $periodo = '', ?string $de = null, ?string $ate = null, string|int|null $empreendimento = null): self
    {
        $empreendimento = is_numeric($empreendimento) && (int) $empreendimento > 0 ? (int) $empreendimento : null;

        if (in_array($periodo, ['7', '30', '90'], true)) {
            // "Últimos N dias": do início do dia de N dias atrás até agora (sem data final).
            return new self($periodo, now()->subDays((int) $periodo)->startOfDay()->toImmutable(), null, $empreendimento);
        }

        if ($periodo === 'personalizado') {
            $inicio = DataFiltro::analisar($de);
            $fim = DataFiltro::analisar($ate);

            if ($inicio && $fim && $inicio->gt($fim)) {
                [$inicio, $fim] = [$fim, $inicio]; // datas invertidas: troca em vez de dar erro
            }

            return new self('personalizado', $inicio, $fim, $empreendimento);
        }

        return new self('', null, null, $empreendimento);
    }

    public function temPeriodo(): bool
    {
        return $this->de !== null || $this->ate !== null;
    }

    public function semPeriodo(): self
    {
        return new self('', null, null, $this->empreendimento);
    }

    /**
     * Período imediatamente anterior, com a MESMA quantidade de dias, para comparar os indicadores.
     * Só existe quando o período tem começo e fim: 7/30/90 dias (até hoje) ou personalizado com as duas datas.
     * "Todo o período" ou personalizado com uma data só não têm período anterior comparável (retorna null).
     * Ex.: 05/03 a 09/03 (5 dias) → anterior = 28/02 a 04/03.
     */
    public function anterior(): ?self
    {
        if ($this->de === null || ($this->ate === null && $this->periodo === 'personalizado')) {
            return null;
        }

        $inicio = $this->de->startOfDay();
        $fim = ($this->ate ?? now()->toImmutable())->startOfDay();
        $dias = (int) round(abs($inicio->diffInDays($fim))) + 1;

        $anteriorAte = $inicio->subDay();

        return new self('personalizado', $anteriorAte->subDays($dias - 1), $anteriorAte, $this->empreendimento);
    }

    /** Filtros no formato que o escopo Chamado::filtrar() entende. */
    public function paraConsulta(): array
    {
        return array_filter([
            'de' => $this->de,
            'ate' => $this->ate,
            'empreendimento' => $this->empreendimento,
        ], fn ($v) => $v !== null);
    }

    /** Parâmetros da URL da lista de Chamados (mesmos nomes dos filtros dela), mais o que for passado em $extras. */
    public function parametrosLista(array $extras = []): array
    {
        return array_filter([
            'de' => $this->de?->format('Y-m-d'),
            'ate' => $this->ate?->format('Y-m-d'),
            'empreendimento' => $this->empreendimento,
            ...$extras,
        ], fn ($v) => $v !== null && $v !== '' && $v !== false);
    }

    /** Texto do período para mostrar na tela, ou null sem período. */
    public function descricaoPeriodo(): ?string
    {
        if (! $this->temPeriodo()) {
            return null;
        }

        return match (true) {
            $this->de && $this->ate => 'de '.$this->de->format('d/m/Y').' a '.$this->ate->format('d/m/Y'),
            (bool) $this->de => 'a partir de '.$this->de->format('d/m/Y'),
            default => 'até '.$this->ate->format('d/m/Y'),
        };
    }
}
