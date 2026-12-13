<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContaReceber extends Model
{
    protected $table = 'conta_receber';

    protected $fillable = ['documento', 'cliente_id', 'venda_id', 'data_vencimento', 'valor', 'data_pagamento'];

    protected function casts(): array
    {
        return [
            'data_vencimento' => 'immutable_date',
            'data_pagamento' => 'immutable_date',
            'valor' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class);
    }
}
