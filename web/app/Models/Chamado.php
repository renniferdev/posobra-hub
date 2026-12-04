<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Enums\PrioridadeChamado;
use App\Enums\SlaSituacao;
use App\Enums\StatusChamado;
use App\Services\Sla\CalculadoraSla;
use App\Support\DataFiltro;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['unidade_id', 'categoria_id', 'prioridade', 'status', 'descricao', 'aberto_em', 'prazo_sla_em', 'concluido_em', 'equipe_id'])]
class Chamado extends Model
{
    use HasFactory;

    protected $table = 'chamados';

    protected function casts(): array
    {
        return [
            // O driver do SQL Server devolve números como texto ('7'). O cast garante int e comparações com === corretas.
            'unidade_id' => 'integer',
            'categoria_id' => 'integer',
            'equipe_id' => 'integer',
            'prioridade' => PrioridadeChamado::class,
            'status' => StatusChamado::class,
            'aberto_em' => 'datetime',
            'prazo_sla_em' => 'datetime',
            'concluido_em' => 'datetime',
        ];
    }

    // ---- Relacionamentos -------------------------------------------------

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    public function vistorias(): HasMany
    {
        return $this->hasMany(Vistoria::class)->orderBy('data_hora');
    }

    /** Linha do tempo: do mais recente para o mais antigo. */
    public function historico(): HasMany
    {
        return $this->hasMany(HistoricoChamado::class)->orderByDesc('criado_em')->orderByDesc('id');
    }

    // ---- Escopos: pedaços de consulta reaproveitáveis (Chamado::abertos()->vencidos()) ----

    /** Regra de visibilidade por perfil: o técnico só enxerga os chamados da sua equipe. */
    public function scopeVisiveisPara(Builder $query, User $usuario): void
    {
        if ($usuario->perfil === Perfil::Tecnico) {
            $usuario->equipe_id === null
                ? $query->whereRaw('1 = 0') // técnico sem equipe não vê nada
                : $query->where('chamados.equipe_id', $usuario->equipe_id);
        }
    }

    /** Chamados que ainda precisam de atendimento (abertos ou em atendimento). */
    public function scopeEmAndamento(Builder $query): void
    {
        $query->whereIn('chamados.status', array_map(fn (StatusChamado $s) => $s->value, StatusChamado::emAndamentoLista()));
    }

    /** Em andamento e com o prazo do SLA já passado. */
    public function scopeVencidos(Builder $query): void
    {
        $query->emAndamento()->where('chamados.prazo_sla_em', '<', now());
    }

    /** Em andamento e com o prazo vencendo nas próximas N horas (ainda não vencido). */
    public function scopeVencendoEm(Builder $query, int $horas = 24): void
    {
        $query->emAndamento()->whereBetween('chamados.prazo_sla_em', [now(), now()->addHours($horas)]);
    }

    /** Chamados abertos dentro do período (o dia inicial e o final entram por inteiro). Sem data = sem limite. */
    public function scopeAbertosEntre(Builder $query, ?CarbonInterface $de, ?CarbonInterface $ate): void
    {
        $query
            ->when($de, fn ($q) => $q->where('chamados.aberto_em', '>=', $de->copy()->startOfDay()))
            ->when($ate, fn ($q) => $q->where('chamados.aberto_em', '<=', $ate->copy()->endOfDay()));
    }

    /**
     * Filtros da lista de Chamados e do painel num lugar só (assim os dois nunca divergem).
     * Chaves aceitas: busca, status, prioridade, categoria, empreendimento, vencidos, de e ate (datas).
     * Chave ausente ou vazia = filtro desligado.
     */
    public function scopeFiltrar(Builder $query, array $filtros): void
    {
        $busca = trim((string) ($filtros['busca'] ?? ''));

        $de = $filtros['de'] ?? null;
        $ate = $filtros['ate'] ?? null;
        $de = is_string($de) ? DataFiltro::analisar($de) : $de;
        $ate = is_string($ate) ? DataFiltro::analisar($ate) : $ate;

        $query
            ->when($busca !== '', function ($query) use ($busca) {
                $query->where(function ($q) use ($busca) {
                    $q->where('chamados.descricao', 'like', "%{$busca}%")
                        ->orWhereHas('unidade.cliente', fn ($c) => $c->where('nome', 'like', "%{$busca}%"));

                    // Digitar só números também procura pelo número do chamado.
                    if (ctype_digit(ltrim($busca, '#'))) {
                        $q->orWhere('chamados.id', (int) ltrim($busca, '#'));
                    }
                });
            })
            ->when(($filtros['status'] ?? '') !== '', fn ($q) => $q->where('chamados.status', $filtros['status']))
            ->when(($filtros['prioridade'] ?? '') !== '', fn ($q) => $q->where('chamados.prioridade', $filtros['prioridade']))
            ->when(($filtros['categoria'] ?? '') !== '', fn ($q) => $q->where('chamados.categoria_id', (int) $filtros['categoria']))
            ->when(($filtros['empreendimento'] ?? '') !== '', fn ($q) => $q->whereHas('unidade', fn ($u) => $u->where('empreendimento_id', (int) $filtros['empreendimento'])))
            ->when(! empty($filtros['vencidos']), fn ($q) => $q->vencidos())
            ->abertosEntre($de, $ate);
    }

    // ---- Comportamento ----------------------------------------------------

    /** Quanto tempo passou do prazo do SLA, em texto ("3 dias", "5 horas"). Vazio se ainda não venceu. */
    public function atrasoEmTexto(): string
    {
        if ($this->prazo_sla_em === null || ! $this->prazo_sla_em->isPast()) {
            return '—';
        }

        $dias = (int) floor($this->prazo_sla_em->diffInDays(now(), true));
        if ($dias >= 1) {
            return $dias.($dias === 1 ? ' dia' : ' dias');
        }

        $horas = max(1, (int) floor($this->prazo_sla_em->diffInHours(now(), true)));

        return $horas.($horas === 1 ? ' hora' : ' horas');
    }

    public function situacaoSla(): ?SlaSituacao
    {
        return app(CalculadoraSla::class)->situacao($this);
    }
}
