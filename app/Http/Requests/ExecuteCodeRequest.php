<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExecuteCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $maxLength = (int) config('executor.max_code_length', 10000);

        return [
            'code' => ['required', 'string', 'max:'.$maxLength],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxLength = (int) config('executor.max_code_length', 10000);

        return [
            'code.required' => 'Введите PHP-код для выполнения.',
            'code.string' => 'Код должен быть строкой.',
            'code.max' => "Размер кода не должен превышать {$maxLength} символов.",
        ];
    }
}
