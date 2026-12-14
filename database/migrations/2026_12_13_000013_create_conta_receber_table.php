<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conta_receber', function (Blueprint $table): void {
            $table->id();
            $table->string('documento');
            $table->foreignId('cliente_id')->index()->constrained('cliente')->restrictOnDelete();
            $table->foreignId('venda_id')->index()->constrained('venda')->restrictOnDelete();
            $table->date('data_vencimento')->index();
            $table->decimal('valor', 12, 2);
            $table->date('data_pagamento')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conta_receber');
    }
};
