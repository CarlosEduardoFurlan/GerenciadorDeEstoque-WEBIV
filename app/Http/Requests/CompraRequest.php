<?php

namespace App\Http\Requests;

use App\Models\FormaPagamento;
use Illuminate\Foundation\Http\FormRequest;

class CompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'documento' => ['required', 'string', 'max:255'],
            'fornecedor_id' => ['required', 'integer', 'exists:fornecedor,id'],
            'data' => ['required', 'date'],
            'forma_pagamento_id' => ['required', 'integer', 'exists:forma_pagamento,id'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'integer', 'distinct', 'exists:produto,id'],
            'itens.*.quantidade' => ['required', 'integer', 'min:1'],
            'itens.*.valor_unitario' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $formaId = $this->input('forma_pagamento_id');
            $itens = $this->input('itens', []);

            if ($formaId && is_array($itens)) {
                $quantidadeParcelas = FormaPagamento::withCount('itens')->find($formaId)?->itens_count;
                if ($quantidadeParcelas !== null && count($itens) !== $quantidadeParcelas) {
                    $validator->errors()->add('itens', 'A quantidade de itens deve ser igual ao número de parcelas.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'documento.required' => 'O documento é obrigatório.',
            'documento.max' => 'O documento não pode ter mais de 255 caracteres.',
            'fornecedor_id.required' => 'O fornecedor é obrigatório.',
            'fornecedor_id.exists' => 'O fornecedor selecionado não existe.',
            'data.required' => 'A data da compra é obrigatória.',
            'data.date' => 'Informe uma data válida.',
            'forma_pagamento_id.required' => 'A forma de pagamento é obrigatória.',
            'forma_pagamento_id.exists' => 'A forma de pagamento selecionada não existe.',
            'itens.required' => 'Adicione ao menos um item à compra.',
            'itens.min' => 'Adicione ao menos um item à compra.',
            'itens.*.produto_id.required' => 'O produto é obrigatório.',
            'itens.*.produto_id.distinct' => 'Não repita produtos na mesma compra.',
            'itens.*.produto_id.exists' => 'O produto selecionado não existe.',
            'itens.*.quantidade.required' => 'A quantidade é obrigatória.',
            'itens.*.quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'itens.*.quantidade.min' => 'A quantidade deve ser maior que zero.',
            'itens.*.valor_unitario.required' => 'O valor unitário é obrigatório.',
            'itens.*.valor_unitario.numeric' => 'O valor unitário deve ser numérico.',
            'itens.*.valor_unitario.gt' => 'O valor unitário deve ser maior que zero.',
            'itens.*.valor_unitario.decimal' => 'O valor unitário deve ter no máximo duas casas decimais.',
        ];
    }
}
