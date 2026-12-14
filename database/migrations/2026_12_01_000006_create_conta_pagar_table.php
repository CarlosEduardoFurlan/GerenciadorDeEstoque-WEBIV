<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conta_pagar', function (Blueprint $table): void {
            $table->id();
            $table->string('documento', 255);
            $table->foreignId('fornecedor_id')->constrained('fornecedor')->restrictOnDelete();
            $table->foreignId('compra_id')->constrained('compra')->cascadeOnDelete();
            $table->date('data_vencimento');
            $table->decimal('valor', 12, 2);
            $table->date('data_pagamento')->nullable();
            $table->string('situacao', 30)->default('Pendente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conta_pagar');
    }
};
