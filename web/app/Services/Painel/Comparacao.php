<?php

namespace App\Services\Painel;

/**
 * Compara um indicador do período atual com o do período anterior.
 *
 * Duas decisões importantes (cada indicador escolhe a sua):
 *  - "subir é bom?": concluídos e cumprimento do SLA melhoram ao subir; em andamento, vencidos e tempo médio pioram.
 *    A seta mostra a direção do número; a COR mostra se isso é bom (verde) ou ruim (vermelho);
 *  - divisão por zero: se o período anterior foi 0 e o atual não, não existe percentual (vira "sem base");
 *    se os dois foram 0, é "estável".
 *
 * Percentuais são relativos (+12%); o cumprimento do SLA, que já é um percentual, é comparado em pontos (+4,2 p.p.).
 */
final class Comparacao
{
    public const MELHORA = 'melhora';

    public const PIORA = 'piora';

    public const ESTAVEL = 'estavel';

    public const SEM_BASE = 'sem_base';

    private function __construct(
        public readonly string $tendencia,
        public readonly ?float $variacao,
        public readonly bool $emPontos,
    ) {}

    /** Retorna null quando o valor atual não existe (nada a comparar, ex.: sem concluídos no período). */
    public static function entre(int|float|null $atual, int|float|null $anterior, bool $subirEhBom, bool $emPontos = false): ?self
    {
        if ($atual === null) {
            return null;
        }

        if ($anterior === null) {
            return new self(self::SEM_BASE, null, $emPontos);
        }

        if ($emPontos) {
            $variacao = round($atual - $anterior, 1);
        } elseif ((float) $anterior === 0.0) {
            if ((float) $atual !== 0.0) {
                return new self(self::SEM_BASE, null, $emPontos); // divisão por zero: não há percentual
            }
            $variacao = 0.0;
        } else {
            $variacao = round(($atual - $anterior) / $anterior * 100);
        }

        if ($variacao == 0) {
            return new self(self::ESTAVEL, 0.0, $emPontos);
        }

        $melhorou = ($variacao > 0) === $subirEhBom;

        return new self($melhorou ? self::MELHORA : self::PIORA, (float) $variacao, $emPontos);
    }

    public function subiu(): bool
    {
        return $this->variacao !== null && $this->variacao > 0;
    }

    public function seta(): string
    {
        return match (true) {
            $this->variacao === null || $this->variacao == 0 => '–',
            $this->subiu() => '▲',
            default => '▼',
        };
    }

    public function texto(): string
    {
        if ($this->tendencia === self::SEM_BASE) {
            return 'Sem base: o período anterior não tem dados para comparar';
        }

        if ($this->tendencia === self::ESTAVEL) {
            return 'Estável contra o período anterior';
        }

        $numero = number_format(abs($this->variacao), $this->emPontos ? 1 : 0, ',', '.');
        $sinal = $this->subiu() ? '+' : '-';

        return $sinal.$numero.($this->emPontos ? ' p.p.' : '%').' contra o período anterior';
    }

    /** Classes de cor do Tailwind para o texto da comparação. */
    public function classes(): string
    {
        return match ($this->tendencia) {
            self::MELHORA => 'text-emerald-600',
            self::PIORA => 'text-red-600',
            default => 'text-slate-400',
        };
    }
}
