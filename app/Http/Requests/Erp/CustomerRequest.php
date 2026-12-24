<?php

namespace App\Http\Requests\Erp;

use App\Enums\CustomerOrigin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'origin' => ['required', Rule::enum(CustomerOrigin::class)],
            'instagram' => ['nullable', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'document' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * El usuario se guarda solo ("decobazar.db"), aunque peguen la @ o el link del perfil.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('instagram'))) {
            $handle = preg_replace('~^(https?://)?(www\.)?instagram\.com/|^@|[/?].*$~i', '', trim($this->input('instagram')));
            $this->merge(['instagram' => $handle === '' ? null : $handle]);
        }
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'origin.required' => 'Elegí si es un cliente de las redes o del local.',
            'instagram.regex' => 'El usuario de Instagram solo puede tener letras, números, puntos y guiones bajos.',
            'email' => 'El email no es válido.',
            'max' => 'El campo :attribute es demasiado largo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'origin' => 'origen',
            'instagram' => 'Instagram',
            'phone' => 'teléfono',
            'document' => 'DNI o CUIT',
            'address' => 'dirección',
            'notes' => 'notas',
        ];
    }
}
