<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BaixarContaReceberRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'data_pagamento' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.today()->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'data_pagamento.required' => 'Informe a data de recebimento.',
            'data_pagamento.date_format' => 'Informe uma data de recebimento válida.',
            'data_pagamento.before_or_equal' => 'A data de recebimento deve ser igual ou anterior a hoje.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('contas-receber.baixa.form', $this->route('contaReceber'));
    }
}
