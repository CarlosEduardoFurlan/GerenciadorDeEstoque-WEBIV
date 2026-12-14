<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_venda', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('venda_id')->constrained('venda')->restrictOnDelete();
            $table->foreignId('produto_id')->index()->constrained('produto')->restrictOnDelete();
            $table->unsignedInteger('quantidade');
            $table->decimal('valor_unitario', 12, 2);
            $table->decimal('valor_total', 12, 2);
            $table->timestamps();

            $table->unique(['venda_id', 'produto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_venda');
    }
};
