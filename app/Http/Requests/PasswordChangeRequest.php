<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PasswordChangeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'key_id' => [
                'required',
                'string',
                'uuid',
            ],

            'current_password' => [
                'required',
                'string',
                'max:1024',
                'regex:/^[A-Za-z0-9+\/=]+$/',
            ],

            'new_password' => [
                'required',
                'string',
                'max:1024',
                'regex:/^[A-Za-z0-9+\/=]+$/',
            ],

            'new_password_confirmation' => [
                'required',
                'string',
                'max:1024',
                'regex:/^[A-Za-z0-9+\/=]+$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'key_id.required' => 'Invalid password change session.',
            'key_id.uuid' => 'Invalid password change session.',
            'current_password.required' => 'Current password is required.',
            'new_password.required' => 'New password is required.',
            'new_password_confirmation.required' => 'Please confirm your new password.',
            '*.regex' => 'Invalid encrypted password format.',
        ];
    }
}
