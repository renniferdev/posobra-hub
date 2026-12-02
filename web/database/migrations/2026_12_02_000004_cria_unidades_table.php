<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades', function (Blueprint $table) {
            $table->id();
            // Sem "on delete" explícito: o padrão (NO ACTION) não deixa apagar um empreendimento
            // que ainda tem unidades. O SQL Server não aceita "ON DELETE RESTRICT".
            $table->foreignId('empreendimento_id')->constrained('empreendimentos');
            $table->string('bloco', 10);
            $table->string('numero', 10);
            // A unidade pode existir sem dono (ainda não vendida). Se o cliente for apagado, vira null.
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->timestamps();

            // Não pode haver duas unidades iguais (mesmo bloco e número) no mesmo empreendimento.
            $table->unique(['empreendimento_id', 'bloco', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidades');
    }
};
