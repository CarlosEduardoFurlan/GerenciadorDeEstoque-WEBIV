<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RelatorioContaReceberRequest extends FormRequest
{
    public function rules(): array
    {
        if (! $this->query->has('gerar')) {
            return [];
        }

        return [
            'gerar' => ['required', 'in:1'],
            'data_inicio' => ['bail', 'required', 'date_format:Y-m-d'],
            'data_fim' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
        ];
    }

    public function messages(): array
    {
        return [
            'data_inicio.required' => 'Informe a data inicial.',
            'data_inicio.date_format' => 'Informe uma data inicial válida.',
            'data_fim.required' => 'Informe a data final.',
            'data_fim.date_format' => 'Informe uma data final válida.',
            'data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ];
    }
}
