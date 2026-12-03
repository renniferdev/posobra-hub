<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historico_chamado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamado_id')->constrained('chamados')->cascadeOnDelete();
            // Quem fez a ação. Se o usuário for apagado, o registro continua, só sem autor.
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acao', 30);          // abertura, mudanca_status, atribuicao, observacao, vistoria
            $table->text('observacao')->nullable();
            $table->dateTime('criado_em');       // só "criado_em": um histórico nunca é editado
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_chamado');
    }
};
