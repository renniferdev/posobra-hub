<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chamados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades');
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->string('prioridade', 10);   // urgente, alta, media, baixa (enum PrioridadeChamado)
            $table->string('status', 20);       // aberto, em_atendimento, concluido, cancelado (enum StatusChamado)
            $table->text('descricao');
            $table->dateTime('aberto_em');
            $table->dateTime('prazo_sla_em');   // aberto_em + horas do SLA; gravado para consultar vencidos direto no banco
            $table->dateTime('concluido_em')->nullable();
            $table->foreignId('equipe_id')->nullable()->constrained('equipes')->nullOnDelete();
            $table->timestamps();

            // Índices: aceleram os filtros mais usados na lista e no painel.
            $table->index('status');
            $table->index('prazo_sla_em');
            $table->index('aberto_em');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chamados');
    }
};
