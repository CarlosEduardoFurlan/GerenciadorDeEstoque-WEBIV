<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venda', function (Blueprint $table): void {
            $table->id();
            $table->uuid('chave_registro')->unique();
            $table->string('documento');
            $table->foreignId('cliente_id')->index()->constrained('cliente')->restrictOnDelete();
            $table->date('data');
            $table->foreignId('forma_pagamento_id')->index()->constrained('forma_pagamento')->restrictOnDelete();
            $table->decimal('valor', 12, 2);
            $table->timestamps();

            $table->index(['data', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venda');
    }
};
