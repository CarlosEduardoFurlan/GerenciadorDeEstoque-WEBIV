<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemVenda extends Model
{
    protected $table = 'item_venda';

    protected $fillable = ['venda_id', 'produto_id', 'quantidade', 'valor_unitario', 'valor_total'];

    protected function casts(): array
    {
        return ['quantidade' => 'integer', 'valor_unitario' => 'decimal:2', 'valor_total' => 'decimal:2'];
    }

    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class);
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }
}
