<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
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
                // 'string',
                'uuid',
            ],
            'username' => [
                'required',
                'string',
                'max:100',
            ],

            'password' => [
                'required',
                'string',
                'max:1024',
                'regex:/^[A-Za-z0-9+\/=]+$/',
            ],

            'captcha' => [
                'required',
                'string',
                'size:6',
                'regex:/^[A-Za-z0-9]+$/',
                // 'regex:/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/i',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'key_id.required' => 'Login session identifier is missing. Please refresh the page.',
            'key_id.uuid' => 'Invalid login session. Please refresh the page.',
            'username.required' => 'Username is required.',
            'password.required' => 'Password is required.',
            'password.regex' => 'Invalid encrypted password format.',
            'captcha.required' => 'CAPTCHA is required.',
            'captcha.size' => 'CAPTCHA must contain exactly 6 characters.',
        ];
    }
}
