<?php

namespace App\Http\Requests;

use App\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationRequest extends FormRequest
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
            // User details
            'u_name_title' => [
                'required',
                Rule::in(['Mr.', 'Ms.', 'Mrs.', 'Dr.']),
            ],

            'f_name' => [
                'required',
                'string',
                'min:1',
                'max:30',
                'regex:/^[a-zA-Z]+$/',
            ],

            'm_name' => [
                'nullable',
                'string',
                'min:1',
                'max:30',
                'regex:/^[a-zA-Z]+$/',
            ],

            'l_name' => [
                'required',
                'string',
                'min:1',
                'max:30',
                'regex:/^[a-zA-Z]+$/',
            ],

            'username' => [
                'required',
                'string',
                'min:5',
                'max:15',
                'regex:/^[a-zA-Z0-9._]+$/',
                'unique:users,username',
            ],

            'email' => [
                'required',
                'email',
                'min:6',
                'max:50',
                'unique:users,email',
            ],

            'mobile_number' => [
                'required',
                'digits:10',
                'unique:users,mobile_number',
            ],

            'organization_id' => [
                'required',
                'integer',
                'min:1',
                'exists:organizations,id',
            ],

            'other_orgn_name' => [
                'nullable',
                'string',
                'min:3',
                'max:60',
                'regex:/^[a-zA-Z\s]+$/',
                Rule::requiredIf(function () {
                    return Organization::where(
                        'id',
                        $this->input('organization_id')
                    )->where('organization_name', 'Others')->exists();
                }),
            ],

            // InformationUser details
            'uf_f_name' => ['required', 'string', 'max:100'],
            'uf_m_name' => ['nullable', 'string', 'max:100'],
            'uf_l_name' => ['required', 'string', 'max:100'],

            'um_f_name' => ['required', 'string', 'max:100'],
            'um_m_name' => ['nullable', 'string', 'max:100'],
            'um_l_name' => ['required', 'string', 'max:100'],

            'gender' => [
                'required',
                Rule::in(['Male', 'Female']),
            ],

            'community' => [
                'nullable',
                Rule::in(['General', 'SC', 'ST', 'OBC', 'PWD', 'Others']),
            ],

            'd_o_b' => [
                'required',
                'date_format:d-m-Y',
            ],

            's_o_b' => [
                'required',
                'integer',
                'exists:states,id',
            ],

            'p_o_b' => [
                'required',
                'string',
                'min:2',
                'max:30',
                'regex:/^[a-zA-Z\s]+$/',
            ],

            'nationality_id' => [
                'required',
                'integer',
                'exists:nationalities,id',
            ],

            // CAPTCHA is verified separately using CaptchaService
            'captcha' => [
                'required',
                'string',
                'size:6',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'This username is already registered.',
            'email.unique' => 'This email is already in use.',
            'mobile_number.unique' => 'This mobile number is already registered.',
            'other_orgn_name.required' => 'Please enter name of organization.',
            'gender.in' => 'Please select valid gender.',
            'd_o_b.date_format' => 'Date of birth must be in dd-mm-yyyy format.',
            'captcha.required' => 'Please enter CAPTCHA.',
        ];
    }
}
