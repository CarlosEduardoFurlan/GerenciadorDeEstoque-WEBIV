<?php

namespace App\Models;

use App\Services\AtualizarMargemCategoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produto extends Model
{
    protected $table = 'produto';

    protected $fillable = [
        'descricao',
        'valor_compra',
        'valor_venda',
        'categoria_id',
        'quantidade_estoque',
        'arquivo',
    ];

    protected function casts(): array
    {
        return [
            'valor_compra' => 'decimal:2',
            'valor_venda' => 'decimal:2',
            'quantidade_estoque' => 'integer',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function itensCompra(): HasMany
    {
        return $this->hasMany(ItemCompra::class);
    }

    public function itensVenda(): HasMany
    {
        return $this->hasMany(ItemVenda::class);
    }

    public static function calcularValorVendaPorMargem(string $valorCompra, string $margemLucro): string
    {
        return AtualizarMargemCategoria::calcularPreco($valorCompra, $margemLucro);
    }

    public function possuiArquivo(): bool
    {
        return $this->arquivo !== null && $this->arquivo !== '';
    }

    public function arquivoEhImagem(): bool
    {
        if (! $this->possuiArquivo()) {
            return false;
        }

        $extensao = strtolower(pathinfo((string) $this->arquivo, PATHINFO_EXTENSION));

        return in_array($extensao, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function nomeArquivo(): ?string
    {
        if (! $this->possuiArquivo()) {
            return null;
        }

        return basename((string) $this->arquivo);
    }
}
