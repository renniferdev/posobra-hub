<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Desativação em vez de exclusão: o registro continua no banco (e ligado aos chamados antigos),
 * só deixa de aparecer nas listas padrão e nas opções de novo chamado.
 * Também garante e-mail único por cliente (o CPF já era único desde a criação da tabela).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['empreendimentos', 'unidades', 'clientes'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->boolean('ativo')->default(true);
            });
        }

        Schema::table('clientes', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        foreach (['empreendimentos', 'unidades', 'clientes'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropColumn('ativo');
            });
        }
    }
};
