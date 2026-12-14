<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compra', function (Blueprint $table): void {
            $table->id();
            $table->string('documento', 255);
            $table->foreignId('fornecedor_id')->constrained('fornecedor')->restrictOnDelete();
            $table->date('data');
            $table->foreignId('forma_pagamento_id')->constrained('forma_pagamento')->restrictOnDelete();
            $table->decimal('valor', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra');
    }
};
