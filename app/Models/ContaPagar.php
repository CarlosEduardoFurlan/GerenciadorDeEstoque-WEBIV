<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContaPagar extends Model
{
    public const PENDENTE = 'Pendente';

    public const PAGA = 'Paga';

    protected $table = 'conta_pagar';

    protected $fillable = ['documento', 'fornecedor_id', 'compra_id', 'data_vencimento', 'valor', 'data_pagamento', 'situacao'];

    protected function casts(): array
    {
        return ['data_vencimento' => 'date', 'data_pagamento' => 'date', 'valor' => 'decimal:2'];
    }

    public function podeBaixar(): bool
    {
        return $this->situacao === self::PENDENTE && $this->data_pagamento === null;
    }

    public function baixar(string $dataPagamento): bool
    {
        return $this->newQuery()
            ->whereKey($this->getKey())
            ->where('situacao', self::PENDENTE)
            ->whereNull('data_pagamento')
            ->update([
                'situacao' => self::PAGA,
                'data_pagamento' => $dataPagamento,
            ]) === 1;
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }
}
