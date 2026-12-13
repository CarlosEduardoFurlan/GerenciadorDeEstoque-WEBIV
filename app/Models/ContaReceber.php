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

    public function podeBaixar(): bool
    {
        return $this->data_pagamento === null;
    }

    public function baixar(string $dataPagamento): bool
    {
        return $this->newQuery()
            ->whereKey($this->getKey())
            ->whereNull('data_pagamento')
            ->update(['data_pagamento' => $dataPagamento]) === 1;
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
