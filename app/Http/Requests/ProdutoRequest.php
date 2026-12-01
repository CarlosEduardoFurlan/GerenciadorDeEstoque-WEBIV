<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProdutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'descricao' => ['required', 'string', 'max:255'],
            'valor_compra' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'valor_venda' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'categoria_id' => ['required', 'integer', 'exists:categoria,id'],
            'quantidade_estoque' => ['required', 'integer', 'min:0'],
            'arquivo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'remover_arquivo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'descricao.required' => 'A descrição é obrigatória.',
            'descricao.max' => 'A descrição deve ter no máximo 255 caracteres.',
            'valor_compra.required' => 'O valor de compra é obrigatório.',
            'valor_compra.numeric' => 'O valor de compra deve ser numérico.',
            'valor_compra.gt' => 'O valor de compra deve ser maior que zero.',
            'valor_compra.max' => 'O valor de compra excede o limite permitido.',
            'valor_compra.decimal' => 'O valor de compra deve ter no máximo duas casas decimais.',
            'valor_venda.required' => 'O valor de venda é obrigatório.',
            'valor_venda.numeric' => 'O valor de venda deve ser numérico.',
            'valor_venda.gt' => 'O valor de venda deve ser maior que zero.',
            'valor_venda.max' => 'O valor de venda excede o limite permitido.',
            'valor_venda.decimal' => 'O valor de venda deve ter no máximo duas casas decimais.',
            'categoria_id.required' => 'A categoria é obrigatória.',
            'categoria_id.integer' => 'A categoria informada é inválida.',
            'categoria_id.exists' => 'A categoria selecionada não foi encontrada.',
            'quantidade_estoque.required' => 'A quantidade em estoque é obrigatória.',
            'quantidade_estoque.integer' => 'A quantidade em estoque deve ser um número inteiro.',
            'quantidade_estoque.min' => 'A quantidade em estoque não pode ser negativa.',
            'arquivo.file' => 'O anexo enviado deve ser um arquivo válido.',
            'arquivo.mimes' => 'O arquivo deve estar no formato JPG, JPEG, PNG, WEBP ou PDF.',
            'arquivo.max' => 'O arquivo deve ter no máximo 2 MB.',
            'remover_arquivo.boolean' => 'Opção inválida para remoção de arquivo.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'descricao' => 'descrição',
            'valor_compra' => 'valor de compra',
            'valor_venda' => 'valor de venda',
            'categoria_id' => 'categoria',
            'quantidade_estoque' => 'quantidade em estoque',
            'arquivo' => 'arquivo',
        ];
    }
}
