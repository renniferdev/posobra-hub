<?php

namespace App\Services\Painel;

use App\Enums\Perfil;
use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Models\Equipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

    /** Equipe "sobrecarregada": mais chamados em andamento que a média das equipes vezes este fator. */
    public const LIMITE_SOBRECARGA = 1.25;

    /** @return array<string, mixed> */
    public function para(User $usuario, ?FiltroPainel $filtro = null): array
    {
        $filtro ??= FiltroPainel::criar();

        // Toda consulta parte daqui: só o que o perfil enxerga + os filtros do painel (mesmo escopo da lista de Chamados).
        $base = fn () => Chamado::query()->visiveisPara($usuario)->filtrar($filtro->paraConsulta());

        // O gráfico semanal e a carga por equipe não seguem o período: o primeiro tem janela própria (8 semanas) e a
        // carga é "quanto está em andamento hoje". Os dois respeitam o empreendimento.
        $baseSemana = fn () => Chamado::query()->visiveisPara($usuario)->filtrar($filtro->semPeriodo()->paraConsulta());

        $atual = $this->resumo($usuario, $filtro);

        // Comparação com o período anterior (mesma quantidade de dias). Sem período anterior comparável = sem comparação.
        $anterior = $filtro->anterior();
        $comparacoes = $anterior ? $this->comparar($atual, $this->resumo($usuario, $anterior)) : null;

        return [
            ...$atual,
            'rotuloConcluidos' => $filtro->temPeriodo() ? 'Concluídos no período' : 'Concluídos em '.self::DIAS_CONCLUIDOS.' dias',
            'detalheTempoMedio' => $filtro->temPeriodo() ? 'Atendimento, no período' : 'Atendimento, últimos '.self::DIAS_CONCLUIDOS.' dias',
            'comparacoes' => $comparacoes,
            'periodoAnterior' => $anterior?->descricaoPeriodo(),
            'porStatus' => $this->porStatus($base),
            'porCategoria' => $this->porCategoria($base),
            'porEmpreendimento' => $this->porEmpreendimento($base),
            'porSemana' => $this->porSemana($baseSemana),
            'atendimentoPorCategoria' => $this->atendimentoPorCategoria($usuario, $filtro),
            'cargaPorEquipe' => $this->cargaPorEquipe($usuario, $baseSemana),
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

    /**
     * Os números dos cartões para UM período (usado no atual e no anterior).
     * Tudo agregado no banco: 2 contagens + 1 consulta que calcula, de uma vez, total de concluídos, quantos
     * foram dentro do prazo e o tempo médio.
     *
     * @return array{abertos: int, vencidos: int, concluidos: int, concluidosNoPrazo: int, slaPercentual: ?float, tempoMedioHoras: ?float}
     */
    private function resumo(User $usuario, FiltroPainel $filtro): array
    {
        $base = fn () => Chamado::query()->visiveisPara($usuario)->filtrar($filtro->paraConsulta());

        $c = $this->concluidos($base, $filtro)
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when chamados.concluido_em <= chamados.prazo_sla_em then 1 else 0 end) as no_prazo')
            ->selectRaw('avg('.$this->segundosEntre('chamados.aberto_em', 'chamados.concluido_em').') as segundos')
            ->toBase()
            ->first();

        $total = (int) $c->total;
        $noPrazo = (int) $c->no_prazo;

        return [
            'abertos' => $base()->emAndamento()->count(),
            'vencidos' => $base()->vencidos()->count(),
            'concluidos' => $total,
            'concluidosNoPrazo' => $noPrazo,
            // Divisão por zero: sem concluídos não existe percentual (null, e a tela mostra "—").
            'slaPercentual' => $total === 0 ? null : round($noPrazo / $total * 100, 1),
            'tempoMedioHoras' => $total === 0 || $c->segundos === null ? null : round((float) $c->segundos / 3600, 1),
        ];
    }

    /**
     * Chamados concluídos considerados nos cartões. Sem período escolhido vale a regra de sempre: concluídos nos
     * últimos 30 dias. Com período, são os chamados abertos nele que já foram concluídos.
     */
    private function concluidos(callable $base, FiltroPainel $filtro): Builder
    {
        return $base()
            ->where('chamados.status', StatusChamado::Concluido)
            ->when(
                $filtro->temPeriodo(),
                fn ($q) => $q->whereNotNull('chamados.concluido_em'),
                fn ($q) => $q->where('chamados.concluido_em', '>=', now()->subDays(self::DIAS_CONCLUIDOS)),
            );
    }

    /**
     * Compara cada cartão com o período anterior. O 2º argumento de entre() diz se SUBIR é bom:
     * concluídos e SLA: sim; em andamento, vencidos e tempo médio: não.
     *
     * @return array<string, ?Comparacao>
     */
    private function comparar(array $atual, array $anterior): array
    {
        return [
            'abertos' => Comparacao::entre($atual['abertos'], $anterior['abertos'], subirEhBom: false),
            'vencidos' => Comparacao::entre($atual['vencidos'], $anterior['vencidos'], subirEhBom: false),
            'concluidos' => Comparacao::entre($atual['concluidos'], $anterior['concluidos'], subirEhBom: true),
            'tempoMedio' => Comparacao::entre($atual['tempoMedioHoras'], $anterior['tempoMedioHoras'], subirEhBom: false),
            'sla' => Comparacao::entre($atual['slaPercentual'], $anterior['slaPercentual'], subirEhBom: true, emPontos: true),
        ];
    }

    /**
     * Tempo médio de atendimento e % dentro do prazo, por categoria (só chamados concluídos, mesma regra dos cartões).
     * Ordenado do atendimento mais demorado para o mais rápido.
     *
     * @return Collection<int, object{id: int, nome: string, total: int, horas: ?float, percentual: ?float}>
     */
    private function atendimentoPorCategoria(User $usuario, FiltroPainel $filtro): Collection
    {
        $base = fn () => Chamado::query()->visiveisPara($usuario)->filtrar($filtro->paraConsulta());

        return $this->concluidos($base, $filtro)
            ->join('categorias', 'categorias.id', '=', 'chamados.categoria_id')
            ->selectRaw('categorias.id as id, categorias.nome as nome, count(*) as total')
            ->selectRaw('sum(case when chamados.concluido_em <= chamados.prazo_sla_em then 1 else 0 end) as no_prazo')
            ->selectRaw('avg('.$this->segundosEntre('chamados.aberto_em', 'chamados.concluido_em').') as segundos')
            ->groupBy('categorias.id', 'categorias.nome')
            ->orderByDesc('segundos')
            ->orderBy('categorias.nome')
            ->toBase()
            ->get()
            ->map(fn ($l) => (object) [
                'id' => (int) $l->id,
                'nome' => $l->nome,
                'total' => (int) $l->total,
                'horas' => $l->segundos === null ? null : round((float) $l->segundos / 3600, 1),
                'percentual' => (int) $l->total === 0 ? null : round((int) $l->no_prazo / (int) $l->total * 100, 1),
            ]);
    }

    /**
     * Carga por equipe: chamados em andamento (e quantos deles já vencidos) de cada equipe.
     * O técnico só enxerga a própria equipe (escopo visiveisPara). Equipe sem chamado aparece com 0.
     * "Sobrecarregada" = acima de 25% da média das equipes (precisa de pelo menos 2 equipes para ter média).
     *
     * @return Collection<int, array{id: ?int, nome: string, abertos: int, vencidos: int, percentual: float, largura: float, sobrecarregada: bool}>
     */
    private function cargaPorEquipe(User $usuario, callable $base): Collection
    {
        $totais = $base()->emAndamento()
            ->selectRaw('chamados.equipe_id as equipe_id, count(*) as abertos')
            ->selectRaw('sum(case when chamados.prazo_sla_em < ? then 1 else 0 end) as vencidos', [now()])
            ->groupBy('chamados.equipe_id')
            ->toBase()
            ->get()
            ->keyBy(fn ($l) => (int) ($l->equipe_id ?? 0));

        $equipes = Equipe::query()->orderBy('nome')
            ->when($usuario->perfil === Perfil::Tecnico, fn ($q) => $q->where('id', $usuario->equipe_id ?? 0))
            ->get(['id', 'nome']);

        $linhas = $equipes->map(fn (Equipe $e) => [
            'id' => $e->id,
            'nome' => $e->nome,
            'abertos' => (int) ($totais[$e->id]->abertos ?? 0),
            'vencidos' => (int) ($totais[$e->id]->vencidos ?? 0),
        ]);

        // Chamados em andamento sem equipe (o técnico nunca os vê, o escopo já os exclui).
        if (isset($totais[0])) {
            $linhas->push(['id' => null, 'nome' => 'Sem equipe', 'abertos' => (int) $totais[0]->abertos, 'vencidos' => (int) $totais[0]->vencidos]);
        }

        $soma = $linhas->sum('abertos');
        $maximo = max(1, (int) $linhas->max('abertos'));
        $media = $equipes->count() > 0 ? $linhas->whereNotNull('id')->sum('abertos') / $equipes->count() : 0;

        return $linhas
            ->map(fn (array $l) => $l + [
                'percentual' => $soma === 0 ? 0.0 : round($l['abertos'] / $soma * 100, 1),
                'largura' => round($l['abertos'] / $maximo * 100, 1),
                'sobrecarregada' => $l['id'] !== null && $equipes->count() >= 2 && $media > 0 && $l['abertos'] > $media * self::LIMITE_SOBRECARGA,
            ])
            ->sortByDesc('abertos')
            ->values();
    }

    /**
     * Expressão SQL "segundos entre duas datas". Cada banco escreve isso de um jeito (não existe função padrão):
     * SQL Server usa DATEDIFF, PostgreSQL subtrai as datas e extrai os segundos.
     */
    private function segundosEntre(string $inicio, string $fim): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlsrv' => "cast(datediff(second, {$inicio}, {$fim}) as float)",
            'sqlite' => "((julianday({$fim}) - julianday({$inicio})) * 86400.0)",
            default => "extract(epoch from ({$fim} - {$inicio}))",
        };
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
