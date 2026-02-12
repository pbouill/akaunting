<?php

namespace App\Http\Requests\Setting;

use App\Abstracts\Http\FormRequest;

class Currency extends FormRequest
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        // Check if store or update
        if (in_array($this->getMethod(), ['PATCH', 'PUT'])) {
            $id = is_numeric($this->currency) ? $this->currency : $this->currency->getAttribute('id');
        } else {
            $id = null;
        }

        // Get company id (wizard may not include it; default to 0)
        $company_id = (int) $this->request->get('company_id', 0);

        // For PATCH/PUT allow partial updates using "sometimes" so controller can handle empty payloads gracefully
        $method = $this->getMethod();
        $requiredMode = in_array($method, ['PATCH', 'PUT']) ? 'sometimes|required' : 'required';

        return [
            'name' => $requiredMode . '|string',
            'code' => $requiredMode . '|string|currency_code|unique:currencies,NULL,' . ($id ?? 'null') . ',id,company_id,' . $company_id . ',deleted_at,NULL',
            'rate' => $requiredMode . '|gt:0',
            'enabled' => 'integer|boolean',
            'default_currency' => 'nullable|boolean',
            'decimal_mark' => 'nullable|string|different:thousands_separator|regex:/^[A-Za-z.,_\s-]+$/',
            'symbol_first' => 'nullable|boolean',
            'thousands_separator' => 'nullable|different:decimal_mark|regex:/^[A-Za-z.,_\s-]+$/',
        ];
    }

    /**
     * Log failed validation details for debugging wizard payloads.
     * This is temporary and should be removed once the issue is resolved.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        try {
            \Log::debug('Wizard Currency validation failed', [
                'path' => $this->path(),
                'method' => $this->getMethod(),
                'input' => $this->all(),
                'errors' => $validator->errors()->toArray(),
                'raw_input' => file_get_contents('php://input'),
            ]);
        } catch (\Throwable $e) {
            // Ensure we don't hide the validation failure if logging fails
            \Log::error('Failed to write validation debug log: ' . $e->getMessage());
        }

        parent::failedValidation($validator);
    }
}
