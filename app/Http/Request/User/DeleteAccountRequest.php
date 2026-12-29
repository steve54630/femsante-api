<?php

namespace App\Http\Request\User;

use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'identité est vérifiée par le mot de passe dans le service.
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Veuillez fournir un email',
            'password.required' => 'Veuillez fournir un mot de passe',
        ];
    }
}
