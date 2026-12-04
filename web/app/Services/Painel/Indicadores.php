<?php

namespace App\Services\Painel;

use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Todas as consultas do painel gerencial. Cada indicador respeita a visibilidade do perfil
 * (o técnico só "enxerga" os chamados da sua equipe, via o escopo visiveisPara).
 *
 * Boas práticas que dá para citar em entrevista:
 *  - contagens e agrupamentos são feitos NO BANCO (count / group by), e não carregando milhares de linhas no PHP;
 *  - os joins e agrupamentos usam só SQL padrão, então funcionam igual no SQL Server e no PostgreSQL.
 */
class Indicadores
{
    public const DIAS_CONCLUIDOS = 30;

    public const SEMANAS = 8;

    /** Quantos chamados vencidos aparecem na tabela do painel (o resto fica na lista de Chamados). */
    public const LIMITE_VENCIDOS = 10;

    /** @return array<string, mixed> */
    public function para(User $usuario, ?FiltroPainel $filtro = null): array
    {
        $filtro ??= FiltroPainel::criar();

        // Toda consulta parte daqui: só o que o perfil enxerga + os filtros do painel (mesmo escopo da lista de Chamados).
        $base = fn () => Chamado::query()->visiveisPara($usuario)->filtrar($filtro->paraConsulta());

        // O gráfico semanal tem janela própria (8 semanas): ele respeita o empreendimento, mas não o período.
        $baseSemana = fn () => Chamado::query()->visiveisPara($usuario)->filtrar($filtro->semPeriodo()->paraConsulta());

        // Concluídos (só as duas datas, que é tudo o que a conta precisa). Sem período escolhido vale a regra de sempre:
        // concluídos nos últimos 30 dias. Com período, são os chamados abertos nele que já foram concluídos.
        $concluidos = $base()
            ->where('chamados.status', StatusChamado::Concluido)
            ->when(
                $filtro->temPeriodo(),
                fn ($q) => $q->whereNotNull('chamados.concluido_em'),
                fn ($q) => $q->where('chamados.concluido_em', '>=', now()->subDays(self::DIAS_CONCLUIDOS)),
            )
            ->get(['aberto_em', 'concluido_em']);

        // Tempo médio de atendimento = média de (concluído - aberto), em horas.
        $minutos = $concluidos->avg(fn (Chamado $c) => $c->aberto_em->diffInMinutes($c->concluido_em));

        return [
            'abertos' => $base()->emAndamento()->count(),
            'vencidos' => $base()->vencidos()->count(),
            'concluidos' => $concluidos->count(),
            'rotuloConcluidos' => $filtro->temPeriodo() ? 'Concluídos no período' : 'Concluídos em '.self::DIAS_CONCLUIDOS.' dias',
            'detalheTempoMedio' => $filtro->temPeriodo() ? 'Atendimento, no período' : 'Atendimento, últimos '.self::DIAS_CONCLUIDOS.' dias',
            'tempoMedioHoras' => $minutos === null ? null : round($minutos / 60, 1),
            'porStatus' => $this->porStatus($base),
            'porCategoria' => $this->porCategoria($base),
            'porEmpreendimento' => $this->porEmpreendimento($base),
            'porSemana' => $this->porSemana($baseSemana),
            'vencendo' => $base()->vencendoEm(24)
                ->with(['unidade.empreendimento', 'categoria', 'equipe'])
                ->orderBy('prazo_sla_em')
                ->limit(8)
                ->get(),
            // Os mais atrasados primeiro = os de prazo mais antigo.
            'vencidosLista' => $base()->vencidos()
                ->with(['unidade.empreendimento', 'categoria', 'equipe'])
                ->orderBy('chamados.prazo_sla_em')
                ->orderBy('chamados.id')
                ->limit(self::LIMITE_VENCIDOS)
                ->get(),
        ];
    }

    /** @return Collection<int, array{rotulo: string, total: int, cor: string}> */
    private function porStatus(callable $base): Collection
    {
        // SELECT status, COUNT(*) FROM chamados GROUP BY status
        $totais = $base()->selectRaw('chamados.status as status, count(*) as total')
            ->groupBy('chamados.status')
            ->pluck('total', 'status');

        return collect(StatusChamado::cases())->map(fn (StatusChamado $s) => [
            'valor' => $s->value,
            'rotulo' => $s->rotulo(),
            'total' => (int) ($totais[$s->value] ?? 0),
            'cor' => $s->cor(),
        ]);
    }

    /** @return Collection<int, object{id: int, nome: string, total: int}> */
    private function porCategoria(callable $base): Collection
    {
        // JOIN para trazer o NOME da categoria, depois agrupa e conta.
        return $base()
            ->join('categorias', 'categorias.id', '=', 'chamados.categoria_id')
            ->selectRaw('categorias.id as id, categorias.nome as nome, count(*) as total')
            ->groupBy('categorias.id', 'categorias.nome')
            ->orderByDesc('total')
            ->get();
    }

    /** @return Collection<int, object{id: int, nome: string, total: int}> */
    private function porEmpreendimento(callable $base): Collection
    {
        // O chamado só conhece a unidade; a unidade conhece o empreendimento. Por isso dois JOINs.
        return $base()
            ->join('unidades', 'unidades.id', '=', 'chamados.unidade_id')
            ->join('empreendimentos', 'empreendimentos.id', '=', 'unidades.empreendimento_id')
            ->selectRaw('empreendimentos.id as id, empreendimentos.nome as nome, count(*) as total')
            ->groupBy('empreendimentos.id', 'empreendimentos.nome')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Chamados abertos por semana nas últimas 8 semanas. Buscamos só a data de abertura e
     * agrupamos em PHP, porque "agrupar por semana" é escrito de forma diferente em cada banco.
     *
     * @return Collection<int, array{rotulo: string, total: int}>
     */
    private function porSemana(callable $base): Collection
    {
        $inicio = now()->startOfWeek()->subWeeks(self::SEMANAS - 1);
        $datas = $base()->where('chamados.aberto_em', '>=', $inicio)->pluck('aberto_em');

        return collect(range(0, self::SEMANAS - 1))->map(function (int $n) use ($inicio, $datas) {
            $semana = $inicio->copy()->addWeeks($n);

            return [
                'rotulo' => $semana->format('d/m'),
                'total' => $datas->filter(fn ($d) => $d >= $semana && $d < $semana->copy()->addWeek())->count(),
            ];
        });
    }
}
