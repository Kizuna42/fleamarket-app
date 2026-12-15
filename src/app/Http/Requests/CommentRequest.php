<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

class CommentRequest extends FormRequest
{
    public function rules(): array
    {
        return ['content' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'コメントを入力してください',
            'content.string' => 'コメントを文字列で入力してください',
            'content.max' => 'コメントは255文字以内で入力してください',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->input('screen') === 'item' && !$this->expectsJson()) {
            throw (new ValidationException($validator))
                ->redirectTo(route('items.show', $this->route('item')).'#comments');
        }

        throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
    }
}
