<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venda extends Model
{
    protected $table = 'venda';

    protected $fillable = ['chave_registro', 'documento', 'cliente_id', 'data', 'forma_pagamento_id', 'valor'];

    protected function casts(): array
    {
        return ['data' => 'immutable_date', 'valor' => 'decimal:2'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function formaPagamento(): BelongsTo
    {
        return $this->belongsTo(FormaPagamento::class);
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ItemVenda::class)->orderBy('id');
    }

    public function contasReceber(): HasMany
    {
        return $this->hasMany(ContaReceber::class)->orderBy('data_vencimento')->orderBy('id');
    }
}
