<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gestão de usuários: desativar em vez de excluir (com quem/quando/motivo), troca obrigatória de senha
 * e o log de auditoria das mudanças de perfil, desativação e senha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('ativo')->default(true);
            $table->boolean('deve_trocar_senha')->default(false);
            $table->foreignId('criado_por')->nullable()->constrained('users');
            $table->foreignId('desativado_por')->nullable()->constrained('users');
            $table->timestamp('desativado_em')->nullable();
            $table->string('motivo_desativacao', 500)->nullable();
        });

        Schema::create('auditoria_usuarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ator_id')->constrained('users');   // quem fez
            $table->foreignId('alvo_id')->constrained('users');   // em quem
            $table->string('acao', 40);                           // o quê (criado, perfil_alterado, desativado...)
            $table->text('detalhes')->nullable();                 // JSON com os detalhes da mudança
            $table->timestamp('created_at')->useCurrent();        // quando
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_usuarios');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['criado_por']);
            $table->dropForeign(['desativado_por']);
            $table->dropColumn(['ativo', 'deve_trocar_senha', 'criado_por', 'desativado_por', 'desativado_em', 'motivo_desativacao']);
        });
    }
};
