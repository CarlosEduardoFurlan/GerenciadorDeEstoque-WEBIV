<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemCompra extends Model
{
    protected $table = 'item_compra';

    protected $fillable = ['compra_id', 'produto_id', 'quantidade', 'valor_unitario', 'valor_total'];

    protected function casts(): array
    {
        return ['quantidade' => 'integer', 'valor_unitario' => 'decimal:2', 'valor_total' => 'decimal:2'];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }
}
