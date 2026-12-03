<?php

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
            'f_name' => ['required', 'string', 'min:3'],
            'l_name' => ['required', 'string', 'min:3'],
            'password' => ['nullable' , 'string' , 'min:8'],
            'current_password' => ['required_with:password','string', 'min:8', 'confirmed']
        ];
    }
}
