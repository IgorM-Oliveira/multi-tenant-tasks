<?php

namespace App\Http\Requests\Auth;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => ['bail', 'required', 'string', 'max:255'],
            'email'        => ['bail', 'required', 'email', 'max:255', 'unique:users,email'],
            'password'     => ['bail', 'required', 'string', 'min:6', 'confirmed'],
            'company_id'   => ['nullable', 'integer', 'exists:companies,id', 'required_without:company_slug'],
            'company_slug' => ['nullable', 'string', 'exists:companies,slug', 'required_without:company_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_id.required_without'   => 'Informe a empresa por ID ou pelo slug.',
            'company_slug.required_without' => 'Informe a empresa por slug ou pelo ID.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'         => 'nome',
            'email'        => 'e-mail',
            'password'     => 'senha',
            'company_id'   => 'empresa (ID)',
            'company_slug' => 'empresa (slug)',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'  => is_string($this->input('name'))  ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            // opcional: impedir que ambos sejam enviados ao mesmo tempo
            if ($this->filled('company_id') && $this->filled('company_slug')) {
                $v->errors()->add('company_id', 'Informe apenas um identificador de empresa (ID ou slug), não ambos.');
                $v->errors()->add('company_slug', 'Informe apenas um identificador de empresa (ID ou slug), não ambos.');
            }
        });
    }

    /**
     * Resolve e retorna a empresa (preferindo company_id se informado).
     */
    public function company(): ?Company
    {
        if ($this->filled('company_id')) {
            return Company::find((int) $this->input('company_id'));
        }
        if ($this->filled('company_slug')) {
            return Company::where('slug', (string) $this->input('company_slug'))->first();
        }
        return null;
    }
}
