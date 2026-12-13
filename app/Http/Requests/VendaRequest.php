<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'chave_registro' => ['required', 'uuid'],
            'documento' => ['required', 'string', 'max:255'],
            'cliente_id' => ['required', 'integer', 'exists:cliente,id'],
            'data' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'forma_pagamento_id' => ['required', 'integer', 'exists:forma_pagamento,id'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*' => ['required', 'array'],
            'itens.*.produto_id' => ['required', 'integer', 'distinct', 'exists:produto,id'],
            'itens.*.quantidade' => ['required', 'integer', 'between:1,4294967295'],
        ];
    }

    public function messages(): array
    {
        return [
            'chave_registro.required' => 'A identificação do formulário expirou. Tente novamente.',
            'chave_registro.uuid' => 'A identificação do formulário é inválida. Tente novamente.',
            'documento.required' => 'Informe o documento da venda.',
            'documento.string' => 'O documento deve ser um texto.',
            'documento.max' => 'O documento deve ter até 255 caracteres.',
            'cliente_id.*' => 'Selecione um cliente válido.',
            'data.*' => 'Informe uma data válida.',
            'forma_pagamento_id.*' => 'Selecione uma forma de pagamento válida.',
            'itens.required' => 'Adicione pelo menos um item.',
            'itens.array' => 'Informe os itens da venda.',
            'itens.min' => 'Adicione pelo menos um item.',
            'itens.*.array' => 'Informe um produto e uma quantidade em cada item.',
            'itens.*.produto_id.distinct' => 'Cada produto pode aparecer uma vez na venda.',
            'itens.*.produto_id.*' => 'Selecione um produto válido.',
            'itens.*.quantidade.*' => 'Informe uma quantidade inteira entre 1 e 4.294.967.295.',
        ];
    }
}
