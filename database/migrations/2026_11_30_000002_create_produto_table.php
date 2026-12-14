<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produto', function (Blueprint $table) {
            $table->id();
            $table->string('descricao')->index();
            $table->decimal('valor_compra', 12, 2);
            $table->decimal('valor_venda', 12, 2);
            $table->foreignId('categoria_id')
                ->constrained('categoria')
                ->restrictOnDelete();
            $table->index('categoria_id');
            $table->unsignedInteger('quantidade_estoque');
            $table->string('arquivo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produto');
    }
};
