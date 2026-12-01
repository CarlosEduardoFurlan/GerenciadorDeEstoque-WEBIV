<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo de domínio para fornecedores do sistema de compras.
 */
class Fornecedor extends Model
{
    protected $table = 'fornecedor';

    protected $fillable = [
        'nome',
        'documento',
        'email',
        'endereco',
        'telefone',
    ];

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    public function contasPagar(): HasMany
    {
        return $this->hasMany(ContaPagar::class);
    }
}
