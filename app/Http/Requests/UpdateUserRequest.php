<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\User;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('user');

    return $account instanceof User
        && $this->user()?->can('update', $account) === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($this->route('user'))
            ],
            'role' => [
                'required',
                Rule::in(['pemilik', 'persediaan', 'produksi'])
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
